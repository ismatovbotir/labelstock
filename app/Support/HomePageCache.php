<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * The home page is served from a ready HTML copy per language (2026-12-17): guests get it without a single catalog query.
 * The copy is final (Stock word already marked); the CSRF token is put back per visitor. Any change that shows on the
 * home page (listing, banner, news, category, seller, setting) bumps the version, so the next request or the scheduler
 * (`storefront:warm-home`, every minute) builds a fresh copy. The Google / Yandex keys from .env are part of the cache key,
 * so a changed key makes a new copy too, and so do the style files.
 * Guests get the copy from a file before Laravel starts (writeCopy(), bootstrap/fast-home.php).
 */
final class HomePageCache
{
    public const VERSION_KEY = 'home.page.version';

    public const TTL = 600; // seconds: a safety net, the version bump does the real work

    public const TOKEN = '__LS_CSRF_TOKEN__';

    public static function key(string $locale): string
    {
        return 'home.page.'.$locale.'.'.self::version().'.'.substr(sha1(serialize([
            SeoSettings::keys(), @filemtime(public_path('css/app.css')), @filemtime(public_path('css/storefront.css')),
        ])), 0, 8);
    }

    public static function version(): string
    {
        return (string) Cache::rememberForever(self::VERSION_KEY, fn () => Str::random(8));
    }

    /** Folder of the ready copies served before Laravel starts, and of the visits counted there. */
    public static function dir(): string
    {
        return storage_path(app()->runningUnitTests() ? 'framework/testing/home' : 'framework/home');
    }

    /**
     * The copy for bootstrap/fast-home.php: a line of JSON, then the page. It stays in use while a newer one is being
     * built, so no visitor waits for that; after a change the scheduler replaces it within a minute.
     *
     * @param  list<int>  $banners  banners on the page (each view counts)
     */
    public static function writeCopy(string $locale, string $html, array $banners): void
    {
        rescue(function () use ($locale, $html, $banners): void {
            File::ensureDirectoryExists(self::dir());
            $name = $locale === Locales::default() ? 'index' : $locale;
            File::replace(self::dir()."/{$name}.html", json_encode(['built' => time(), 'locale' => $locale, 'banners' => $banners])."\n".str_replace(self::TOKEN, '', $html));
        });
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
