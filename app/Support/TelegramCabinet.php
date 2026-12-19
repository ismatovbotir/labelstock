<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * The seller's cabinet inside the Telegram web app (2026-12-19). A Telegram account linked to a seller login opens the real
 * cabinet (/admin: dashboard, batches per category, the full add form, requests, company), drawn by the admin layout in its
 * Telegram mode (bottom tab bar, no sidebar, Telegram theme and back button). The login lasts only for this web app session
 * and is checked on every request (TelegramCabinetGuard): unlinking the chat signs it out at once. Super admins have no
 * web app; buyers keep the catalog.
 */
final class TelegramCabinet
{
    private const KEY = 'tg_cabinet';

    /** Sign the linked seller in for this web app session. */
    public static function enter(User $seller): void
    {
        if (Auth::id() !== $seller->id) {
            Auth::login($seller);
            session()->regenerate();
        }
        session([self::KEY => $seller->id]);
    }

    /** Is this request the cabinet opened from Telegram? */
    public static function active(): bool
    {
        return session()->has(self::KEY) && (int) session(self::KEY) === Auth::id();
    }

    /** Still the same linked seller? Otherwise sign out (the chat was unlinked, or another Telegram account). */
    public static function stillValid(): bool
    {
        if (! session()->has(self::KEY)) {
            return true; // a normal website login
        }
        if (self::active() && TelegramIdentity::seller()?->id === Auth::id()) {
            return true;
        }
        self::leave();

        return false;
    }

    public static function leave(): void
    {
        if (session()->has(self::KEY)) {
            session()->forget(self::KEY);
            Auth::logout();
        }
    }
}
