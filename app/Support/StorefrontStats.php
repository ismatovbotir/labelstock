<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Category;
use App\Models\Listing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Menu categories with their number of visible listings (sub-categories counted in the parent).
 * Cached for a minute: it runs on every storefront page.
 */
final class StorefrontStats
{
    /** @return Collection<int, array{category: Category, count: int}> */
    public function menu(): Collection
    {
        $counts = Cache::remember('storefront.category-counts', 60, fn () => Listing::visibleOnStorefront()
            ->groupBy('category_id')->selectRaw('category_id, count(*) as c')->pluck('c', 'category_id')->all());

        return Category::query()->whereNull('parent_id')->where('is_active', true)->ordered()->with('children')->get()
            ->map(fn (Category $c) => [
                'category' => $c,
                'count' => (int) ($counts[$c->id] ?? 0) + $c->children->sum(fn ($child) => (int) ($counts[$child->id] ?? 0)),
            ]);
    }

    public function totalListings(): int
    {
        return (int) $this->menu()->sum('count');
    }
}
