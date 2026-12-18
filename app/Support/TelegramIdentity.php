<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\TelegramUser;
use App\Models\User;

/**
 * Who opened the LabelStock web app (2026-12-18). The app sends Telegram's signed initData once (POST /tg/session);
 * only the Telegram user id is kept in the session. Seller or buyer is looked up on every request, so unlinking a chat
 * or removing a buyer takes effect at once. One bot for both: a Telegram account linked to a seller's login is a seller,
 * one that shared its phone in the bot is a registered buyer, anyone else browses as a guest.
 */
final class TelegramIdentity
{
    private const KEY = 'tg_user';

    /** @param  array<string, mixed>  $user  the verified initData user */
    public static function remember(array $user): void
    {
        session([self::KEY => [
            'id' => (int) $user['id'],
            'username' => $user['username'] ?? null,
            'name' => trim(($user['first_name'] ?? '').' '.($user['last_name'] ?? '')),
        ]]);
    }

    public static function known(): bool
    {
        return session()->has(self::KEY);
    }

    public static function id(): ?int
    {
        return session(self::KEY.'.id');
    }

    public static function name(): ?string
    {
        return session(self::KEY.'.name') ?: null;
    }

    public static function username(): ?string
    {
        return session(self::KEY.'.username');
    }

    /** The seller login linked to this Telegram account, if any. */
    public static function seller(): ?User
    {
        $id = self::id();

        return $id ? User::where('telegram_chat_id', (string) $id)->get()->first(fn (User $u) => $u->isSeller()) : null;
    }

    public static function buyer(): ?TelegramUser
    {
        $id = self::id();

        return $id ? TelegramUser::buyers()->where('telegram_id', $id)->first() : null;
    }

    /** seller / buyer / guest */
    public static function role(): string
    {
        return self::seller() ? 'seller' : (self::buyer() ? 'buyer' : 'guest');
    }
}
