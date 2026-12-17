<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\Category;
use App\Models\Seller;

/**
 * Producer / brand fields (decided 2026-12-15). Any select with an "Other" option lets the seller type the name
 * (stored in value_text next to the "Other" option). Labels, thermal paper and ribbons also fall back to the
 * company's own brand name (sellers.brand) when no producer is chosen or typed.
 */
final class Brands
{
    /** Producer/brand field per top-level category that falls back to the company brand. */
    public const CODES = ['labels' => 'material_producer', 'thermal-paper' => 'paper_producer', 'ribbons' => 'ribbon_brand'];

    public static function isOther(?AttributeOption $option): bool
    {
        return $option !== null && $option->t('value', 'en') === 'Other';
    }

    public static function otherOption(Attribute $attribute): ?AttributeOption
    {
        return $attribute->options->first(fn ($o) => self::isOther($o));
    }

    /** The category's brand field code (labels, paper, ribbons and their sub-categories), or null. */
    public static function codeFor(?Category $category): ?string
    {
        if (! $category) {
            return null;
        }
        $root = $category->parent_id ? ($category->parent?->slug ?? $category->slug) : $category->slug;

        return self::CODES[$root] ?? null;
    }

    /** The company brand used when the brand field is empty, or null. */
    public static function fallback(?Category $category, ?Seller $seller): ?string
    {
        return self::codeFor($category) && filled($seller?->brand) ? $seller->brand : null;
    }
}
