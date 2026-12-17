<?php

declare(strict_types=1);

namespace App\Support;

use App\Livewire\Telegram\Catalog;
use App\Models\Category;
use App\Models\Seller;
use Closure;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;

/**
 * Ready-made default views of the Telegram web apps, so they open fast: for the LabelStock app (every
 * listing) and each seller's shop, per language and category tab: tabs, filter counts, sub-categories
 * and the first page of listing ids. Filtered, searched or later pages stay live.
 *
 * Keys carry a version: bumping it makes every old entry unused at once. `refresh()` bumps and builds again;
 * it runs daily (telegram:catalog-cache) and, queued, whenever a listing or a seller changes.
 */
final class TelegramCatalogCache
{
    private const TTL = 60 * 60 * 26; // a little over a day: the daily rebuild always comes first

    public static function remember(?int $shopId, string $cat, Closure $build): array
    {
        return Cache::remember(self::key($shopId, $cat, App::getLocale()), self::TTL, $build);
    }

    /** Make one scope's entries stale (cheap; the next visit or warm() builds them again). */
    public static function forget(?int $shopId): void
    {
        $key = 'tgcat:v:'.($shopId ?? 'all');
        Cache::forever($key, (int) Cache::get($key, 0) + 1);
    }

    /** Make every scope stale (category, parameter or shape changes). */
    public static function forgetAll(): void
    {
        Cache::forever('tgcat:epoch', (int) Cache::get('tgcat:epoch', 0) + 1);
    }

    /** Stale + built again for the LabelStock app and, if given, one seller's shop. */
    public static function refresh(?int $sellerId = null): void
    {
        self::forget(null);
        self::warm(null);
        if ($sellerId !== null) {
            self::forget($sellerId);
            if (Seller::find($sellerId)?->isVerified()) {
                self::warm($sellerId);
            }
        }
    }

    /** Build every language and every category tab of one scope. Returns how many views were built. */
    public static function warm(?int $shopId): int
    {
        $before = App::getLocale();
        $built = 0;
        try {
            foreach (array_keys(config('labelstock.locales')) as $locale) {
                App::setLocale($locale);
                $all = self::build($shopId, '');
                $built++;
                foreach ($all['tabs'] as $tab) {
                    self::build($shopId, $tab['slug']);
                    $built++;
                }
            }
        } finally {
            App::setLocale($before);
        }

        return $built;
    }

    private static function build(?int $shopId, string $cat): array
    {
        $catalog = new Catalog;
        $catalog->shopId = $shopId;
        $catalog->cat = $cat;
        $catalog->category = $cat !== '' ? Category::where('slug', $cat)->where('is_active', true)->first() : null;
        $snapshot = $catalog->snapshot();
        Cache::put(self::key($shopId, $cat, App::getLocale()), $snapshot, self::TTL);

        return $snapshot;
    }

    private static function key(?int $shopId, string $cat, string $locale): string
    {
        $version = (int) Cache::get('tgcat:epoch', 0).'.'.(int) Cache::get('tgcat:v:'.($shopId ?? 'all'), 0);

        return "tgcat:{$version}:".($shopId ?? 'all').":{$cat}:{$locale}";
    }
}
