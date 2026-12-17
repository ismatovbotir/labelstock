<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Links a staff login to a Telegram chat: the admin panel shows a one-time
 * t.me/<bot>?start=<token> link; the bot receives "/start <token>" and stores the chat id.
 */
final class TelegramLinker
{
    public const TOKEN_MINUTES = 30;

    public function linkUrl(User $user): ?string
    {
        $bot = config('services.telegram.bot_username');
        if (! $bot) {
            return null;
        }

        $token = Str::random(40);
        $user->forceFill([
            'telegram_link_token' => $token,
            'telegram_link_expires_at' => now()->addMinutes(self::TOKEN_MINUTES),
        ])->save();

        return 'https://t.me/'.ltrim($bot, '@').'?start='.$token;
    }

    /** @return User|null the user now linked to $chatId, or null when the token is unknown/expired */
    public function complete(string $token, string $chatId): ?User
    {
        $user = User::query()
            ->where('telegram_link_token', $token)
            ->where('telegram_link_expires_at', '>', now())
            ->first();

        if (! $user) {
            return null;
        }

        // One chat follows one login: detach it from anyone else first.
        User::where('telegram_chat_id', $chatId)->whereKeyNot($user->id)->update(['telegram_chat_id' => null]);

        $user->forceFill([
            'telegram_chat_id' => $chatId,
            'telegram_linked_at' => now(),
            'telegram_link_token' => null,
            'telegram_link_expires_at' => null,
        ])->save();

        return $user;
    }

    /**
     * Link a chat by the phone number the user shared from Telegram (their own contact, checked by the
     * caller): the first login of the company with that phone or mobile phone.
     */
    public function linkByPhone(string $phone, string $chatId): ?User
    {
        $phone = \App\Services\SellerRegistration::normalizePhone($phone);
        if ($phone === null) {
            return null;
        }
        $user = User::query()
            ->whereHas('seller', fn ($q) => $q->where('status', '!=', 'blocked')->where(fn ($q) => $q->where('phone', $phone)->orWhere('mobile_phone', $phone)))
            ->orderByRaw('telegram_chat_id = ? desc', [$chatId])->orderBy('id')->first();
        if (! $user) {
            return null;
        }

        User::where('telegram_chat_id', $chatId)->whereKeyNot($user->id)->update(['telegram_chat_id' => null]);
        $user->forceFill(['telegram_chat_id' => $chatId, 'telegram_linked_at' => now()])->save();

        return $user;
    }

    public function unlink(User $user): void
    {
        $user->forceFill(['telegram_chat_id' => null, 'telegram_linked_at' => null, 'telegram_link_token' => null, 'telegram_link_expires_at' => null])->save();
    }
}
