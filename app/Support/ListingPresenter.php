<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Listing;
use App\Services\ListingNameBuilder;
use Illuminate\Support\Collection;

/**
 * Buyer-facing view of a listing: formatted specs, the label drawing, and the short summary
 * used on catalog cards. Expects `category`, `values.attribute.options` and `values.shape` loaded.
 */
final class ListingPresenter
{
    public function __construct(private readonly ListingNameBuilder $names) {}

    /** @return Collection<int, array{code: string, label: string, value: string}> in the category's field order */
    public function specs(Listing $listing): Collection
    {
        $round = $this->shapeValue($listing)?->shape?->isRound() ?? false;

        $form = $listing->formValues();
        $other = $listing->otherTexts();
        $fanfold = SupplyForm::listingIsFanfold($listing);
        // Labels, paper, ribbons: no producer chosen → the company's own brand.
        $brandCode = \App\Support\Brands::codeFor($listing->category);
        $brandAttr = $brandCode ? $listing->category->fieldAttributes()->firstWhere('code', $brandCode) : null;
        $fallback = $brandAttr && ! $listing->values->contains('attribute_id', $brandAttr->id)
            ? \App\Support\Brands::fallback($listing->category, $listing->seller) : null;

        $specs = $listing->values
            ->unique('attribute_id')
            ->sortBy(fn ($v) => [$v->attribute->in_name ? 0 : 1, $v->attribute->in_name ? $v->attribute->name_order : $v->attribute->sort])
            ->map(fn ($v) => [
                'code' => $v->attribute->code,
                'label' => SupplyForm::fieldName($v->attribute, $fanfold),
                'value' => $other[$v->attribute_id] ?? $this->names->formatValue($v->attribute, $form[$v->attribute_id] ?? null, null, $round),
            ])
            ->filter(fn ($s) => $s['value'] !== null)
            // Built-in knowledge right after the ribbon type: what it prints on, use, durability.
            ->flatMap(fn ($s) => $s['code'] === RibbonKnowledge::CODE
                ? [$s, ...RibbonKnowledge::specRows($listing->values->first(fn ($v) => $v->attribute->code === RibbonKnowledge::CODE)?->option)]
                : [$s])
            ->values();

        return $fallback ? $specs->push(['code' => $brandCode, 'label' => $brandAttr->t('name'), 'value' => $fallback]) : $specs;
    }

    /** Thermal paper roll picture, or null for other categories / no width yet. */
    public function paper(Listing $listing): ?array
    {
        return PaperDrawing::build($listing->category->fieldAttributes(), $listing->formValues());
    }

    /** Ribbon roll picture (front and end view), or null for other categories / no width yet. */
    public function ribbon(Listing $listing): ?array
    {
        return \App\Support\RibbonDrawing::build($listing->category->fieldAttributes(), $listing->formValues());
    }

    /** Labels on the liner + roll from the side, or null when the listing has no label size. */
    public function layout(Listing $listing): ?array
    {
        return LabelDrawing::build(
            $listing->category->fieldAttributes(),
            $listing->formValues(),
            $this->shapeValue($listing)?->shape,
        );
    }

    /** Specs of a global item (its item parameters only), in name order. @return Collection<int, array{code: string, label: string, value: string}> */
    public function itemSpecs(\App\Models\Item $item): Collection
    {
        $catalog = app(\App\Services\ItemCatalog::class);
        $values = $catalog->formValues($item);
        $fields = $catalog->itemFields($item->category);
        $shapeField = $fields->firstWhere('type', \App\Enums\AttributeType::Shape);
        $round = $shapeField && ($id = $values[$shapeField->id] ?? null) ? (bool) \App\Models\LabelShape::find($id)?->isRound() : false;

        return $fields
            ->sortBy(fn ($a) => [$a->in_name ? 0 : 1, $a->in_name ? $a->name_order : $a->sort])
            ->map(fn ($a) => ['code' => $a->code, 'label' => $a->t('name'), 'value' => $this->names->formatValue($a, $values[$a->id] ?? null, null, $round)])
            ->filter(fn ($s) => $s['value'] !== null)->values();
    }

    /** One label to scale (item picture): shape, size, colour on its liner colour; no columns, no roll. */
    public function itemDrawing(\App\Models\Item $item): ?array
    {
        $catalog = app(\App\Services\ItemCatalog::class);
        $values = $catalog->formValues($item);
        $shapeField = $catalog->itemFields($item->category)->firstWhere('type', \App\Enums\AttributeType::Shape);
        $shape = $shapeField && ($id = $values[$shapeField->id] ?? null) ? \App\Models\LabelShape::find($id) : null;

        return LabelDrawing::build($item->category->fieldAttributes(), $values, $shape);
    }

    /** What sets this batch apart from other batches of its item (core, per roll, winding…). */
    public function batchSpecs(Listing $listing): Collection
    {
        $itemCodes = app(\App\Services\ItemCatalog::class)->itemFields($listing->category)->pluck('code')->all();

        return $this->specs($listing)->reject(fn ($s) => in_array($s['code'], $itemCodes, true))->values();
    }

    /** Up to three specs for a card (name parts first), skipping drawing-only details. */
    public function cardSpecs(Listing $listing): Collection
    {
        return $this->specs($listing)
            ->reject(fn ($s) => in_array($s['code'], ['labels_across', 'gap', 'shape'], true))
            ->take(3);
    }

    private function shapeValue(Listing $listing)
    {
        return $listing->values->first(fn ($v) => $v->label_shape_id !== null);
    }
}
