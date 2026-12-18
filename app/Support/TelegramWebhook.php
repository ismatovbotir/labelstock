<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The LabelStock bot's webhook (2026-12-18): a unique address /telegram/webhook/<key>, the key worked out from the bot
 * token, so nothing extra goes in .env. Telegram also echoes the key in X-Telegram-Bot-Api-Secret-Token on every update.
 * A new bot token gives a new key: set the webhook again after changing it.
 */
final class TelegramWebhook
{
    public static function key(): ?string
    {
        $token = (string) config('services.telegram.bot_token');

        return $token === '' ? null : substr(hash_hmac('sha256', 'labelstock-telegram-webhook', $token), 0, 40);
    }

    /** "/telegram/webhook/3f9c…", or null without a bot token. */
    public static function path(): ?string
    {
        return ($key = self::key()) ? '/telegram/webhook/'.$key : null;
    }

    /** The full address for a public https base, e.g. https://labelstock.uz/telegram/webhook/3f9c… */
    public static function url(string $base): ?string
    {
        return ($path = self::path()) ? rtrim($base, '/').$path : null;
    }

    /** The update really comes from Telegram for this bot: the address key and the echoed header both match. */
    public static function valid(?string $routeKey, ?string $header): bool
    {
        $key = self::key();

        return $key !== null && hash_equals($key, (string) $routeKey) && hash_equals($key, (string) $header);
    }
}
