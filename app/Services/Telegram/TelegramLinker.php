<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Models\User;

/**
 * Links a seller's login to a Telegram chat by phone only (2026-12-18): the seller opens the bot
 * (t.me/<bot>?start=seller), picks a language and shares their own contact; a phone that matches the company's
 * phone or mobile phone links the chat. Super admins get alerts through TELEGRAM_ADMIN_IDS, no linking.
 */
final class TelegramLinker
{
    /** The one link to the bot for sellers: it asks the language, then the mobile number. */
    public static function botUrl(): ?string
    {
        $bot = config('services.telegram.bot_username');

        return $bot ? 'https://t.me/'.ltrim((string) $bot, '@').'?start=seller' : null;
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
        $user->forceFill(['telegram_chat_id' => null, 'telegram_linked_at' => null])->save();
    }
}
