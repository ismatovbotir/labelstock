<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\TelegramUser;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * The language the bot speaks with a person (2026-12-19): the one they picked in the bot (/start → language buttons),
 * kept on telegram_users.locale (and in the cache for 30 days), before the login's site language. Used for every bot reply,
 * every Telegram notification (sellers, buyers, admins, also the TELEGRAM_ADMIN_IDS chats) and the admins' relay.
 */
final class BotLocale
{
    /** The language picked in the bot by this (private) chat, or null. */
    public static function chosen(string $chatId): ?string
    {
        $lang = preg_match('/^\d+$/', $chatId) ? TelegramUser::where('telegram_id', (int) $chatId)->value('locale') : null;
        $lang ??= Cache::get(self::key($chatId));

        return is_string($lang) && array_key_exists($lang, config('labelstock.locales')) ? $lang : null;
    }

    /** Language buttons pressed: remember it for the person and the chat. */
    public static function remember(string $chatId, array $from, string $lang): void
    {
        Cache::put(self::key($chatId), $lang, now()->addDays(30));
        if ($id = (int) data_get($from, 'id')) {
            TelegramUser::updateOrCreate(['telegram_id' => $id], ['locale' => $lang]);
        }
    }

    /** What to speak in a chat: picked in the bot, else the login's language, else Telegram's, else the default. */
    public static function for(?string $chatId, ?User $user = null, ?string $telegramLanguage = null): string
    {
        $tg = substr((string) $telegramLanguage, 0, 2);

        return ($chatId ? self::chosen($chatId) : null)
            ?? $user?->preferredLocale()
            ?? (array_key_exists($tg, config('labelstock.locales')) ? $tg : config('app.locale'));
    }

    private static function key(string $chatId): string
    {
        return 'tg:lang:'.$chatId;
    }
}
