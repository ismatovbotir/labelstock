<?php

declare(strict_types=1);

namespace App\Http\Controllers\Telegram;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Seller;
use App\Support\ListingPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** A listing inside the Telegram web app. In a seller's own app only that seller's listings open. */
class WebAppController extends Controller
{
    public function listing(Request $request, string $slug, ListingPresenter $presenter): View
    {
        $shop = $request->filled('shop') ? Seller::findForShop((string) $request->query('shop')) : null;
        abort_if($request->filled('shop') && ! $shop?->isVerified(), 404);

        $listing = Listing::visibleOnStorefront()
            ->when($shop, fn ($q) => $q->where('seller_id', $shop->id))
            ->where('slug', $slug)
            ->with(['seller', 'category.parent', 'values.attribute.options', 'values.shape', 'images'])
            ->firstOrFail();

        return view('telegram.listing', [
            'listing' => $listing,
            'shop' => $shop,
            'specs' => $presenter->specs($listing),
            'layout' => $presenter->layout($listing),
            // In a seller's own app only their items; in the LabelStock app everyone's.
            'goesWith' => \App\Support\RelatedListings::for($listing, 4, $shop?->id),
        ]);
    }
}
