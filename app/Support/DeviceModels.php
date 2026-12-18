<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ListingStatus;
use App\Models\Category;
use App\Models\Listing;
use App\Models\PartFit;
use Illuminate\Support\Collection;

/**
 * Device models for spare parts (2026-12-18): a printer / PDA / scanner model is its brand + model, as sellers entered
 * them. Accessories are matched to models (not to listings), so a match outlives any one device listing.
 */
final class DeviceModels
{
    public const DEVICES = ['printers', 'pdas', 'scanners'];

    public const PARTS = 'accessories';

    /** "Urovo" + "DT-50 Pro" → "urovo|dt50pro": case, spaces and dashes don't matter. */
    public static function key(string $brand, string $model): string
    {
        $norm = fn (string $s) => mb_strtolower(preg_replace('/[\s\-_.\/]+/u', '', $s));

        return $norm($brand).'|'.$norm($model);
    }

    /** @return array{brand: string, model: string, key: string, category_id: int}|null for a device listing */
    public static function forListing(Listing $listing): ?array
    {
        $listing->loadMissing(['category.parent', 'values.attribute.options']);
        $root = $listing->category->parent ?? $listing->category;
        if (! in_array($root->slug, self::DEVICES, true)) {
            return null;
        }
        $brand = $model = '';
        foreach ($listing->values as $v) {
            if ($v->attribute?->code === 'brand') {
                $brand = filled($v->value_text) ? (string) $v->value_text : (string) $v->attribute->options->firstWhere('id', $v->attribute_option_id)?->t('value', 'en');
            } elseif ($v->attribute?->code === 'model') {
                $model = trim((string) $v->value_text);
            }
        }
        if ($model === '') {
            return null;
        }

        return ['brand' => $brand, 'model' => $model, 'key' => self::key($brand, $model), 'category_id' => $root->id];
    }

    /** Every model on the site (any device listing not a draft or rejected), with its listing count. */
    public static function all(): Collection
    {
        $ids = Category::whereIn('slug', self::DEVICES)->whereNull('parent_id')->get()
            ->flatMap(fn ($c) => $c->children()->pluck('id')->push($c->id));

        return Listing::whereIn('category_id', $ids)
            ->whereNotIn('status', [ListingStatus::Draft, ListingStatus::Rejected])
            ->with(['category.parent', 'values.attribute.options'])->get()
            ->map(fn ($l) => self::forListing($l))->filter()
            ->groupBy('key')
            ->map(fn ($g) => $g->first() + ['count' => $g->count()])
            ->sortBy(fn ($m) => mb_strtolower($m['brand'].' '.$m['model']))->values();
    }

    /** Live accessories confirmed to fit this device listing's model. */
    public static function partsFor(Listing $device, int $limit = 4, ?int $sellerId = null): Collection
    {
        $model = self::forListing($device);
        if (! $model) {
            return collect();
        }

        return Listing::visibleOnStorefront()
            ->whereIn('id', PartFit::where('model_key', $model['key'])->select('listing_id'))
            ->when($sellerId, fn ($q) => $q->where('seller_id', $sellerId))
            ->with(\App\Livewire\Storefront\Catalog::CARD_RELATIONS)
            ->orderByDesc('in_stock')->latest('approved_at')->limit($limit)->get();
    }
}
