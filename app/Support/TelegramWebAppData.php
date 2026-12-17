<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Checks `Telegram.WebApp.initData`: Telegram signs it with the bot's token, so a valid hash
 * proves the page was opened in that bot and who opened it.
 * https://core.telegram.org/bots/webapps#validating-data-received-via-the-mini-app
 */
final class TelegramWebAppData
{
    /** Signed data older than this is refused. */
    public const MAX_AGE = 86400;

    /**
     * @return array{id: int, first_name?: string, last_name?: string, username?: string, language_code?: string}|null
     *         the Telegram user, or null when the data isn't signed by this bot's token
     */
    public static function verify(string $initData, ?string $botToken, int $maxAge = self::MAX_AGE): ?array
    {
        if ($initData === '' || blank($botToken)) {
            return null;
        }

        parse_str($initData, $fields);
        $hash = $fields['hash'] ?? null;
        if (! is_string($hash)) {
            return null;
        }
        unset($fields['hash']);
        ksort($fields);

        $checkString = implode("\n", array_map(fn ($k, $v) => $k.'='.$v, array_keys($fields), $fields));
        $secret = hash_hmac('sha256', $botToken, 'WebAppData', true);
        if (! hash_equals(hash_hmac('sha256', $checkString, $secret), $hash)) {
            return null;
        }

        $authDate = (int) ($fields['auth_date'] ?? 0);
        if ($authDate <= 0 || time() - $authDate > $maxAge) {
            return null;
        }

        $user = json_decode((string) ($fields['user'] ?? ''), true);

        return is_array($user) && isset($user['id']) ? $user : null;
    }

    /** Build signed data the way Telegram does (used by tests). */
    public static function sign(array $fields, string $botToken): string
    {
        ksort($fields);
        $checkString = implode("\n", array_map(fn ($k, $v) => $k.'='.$v, array_keys($fields), $fields));
        $fields['hash'] = hash_hmac('sha256', $checkString, hash_hmac('sha256', $botToken, 'WebAppData', true));

        return http_build_query($fields);
    }
}
