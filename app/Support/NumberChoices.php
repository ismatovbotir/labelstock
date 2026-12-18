<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Attribute;
use Illuminate\Support\Collection;

/**
 * Standard values offered for a number field, picked from a list with "Other…" for any number (decided
 * 2026-12-18). The value is still stored as a number, so names, drawings and range filters keep working.
 * Thermal paper density follows the paper's purpose; until a purpose is chosen every standard density is offered.
 */
final class NumberChoices
{
    /** g/m² by the purpose option's English name. */
    public const PAPER_DENSITY = [
        'Receipt' => [48, 52, 55, 58, 60, 65, 70],
        'Ticket / queue' => [80, 100, 120, 150],
        'Price tag' => [70, 80, 100],
        'Hang tag' => [150, 170, 190, 220, 250, 300],
    ];

    /**
     * @param  Collection<int, Attribute>  $fields  the category's fields
     * @param  array<int|string, mixed>  $values  form values by attribute id
     * @return list<int|float> empty when the field is typed freely
     */
    public static function for(Collection $fields, Attribute $attribute, array $values): array
    {
        if ($attribute->code !== 'paper_density') {
            return [];
        }
        $purpose = $fields->firstWhere('code', 'paper_purpose');
        $option = $purpose ? $purpose->options->firstWhere('id', (int) ($values[$purpose->id] ?? 0)) : null;
        $en = $option ? (string) $option->t('value', 'en') : null;

        if ($en !== null && isset(self::PAPER_DENSITY[$en])) {
            return self::PAPER_DENSITY[$en];
        }
        $all = array_values(array_unique(array_merge(...array_values(self::PAPER_DENSITY))));
        sort($all);

        return $all;
    }

    /** "55" for 55, 55.0 or "55.00": the form the options use. */
    public static function key(mixed $value): string
    {
        return is_numeric($value) ? rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.') : '';
    }
}
