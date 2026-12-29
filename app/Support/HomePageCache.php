<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * The home page is served from a ready HTML copy per language (2026-12-17): guests get it without a single catalog query.
 * The copy is final (Stock word already marked); the CSRF token is put back per visitor. Any change that shows on the
 * home page (listing, banner, news, category, seller, setting) bumps the version, so the next request or the scheduler
 * (`storefront:warm-home`, every minute) builds a fresh copy. The Google / Yandex keys from .env are part of the cache key,
 * so a changed key makes a new copy too.
 */
final class HomePageCache
{
    public const VERSION_KEY = 'home.page.version';

    public const TTL = 600; // seconds: a safety net, the version bump does the real work

    public const TOKEN = '__LS_CSRF_TOKEN__';

    public static function key(string $locale): string
    {
        return 'home.page.'.$locale.'.'.self::version().'.'.substr(sha1(serialize(SeoSettings::keys())), 0, 8);
    }

    public static function version(): string
    {
        return (string) Cache::rememberForever(self::VERSION_KEY, fn () => Str::random(8));
    }

    /** Something on the home page changed: drop the copies and the counts they were built from. */
    public static function bump(): void
    {
        Cache::forever(self::VERSION_KEY, Str::random(8));
        Cache::forget('storefront.category-counts');
        foreach (array_keys(config('labelstock.locales')) as $locale) {
            Cache::forget('home.finder.'.$locale);
        }
    }
}
