<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Category;
use Illuminate\Support\Collection;

/**
 * Units a batch can be counted in. Labels: labels, rolls, boxes. Thermal paper follows its purpose: receipts and
 * tickets in rolls, boxes, cartons; price tags and hang tags in pieces of that kind, rolls, boxes. Other
 * categories use their sale mode's units (config('labelstock.units'), keyed by the top-level category slug).
 */
final class Units
{
    /**
     * @param  array<int|string, mixed>  $values  attribute values keyed by attribute id (to read the purpose)
     * @return list<string>
     */
    public static function for(?Category $category, array $values = []): array
    {
        if (! $category) {
            return config('labelstock.units.labels');
        }
        $root = $category->parent_id ? ($category->parent?->slug ?? $category->slug) : $category->slug;
        $byPurpose = config("labelstock.units_by_purpose.$root");

        if ($byPurpose && ($purpose = self::purpose($category->fieldAttributes(), $values)) && isset($byPurpose[$purpose])) {
            return $byPurpose[$purpose];
        }
        if ($byPurpose) {
            return array_values($byPurpose)[0]; // until a purpose is picked: the first one's units (receipt rolls)
        }

        $units = config("labelstock.units.$root") ?? $category->saleMode()->units();

        // Fan-fold labels come in stacks, not rolls.
        return $values !== [] && in_array('rolls', $units, true) && SupplyForm::isFanfold($category->fieldAttributes(), $values)
            ? array_map(fn ($u) => $u === 'rolls' ? 'stacks' : $u, $units) : $units;
    }

    /** The wound or folded unit among these: rolls, or stacks (fan-fold); null for goods without either. */
    public static function wound(array $units): ?string
    {
        return in_array('rolls', $units, true) ? 'rolls' : (in_array('stacks', $units, true) ? 'stacks' : null);
    }

    /** Rolls ↔ stacks when the type changed (roll / fan-fold); any other unit stays. */
    public static function swapWound(string $unit, array $units): string
    {
        return in_array($unit, ['rolls', 'stacks'], true) ? (self::wound($units) ?? $unit) : $unit;
    }

    /**
     * Units the batch's quantity may be counted in (labels: labels or rolls, not boxes).
     *
     * @return list<string>
     */
    public static function forQuantity(?Category $category, array $values = []): array
    {
        $units = self::for($category, $values);
        $root = $category ? ($category->parent_id ? ($category->parent?->slug ?? $category->slug) : $category->slug) : 'labels';
        $allowed = config("labelstock.quantity_units.$root");
        if (! $allowed && $category && ! $category->isStock()) {
            return [$units[0]]; // equipment, ribbons…: counted in pieces (ribbons in rolls), boxes only for packing
        }

        return $allowed ? array_values(array_intersect($units, $allowed)) ?: $units : $units;
    }

    /** All unit keys, for validating stored values. @return list<string> */
    public static function all(): array
    {
        return ['labels', 'price_tags', 'tags', 'rolls', 'stacks', 'boxes', 'cartons', 'cases', 'pcs', 'sets'];
    }

    /** English name of the chosen purpose option (attribute "paper_purpose"), e.g. "Receipt", "Price tag". */
    private static function purpose(Collection $fields, array $values): ?string
    {
        $attribute = $fields->firstWhere('code', 'paper_purpose');
        $id = $attribute ? (int) ($values[$attribute->id] ?? 0) : 0;

        return $id ? $attribute->options->firstWhere('id', $id)?->t('value', 'en') : null;
    }
}
