<?php

declare(strict_types=1);

namespace App\Support;

use App\Livewire\Storefront\Catalog;
use App\Models\CategoryLink;
use App\Models\Listing;

/** "Goes well with" blocks for a listing page, from the super admin's category links. */
final class RelatedListings
{
    /** @return list<array{title: string, items: \Illuminate\Support\Collection, url: string}> blocks with something to show */
    public static function for(Listing $listing, int $perBlock = 4, ?int $sellerId = null): array
    {
        $blocks = [];
        // A printer / PDA / scanner: the spare parts the super admin matched to its model come first (2026-12-18).
        if (($parts = DeviceModels::partsFor($listing, $perBlock, $sellerId))->isNotEmpty()) {
            $model = DeviceModels::forListing($listing);
            $root = \App\Models\Category::whereNull('parent_id')->where('slug', DeviceModels::PARTS)->first();
            $blocks[] = ['title' => __('Spare parts for :model', ['model' => trim($model['brand'].' '.$model['model'])]), 'items' => $parts,
                'url' => $root ? lroute('catalog.category', $root).'?'.http_build_query(['q' => $model['model']]) : lroute('catalog'), 'category' => $root, 'parts' => true];
        }
        foreach (CategoryLink::forListing($listing) as $link) {
            $target = $link->targetCategory;
            $ids = $target->children()->pluck('id')->push($target->id);
            $items = Listing::visibleOnStorefront()
                ->whereIn('category_id', $ids)->whereKeyNot($listing->id)
                ->when($sellerId, fn ($q) => $q->where('seller_id', $sellerId))
                ->when($link->target_option_id, fn ($q) => $q->whereHas('values', fn ($v) => $v->where('attribute_option_id', $link->target_option_id)))
                ->with(Catalog::CARD_RELATIONS)
                ->orderByDesc('in_stock')->latest('approved_at')->limit($perBlock)->get();
            if ($items->isEmpty()) {
                continue;
            }
            $query = $link->targetOption ? '?'.http_build_query(['f' => [$link->targetOption->attribute->code => [$link->target_option_id]]]) : '';
            $blocks[] = ['title' => $link->targetLabel(), 'items' => $items, 'url' => lroute('catalog.category', $target).$query, 'category' => $target];
        }

        return $blocks;
    }
}
