<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Seller;
use App\Support\ListingPresenter;
use App\Support\StorefrontStats;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(StorefrontStats $stats, ListingPresenter $presenter): View
    {
        $with = ['seller', 'category', 'values.attribute.options', 'values.shape', 'images'];

        return view('storefront.home', [
            'categories' => $stats->menu(),
            // Fresh stock: labels (with their sub-categories) and thermal paper only.
            'latest' => Listing::visibleOnStorefront()->where('in_stock', true)->whereIn('category_id', $this->freshStockCategoryIds())
                ->with($with)->latest('approved_at')->limit(6)->get(),
            'heroRows' => Listing::visibleOnStorefront()->where('in_stock', true)->with($with)->latest('approved_at')->limit(4)->get(),
            'stats' => [
                'listings' => $stats->totalListings(),
                'sellers' => Seller::verified()->whereHas('listings', fn ($q) => $q->visibleOnStorefront())->count(),
                'categories' => $stats->menu()->where('count', '>', 0)->count(),
            ],
            'presenter' => $presenter,
        ]);
    }

    /** @return list<int> Labels and Thermal paper, with their sub-categories. */
    private function freshStockCategoryIds(): array
    {
        $roots = Category::whereNull('parent_id')->whereIn('slug', ['labels', 'thermal-paper'])->pluck('id');

        return Category::whereIn('id', $roots)->orWhereIn('parent_id', $roots)->pluck('id')->all();
    }
}
