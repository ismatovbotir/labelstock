<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttributeType;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\Item;
use App\Models\Listing;
use App\Models\Seller;
use App\Support\DependentFields;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Global items for categories that use them (labels): the item is the set of item-parameter values.
 * Values are normalized to strings keyed by attribute code, so the same label gets the same key whoever lists it,
 * and items can be matched with plain JSON lookups.
 */
final class ItemCatalog
{
    public function __construct(private readonly ListingNameBuilder $names) {}

    /** @return Collection<int, Attribute> the category's item parameters (own and inherited) */
    public function itemFields(Category $category): Collection
    {
        return $category->usesItems() ? $category->fieldAttributes()->filter->isItemField()->values() : collect();
    }

    /**
     * Item values from form/listing values (attribute id => raw), keyed by code; empty ones left out.
     * A dependent field (colour code) counts only while its parent asks for it.
     *
     * @return array<string, string>
     */
    public function normalize(Category $category, array $values): array
    {
        $all = $category->fieldAttributes();
        $out = [];
        foreach ($this->itemFields($category) as $a) {
            if (! DependentFields::active($all, $a, $values)) {
                continue;
            }
            $v = $this->normalizeOne($a, $values[$a->id] ?? null);
            if ($v !== null) {
                $out[$a->code] = $v;
            }
        }
        ksort($out);

        return $out;
    }

    /** Null until every required item parameter is filled. */
    public function key(Category $category, array $values): ?string
    {
        $normalized = $this->normalize($category, $values);
        foreach ($this->itemFields($category) as $a) {
            if ($a->is_required && ! isset($normalized[$a->code])) {
                return null;
            }
        }

        return $normalized === [] ? null : sha1($category->id.'|'.json_encode($normalized));
    }

    /**
     * Items whose values include every filled item value (for the seller's step 1). Approved items, plus the
     * seller's own pending ones. Exact match first. `owned` is true for items the seller has a batch on or created.
     *
     * @return Collection<int, Item>
     */
    public function matches(Category $category, array $values, ?Seller $seller = null, int $limit = 40): Collection
    {
        if (! $category->usesItems()) {
            return collect();
        }
        $normalized = $this->normalize($category, $values);
        $key = $this->key($category, $values);
        $query = Item::query()->where('category_id', $category->id)
            ->where(fn ($q) => $q->where('status', Item::APPROVED)
                ->when($seller, fn ($q) => $q->orWhere('created_by_seller_id', $seller->id)));
        foreach ($normalized as $code => $value) {
            $query->where("values->{$code}", $value);
        }

        return $query->withCount(['batches as live_batches_count' => fn ($q) => $q->visibleOnStorefront()])
            ->when($seller, fn ($q) => $q->withExists(['batches as has_own_batch' => fn ($b) => $b->where('seller_id', $seller->id)]))
            ->orderByRaw('case when `key` = ? then 0 else 1 end', [$key ?? ''])
            ->orderByDesc('live_batches_count')->latest('id')->limit($limit)->get()
            ->each(fn (Item $i) => $i->setAttribute('owned', $seller !== null
                && ((bool) $i->has_own_batch || $i->created_by_seller_id === $seller->id)));
    }

    /** Find the batch's item by its values, or create it (pending, reviewed with this batch). */
    public function assign(Listing $listing, array $values): ?Item
    {
        $category = $listing->category;
        $key = $category ? $this->key($category, $values) : null;
        if ($key === null) {
            if ($listing->item_id !== null) {
                $listing->forceFill(['item_id' => null])->saveQuietly();
            }

            return null;
        }
        $item = Item::firstWhere(['category_id' => $category->id, 'key' => $key]);
        if (! $item) {
            $item = new Item(['category_id' => $category->id, 'key' => $key, 'values' => $this->normalize($category, $values),
                'status' => Item::PENDING, 'created_by_seller_id' => $listing->seller_id]);
            $this->name($item, $category, $values);
            $item->save();
        }
        if ($listing->item_id !== $item->id) {
            $listing->forceFill(['item_id' => $item->id])->saveQuietly();
        }

        return $item;
    }

