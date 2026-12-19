<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\TelegramCabinet;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The cabinet opened from Telegram stays signed in only while the Telegram account is still linked to that seller. */
class TelegramCabinetGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! TelegramCabinet::stillValid()) {
            return redirect()->route('tg.home');
        }

        return $next($request);
    }
}
