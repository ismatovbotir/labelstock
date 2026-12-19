<?php

declare(strict_types=1);

namespace App\Http\Controllers\Telegram;

use App\Http\Controllers\Controller;
use App\Models\TelegramBot;
use App\Services\Telegram\TelegramAudience;
use App\Support\TelegramIdentity;
use App\Support\TelegramWebAppData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The web app's handshake. LabelStock bot: Telegram's signed initData → the Telegram user for this session (seller /
 * buyer pages). A seller's shop app (shop = its ulid): signed by that seller's bot, only counted in its audience.
 */
class SessionController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        if ($shop = $request->input('shop')) {
            $seller = \App\Models\Seller::findForShop((string) $shop);
            $user = $seller?->hasOwnBot() ? TelegramWebAppData::verify((string) $request->input('initData'), $seller->bot->token) : null;
            if (is_array($user) && ! empty($user['id'])) {
                TelegramAudience::appOpened($seller->bot, $user);
            }

            return response()->json(['role' => 'guest', 'changed' => false]);
        }

        $user = TelegramWebAppData::verify((string) $request->input('initData'), config('services.telegram.bot_token'));
        if (! is_array($user) || empty($user['id'])) {
            return response()->json(['role' => 'guest', 'changed' => false], 422);
        }
        TelegramAudience::appOpened(TelegramBot::main(), $user);
        $before = TelegramIdentity::id();
        TelegramIdentity::remember($user);
        // A seller opens their cabinet in the web app (signed in for this session only); anyone else leaves it.
        $wasCabinet = \App\Support\TelegramCabinet::active();
        ($seller = TelegramIdentity::seller()) ? \App\Support\TelegramCabinet::enter($seller) : \App\Support\TelegramCabinet::leave();

        return response()->json(['role' => TelegramIdentity::role(), 'changed' => $before !== (int) $user['id'] || $wasCabinet !== \App\Support\TelegramCabinet::active()]);
    }
}
