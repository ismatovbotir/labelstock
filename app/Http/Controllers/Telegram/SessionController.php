<?php

declare(strict_types=1);

namespace App\Http\Controllers\Telegram;

use App\Http\Controllers\Controller;
use App\Support\TelegramIdentity;
use App\Support\TelegramWebAppData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The web app's handshake: Telegram's signed initData → the Telegram user for this session (LabelStock bot only). */
class SessionController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = TelegramWebAppData::verify((string) $request->input('initData'), config('services.telegram.bot_token'));
        if (! is_array($user) || empty($user['id'])) {
            return response()->json(['role' => 'guest', 'changed' => false], 422);
        }
        $before = TelegramIdentity::id();
        TelegramIdentity::remember($user);

        return response()->json(['role' => TelegramIdentity::role(), 'changed' => $before !== (int) $user['id']]);
    }
}
