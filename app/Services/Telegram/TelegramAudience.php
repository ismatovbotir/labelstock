<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Models\TelegramBot;
use App\Models\TelegramBotUser;
use App\Models\TelegramUser;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Records who uses which bot (2026-12-18), for analytics and so messages go only to people a bot may write to.
 * Called from both webhooks (messages, button presses, my_chat_member) and the web app handshakes. Never breaks the
 * caller: a failure here is logged and ignored.
 */
final class TelegramAudience
{
    /**
     * A message or button press from $from in a private chat with $bot.
     *
     * @param  array<string, mixed>  $from  Telegram's User object
     */
    public static function message(TelegramBot $bot, array $from, ?string $text = null): ?TelegramBotUser
    {
        $param = null;
        if ($text !== null && preg_match('~^/start\s+(\S{1,64})~', $text, $m)) {
            $param = $m[1];
        }

        return self::touch($bot, $from, function (TelegramBotUser $member) use ($param) {
            $member->started_at ??= now();
            $member->start_param ??= $param;
            $member->blocked_at = null;
            $member->messages++;
        });
    }

    /** They opened the bot's web app (signed initData). Opening the app alone doesn't let the bot write to them. */
    public static function appOpened(TelegramBot $bot, array $from): ?TelegramBotUser
    {
        return self::touch($bot, $from, fn (TelegramBotUser $member) => $member->app_opened_at = now());
    }

    /** my_chat_member: "kicked" = blocked the bot, "member" = started it again. */
    public static function chatMember(TelegramBot $bot, array $update): void
    {
        $status = data_get($update, 'new_chat_member.status');
        if (data_get($update, 'chat.type') !== 'private' || ! in_array($status, ['kicked', 'member'], true)) {
            return;
        }
        self::touch($bot, (array) data_get($update, 'from', []), function (TelegramBotUser $member) use ($status) {
            if ($status === 'kicked') {
                $member->blocked_at = now();
            } else {
                $member->blocked_at = null;
                $member->started_at ??= now();
            }
        }, seen: false);
    }

    /** Telegram answered 403 to a message to this chat: they blocked the bot. */
    public static function blocked(TelegramBot $bot, string|int $chatId): void
    {
        try {
            TelegramBotUser::where('telegram_bot_id', $bot->id)
                ->whereHas('user', fn ($q) => $q->where('telegram_id', (int) $chatId))
                ->update(['blocked_at' => now()]);
        } catch (Throwable $e) {
            Log::warning('Telegram audience: blocked not recorded', ['message' => $e->getMessage()]);
        }
    }

    /** @param  callable(TelegramBotUser): mixed  $change */
    private static function touch(TelegramBot $bot, array $from, callable $change, bool $seen = true): ?TelegramBotUser
    {
        $id = (int) ($from['id'] ?? 0);
        if ($id <= 0 || ($from['is_bot'] ?? false)) {
            return null;
        }

        try {
            $user = TelegramUser::firstOrNew(['telegram_id' => $id]);
            $user->fill(array_filter([
                'username' => isset($from['username']) ? mb_substr((string) $from['username'], 0, 64) : null,
                'first_name' => isset($from['first_name']) ? mb_substr((string) $from['first_name'], 0, 100) : null,
                'last_name' => isset($from['last_name']) ? mb_substr((string) $from['last_name'], 0, 100) : null,
                'language_code' => isset($from['language_code']) ? mb_substr((string) $from['language_code'], 0, 10) : null,
            ], fn ($v) => $v !== null && $v !== ''));
            $user->save();

            $member = TelegramBotUser::firstOrNew(['telegram_bot_id' => $bot->id, 'telegram_user_id' => $user->id]);
            $change($member);
            if ($seen) {
                $member->last_seen_at = now();
            }
            $member->save();

            return $member;
        } catch (Throwable $e) {
            Log::warning('Telegram audience not recorded', ['message' => $e->getMessage()]);

            return null;
        }
    }
}
