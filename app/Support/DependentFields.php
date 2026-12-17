<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Fields that only make sense when another field is set (by attribute code): a black mark needs its step and
 * height, a notch its step and height, a hole its diameter. They are shown and required only when the parent
 * field has a value, and dropped when it is cleared. Some need one particular option (WHEN): a label colour code
 * only when the label colour is "Colored".
 */
final class DependentFields
{
    /** parent code => dependent codes */
    public const MAP = [
        'black_mark' => ['mark_pitch', 'mark_height'],
        'notch' => ['notch_pitch', 'notch_height'],
        'hole' => ['hole_diameter'],
        'label_color' => ['label_color_code'],
    ];

    /** dependent code => the parent option (English name) it needs; others need any value */
    public const WHEN = [
        'label_color_code' => 'Colored',
    ];

    /** The parent option id this field needs, or null when any value will do. */
    public static function requiredOption(object $parent, string $code): ?int
    {
        $name = self::WHEN[$code] ?? null;

        return $name === null ? null
            : $parent->options->first(fn ($o) => strcasecmp((string) $o->t('value', 'en'), $name) === 0)?->id;
    }

    /**
     * Fields worked out instead of asked: on labels (categories with a label size) the black mark step
     * is the label height.
     */
    public static function derived(Collection $fields, string $code): bool
    {
        return $code === 'mark_pitch' && $fields->contains('code', 'size');
    }

    /** Fill the worked-out fields: mark_pitch = label height once a black mark is chosen. @param array<int|string, mixed> $values */
    public static function derive(Collection $fields, array $values): array
    {
        $pitch = $fields->firstWhere('code', 'mark_pitch');
        $size = $fields->firstWhere('code', 'size');
        $mark = $fields->firstWhere('code', 'black_mark');
        if (! $pitch || ! $size || ! $mark) {
            return $values;
        }
        $s = $values[$size->id] ?? null;
        $height = is_array($s) ? ($s['h'] ?? null) : null;
        $height = is_numeric($height) && $height > 0 ? $height : (is_array($s) ? ($s['w'] ?? null) : null);
        if (filled($values[$mark->id] ?? null) && is_numeric($height)) {
            $values[$pitch->id] = (float) $height;
        } else {
            unset($values[$pitch->id]);
        }

        return $values;
    }

    public static function parentCode(string $code): ?string
    {
        foreach (self::MAP as $parent => $children) {
            if (in_array($code, $children, true)) {
                return $parent;
            }
        }

        return null;
    }

    /** The parent attribute among $fields (keyed or not), if the category has it. */
    public static function parent(Collection $fields, string $code): ?object
    {
        $parent = self::parentCode($code);

        return $parent ? $fields->firstWhere('code', $parent) : null;
    }

    /** @param array<int|string, mixed> $values keyed by attribute id */
    public static function active(Collection $fields, object $attribute, array $values): bool
    {
        $parent = self::parent($fields, $attribute->code);

        if (! $parent) {
            return true;
        }
        $value = $values[$parent->id] ?? null;
        if (isset(self::WHEN[$attribute->code])) {
            return filled($value) && (int) $value === self::requiredOption($parent, $attribute->code);
        }

        return filled($value);
    }
}
