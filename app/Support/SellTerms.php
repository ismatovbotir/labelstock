<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Category;

/**
 * How a batch is sold (decided 2026-12-18): the smallest amount a buyer can take. Asked on the last step of the
 * seller's form for roll goods (labels, thermal paper, ribbons: categories whose units include rolls):
 * by the roll, by the box, or the whole batch only. New forms start at "by the roll".
 */
final class SellTerms
{
    public const OPTIONS = ['roll', 'box', 'batch'];

    public const DEFAULT = 'roll';

    /** @param array<int|string, mixed> $values attribute values (thermal paper units follow its purpose) */
    public static function applies(?Category $category, array $values = []): bool
    {
        return $category !== null && Units::wound(Units::for($category, $values)) !== null;
    }

    /** What the seller picks in the form. */
    public static function label(string $term, bool $fanfold = false): string
    {
        return match ($term) {
            'roll' => $fanfold ? __('By the stack') : __('By the roll'),
            'box' => __('By the box'),
            'batch' => __('Whole batch only'),
            default => $term,
        };
    }

    /**
     * The unit a buyer requests in: rolls (by the roll), boxes (by the box), "batch" (whole batch only), or the
     * listing's own unit when it has no sell terms (equipment, older batches).
     */
    public static function requestUnit(\App\Models\Listing $listing): string
    {
        return match ($listing->sell_by) {
            'roll' => SupplyForm::listingIsFanfold($listing) ? 'stacks' : 'rolls',
            'box' => 'boxes',
            'batch' => 'batch',
            default => $listing->unit,
        };
    }

    /** Most a buyer can request in that unit: the stock worked out in rolls / boxes, or null when packing is missing. */
    public static function requestMax(\App\Models\Listing $listing): ?int
    {
        $unit = self::requestUnit($listing);
        if ($unit === 'batch') {
            return 1;
        }
        if ($unit === $listing->unit) {
            return max(1, (int) $listing->quantity);
        }
        $ratio = Packing::of($listing->loadMissing('values.attribute'))->ratio($unit, $listing->unit, true); // listing units in one roll/box

        return $ratio ? max(1, (int) floor($listing->quantity / $ratio)) : null;
    }

    /** What a buyer reads, e.g. "From 1 roll". */
    public static function buyerText(\App\Models\Listing $listing): ?string
    {
        return match ($listing->sell_by) {
            'roll' => SupplyForm::listingIsFanfold($listing) ? __('From 1 stack') : __('From 1 roll'),
            'box' => __('From 1 box'),
            'batch' => __('Whole batch only'),
            default => null,
        };
    }
}
