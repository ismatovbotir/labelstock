<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Attribute;
use App\Models\Listing;
use Illuminate\Support\Collection;

/**
 * How labels are supplied (2026-12-29), the "Type" field (code supply_form): on a roll, or fan-fold (folded zigzag in
 * a stack). Fan-fold labels have no core and no winding (DependentFields::WHEN_NOT) and are counted in stacks
 * instead of rolls; a stack takes the roll's place everywhere (labels_per_roll, rolls_per_box, "by the roll").
 */
final class SupplyForm
{
    public const CODE = 'supply_form';

    public const ROLL = 'Roll';

    public const FANFOLD = 'Fan-fold';

    /** @param array<int|string, mixed> $values keyed by attribute id */
    public static function isFanfold(Collection $fields, array $values): bool
    {
        $attribute = $fields->firstWhere('code', self::CODE);
        $id = $attribute ? (int) ($values[$attribute->id] ?? 0) : 0;

        return $id > 0 && $attribute->options->firstWhere('id', $id)?->t('value', 'en') === self::FANFOLD;
    }

    public static function listingIsFanfold(Listing $listing): bool
    {
        $listing->loadMissing('values.attribute', 'values.option');

        return $listing->values->first(fn ($v) => $v->attribute?->code === self::CODE)?->option?->t('value', 'en') === self::FANFOLD;
    }

    /** The field's name as shown: "Labels per roll" reads "Labels per stack" on fan-fold labels. */
    public static function fieldName(Attribute $attribute, bool $fanfold): string
    {
        return $fanfold && $attribute->code === 'labels_per_roll' ? __('Labels per stack') : $attribute->t('name');
    }
}
