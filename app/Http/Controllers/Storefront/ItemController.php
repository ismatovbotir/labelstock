<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Livewire\Storefront\Catalog;
use App\Models\Item;
use App\Support\ListingPresenter;
use Illuminate\Contracts\View\View;

/**
 * A global label item: what the label is (one label drawn to scale + its item specs) and every seller's live batches
 * of it, side by side. The buyer sends a request to the batch they pick.
 */
class ItemController extends Controller
{
    public function show(string $slug, ListingPresenter $presenter): View
    {
        $item = Item::where('slug', $slug)->where('status', Item::APPROVED)->with('category.parent')->firstOrFail();
        $batches = $item->batches()->visibleOnStorefront()->with(Catalog::CARD_RELATIONS)
            ->orderByDesc('in_stock')->orderBy('price')->orderByDesc('approved_at')->get();

        return view('storefront.item', [
            'item' => $item,
            'specs' => $presenter->itemSpecs($item),
            'drawing' => $presenter->itemDrawing($item),
            'batches' => $batches,
            'presenter' => $presenter,
        ]);
    }
}