    /**
     * Find or create an approved item straight from item values (attribute id => raw): the master catalog the super
     * admin and the production seeder start from, so sellers can pick a ready item in step 1. Null if a required item
     * value is missing.
     */
    public function ensure(Category $category, array $values): ?Item
    {
        $key = $this->key($category, $values);
        if ($key === null) {
            return null;
        }
        $item = Item::firstWhere(['category_id' => $category->id, 'key' => $key]);
        if (! $item) {
            $item = new Item(['category_id' => $category->id, 'key' => $key, 'values' => $this->normalize($category, $values),
                'status' => Item::APPROVED]);
            $item->approved_at = now();
            $this->name($item, $category, $values);
            $item->save();
        }

        return $item;
    }

    /** Approve a pending item together with its first batch. */
    public function approve(Item $item): void
    {
        if (! $item->isApproved()) {
            $item->forceFill(['status' => Item::APPROVED, 'approved_at' => now()])->save();
        }
    }

    /**
     * Merge duplicate items into one (super admin): every batch of the others takes the target's item values
     * (its name and slug are generated again) and moves to the target; the emptied items are deleted. The target is
     * approved if any of the merged items was. Returns how many batches moved.
     *
     * @param  iterable<Item>  $sources
     */
    public function merge(Item $target, iterable $sources): int
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($target, $sources): int {
            $target->loadMissing('category');
            $fieldIds = $this->itemFields($target->category)->pluck('id')->all();
            $itemValues = $this->formValues($target);
            $service = app(ListingService::class);
            $moved = 0;
            $approve = $target->isApproved();

            foreach ($sources as $source) {
                if ($source->id === $target->id || $source->category_id !== $target->category_id) {
                    continue;
                }
                $approve = $approve || $source->isApproved();
                foreach ($source->batches()->with(['seller', 'category.parent', 'values.attribute'])->get() as $batch) {
                    // Item fields come from the target only (one it leaves empty is cleared); batch fields stay.
                    $values = array_diff_key($batch->formValues(), array_flip($fieldIds)) + $itemValues;
                    $values['_other'] = array_diff_key($batch->otherTexts(), array_flip($fieldIds));
                    $service->save($batch->seller, ['category_id' => $batch->category_id, 'name_suffix' => $batch->name_suffix], $values, $batch);
                    $batch->forceFill(['item_id' => $target->id])->saveQuietly();
                    $moved++;
                }
                $source->delete();
            }
            if ($approve) {
                $this->approve($target);
            }
            $target->touch();

            return $moved;
        });
    }

    /** Form values (attribute id => raw) that reproduce the item, for "pick this item". @return array<int, mixed> */
    public function formValues(Item $item): array
    {
        $out = [];
        foreach ($this->itemFields($item->category) as $a) {
            $v = $item->values[$a->code] ?? null;
            if ($v === null) {
                continue;
            }
            $out[$a->id] = match ($a->type) {
                AttributeType::Size => array_combine(['w', 'h'], array_pad(array_map('floatval', explode('x', $v)), 2, null)),
                AttributeType::Select, AttributeType::Shape => (int) $v,
                AttributeType::Number => (float) $v,
                default => $v,
            };
        }

        return $out;
    }

    private function name(Item $item, Category $category, array $values): void
    {
        $itemValues = array_intersect_key($values, $this->itemFields($category)->keyBy('id')->all());
        $item->setTranslations('name', $this->names->names($category, $itemValues, null));
        $base = Str::limit($this->names->baseSlug($item->name), 180, '') ?: 'item';
        $slug = $base;
        for ($n = 2; Item::where('slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }
        $item->slug = $slug;
    }

    private function normalizeOne(Attribute $a, mixed $v): ?string
    {
        $num = fn ($x) => is_numeric($x) ? rtrim(rtrim(number_format((float) $x, 3, '.', ''), '0'), '.') : null;

        return match ($a->type) {
            AttributeType::Size => is_array($v) && is_numeric($v['w'] ?? null)
                ? $num($v['w']).'x'.($num($v['h'] ?? null) ?? $num($v['w'])) : null,
            AttributeType::Select, AttributeType::Shape => is_numeric($v) && (int) $v > 0 ? (string) (int) $v : null,
            AttributeType::Multi => is_array($v) && $v !== [] ? implode(',', collect($v)->map(fn ($x) => (int) $x)->sort()->values()->all()) : null,
            AttributeType::Number => $num($v),
            default => is_string($v) && trim($v) !== '' ? mb_strtolower(trim($v)) : null,
        };
    }
}
