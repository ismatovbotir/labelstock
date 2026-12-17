<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\AttributeType;
use App\Models\Attribute;

/**
 * The value a new listing form starts with: `attributes.default_value`, set by the super admin in the
 * category's Parameters tab (select: option id, multiple choice: ids, number, text). Sellers can change it.
 * Sub-categories share their parent's fields, so they share the defaults too.
 */
final class FieldDefaults
{
    public static function for(Attribute $attribute): mixed
    {
        $value = $attribute->default_value;
        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        return match ($attribute->type) {
            AttributeType::Select => $attribute->options->contains('id', (int) $value) ? (int) $value : null,
            AttributeType::Multi => array_values(array_intersect(array_map('intval', (array) $value), $attribute->options->pluck('id')->all())) ?: null,
            AttributeType::Number => is_numeric($value) ? $value + 0 : null,
            AttributeType::Text => is_string($value) ? $value : null,
            default => null, // size and shape: always the seller's own
        };
    }

    /** Readable default for the admin list ("Black", "1", "USB, Wi-Fi"), or null. */
    public static function label(Attribute $attribute): ?string
    {
        $v = self::for($attribute);

        return match (true) {
            $v === null => null,
            $attribute->type === AttributeType::Select => $attribute->options->firstWhere('id', $v)?->t('value'),
            $attribute->type === AttributeType::Multi => $attribute->options->whereIn('id', $v)->map->t('value')->implode(', '),
            default => trim($v.' '.$attribute->unit),
        };
    }

    /** Store a default given by English option names (seeders). */
    public static function setByName(Attribute $attribute, mixed $value): void
    {
        $find = fn (string $en) => $attribute->options->first(fn ($o) => $o->t('value', 'en') === $en)?->id;
        $attribute->default_value = match ($attribute->type) {
            AttributeType::Select => $find((string) $value),
            AttributeType::Multi => array_values(array_filter(array_map($find, (array) $value))) ?: null,
            default => $value,
        };
        $attribute->save();
    }
}
