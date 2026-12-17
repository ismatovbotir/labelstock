<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Storefront pages: the language comes from the URL (/ru/..., none = Uzbek), not the session, so every
 * language has its own address for search engines. It is remembered for the rest of the site.
 */
class UrlLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $locale = (string) ($route?->parameter('locale') ?? Locales::default());
        if (! in_array($locale, Locales::all(), true)) {
            abort(404);
        }

        // Controllers and components don't take the locale as an argument.
        $route?->forgetParameter('locale');

        app()->setLocale($locale);
        if ($request->hasSession() && $request->session()->get('locale') !== $locale) {
            $request->session()->put('locale', $locale);
        }

        return $next($request);
    }
}
