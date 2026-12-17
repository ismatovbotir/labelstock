<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Language in storefront URLs: Uzbek (default) has no prefix, the others live under /en, /ru, /zh.
 * Localized routes are registered twice: "home" (uz) and "l.home" (with {locale}).
 */
final class Locales
{
    /** Storefront routes that exist in every language. */
    public const ROUTES = ['home', 'catalog', 'catalog.category', 'listings.show', 'news.index', 'news.show', 'about', 'contacts', 'sell'];

    public static function default(): string
    {
        // The first configured language. Not config('app.locale'): App::setLocale() overwrites that per request.
        return (string) array_key_first(config('labelstock.locales'));
    }

    /** @return list<string> */
    public static function all(): array
    {
        return array_keys(config('labelstock.locales'));
    }

    /** @return list<string> prefixed languages, e.g. en|ru|zh */
    public static function prefixed(): array
    {
        return array_values(array_diff(self::all(), [self::default()]));
    }

    /** URL of a storefront route in a language (the current one by default). Other routes pass through. */
    public static function route(string $name, mixed $parameters = [], ?string $locale = null, bool $absolute = true): string
    {
        $locale ??= app()->getLocale();
        $parameters = is_array($parameters) ? $parameters : [$parameters];

        if (! in_array($name, self::ROUTES, true) || $locale === self::default() || ! in_array($locale, self::all(), true)) {
            return route($name, $parameters, $absolute);
        }

        return route('l.'.$name, ['locale' => $locale] + $parameters, $absolute);
    }

    /**
     * The current page in every language (locale => URL), or [] when the page isn't localized.
     *
     * @return array<string, string>
     */
    public static function alternates(Request $request, bool $withQuery = true): array
    {
        $route = $request->route();
        $name = (string) $route?->getName();
        $name = str_starts_with($name, 'l.') ? substr($name, 2) : $name;
        if (! in_array($name, self::ROUTES, true)) {
            return [];
        }

        $params = collect($route->originalParameters())->except('locale')->all();
        $query = $withQuery && $request->query() ? '?'.http_build_query($request->query()) : '';

        return collect(self::all())->mapWithKeys(fn ($l) => [$l => self::route($name, $params, $l).$query])->all();
    }
}
