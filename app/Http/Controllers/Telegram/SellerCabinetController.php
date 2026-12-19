<?php

declare(strict_types=1);

namespace App\Http\Controllers\Telegram;

use App\Http\Controllers\Controller;
use App\Support\TelegramCabinet;
use App\Support\TelegramIdentity;
use Illuminate\Http\RedirectResponse;

/** "🏷 My Stock" in the web app: the seller linked to this Telegram account opens their cabinet (TelegramCabinet). */
class SellerCabinetController extends Controller
{
    /** Where the tab bar's buttons lead: ?to=add (the add form), ?to=requests, else the dashboard. */
    private const TO = ['add' => 'admin.listings.create', 'requests' => 'admin.quotes', 'batches' => 'admin.listings'];

    public function __invoke(\Illuminate\Http\Request $request): RedirectResponse|\Illuminate\Contracts\View\View
    {
        $to = $request->query('to');
        $to = is_string($to) && isset(self::TO[$to]) ? $to : null;
        // Opened straight here with no Telegram session yet (a "My Stock" button, an expired session): hand-shake first.
        if (! TelegramIdentity::known()) {
            return view('telegram.handshake', ['target' => route('tg.seller', array_filter(['to' => $to]))]);
        }
        $seller = TelegramIdentity::seller();
        abort_unless($seller, 403);
        TelegramCabinet::enter($seller);
        if (! $seller->seller?->hasCompleteProfile()) {
            return redirect()->route('admin.company');
        }

        return redirect()->route($to ? self::TO[$to] : 'admin.dashboard');
    }
}
