<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Applies the visitor's chosen site language (uz / en / ru / zh) from the session. */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        // The language of the ready-made home page they just opened (bootstrap/fast-home.php): remembered once.
        $home = $request->cookies->get('ls_lang');
        if (is_string($home) && array_key_exists($home, config('labelstock.locales'))) {
            $request->session()->put('locale', $home);
            cookie()->queue(cookie()->forget('ls_lang'));
        }
        $locale = $request->session()->get('locale');

        if (is_string($locale) && array_key_exists($locale, config('labelstock.locales'))) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
