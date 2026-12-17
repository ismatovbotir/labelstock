<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Support\ListingPresenter;
use Illuminate\Contracts\View\View;

/** Public listing page with "Request quote". Only listings buyers may see. */
class ListingController extends Controller
{
    public function show(string $slug, ListingPresenter $presenter): View
    {
        $listing = Listing::visibleOnStorefront()
            ->where('slug', $slug)
            ->with(['seller', 'category.parent', 'values.attribute.options', 'values.shape', 'images'])
            ->firstOrFail();

        $related = Listing::visibleOnStorefront()
            ->where('category_id', $listing->category_id)
            ->whereKeyNot($listing->id)
            ->with(['seller', 'category', 'values.attribute.options', 'values.shape', 'images'])
            ->latest('approved_at')->limit(3)->get();

        return view('storefront.listing', [
            'listing' => $listing,
            'specs' => $presenter->specs($listing),
            'layout' => $presenter->layout($listing),
            'related' => $related,
            'goesWith' => \App\Support\RelatedListings::for($listing),
            // Labels: how many live batches of the same item there are (this one included), from how many sellers.
            'itemBatches' => $listing->item?->isApproved()
                ? $listing->item->batches()->visibleOnStorefront()->get(['id', 'seller_id']) : collect(),
        ]);
    }
}
