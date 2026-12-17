<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The web app opens in the Telegram user's language: its script reloads once with ?lang=xx. */
class TelegramWebAppLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $lang = (string) $request->query('lang', '');
        if ($lang !== '' && array_key_exists($lang, config('labelstock.locales'))) {
            session(['locale' => $lang, 'tg_lang_set' => true]);
            app()->setLocale($lang);
        }

        return $next($request);
    }
}
