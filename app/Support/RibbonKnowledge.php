<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\AttributeOption;

/**
 * Built-in knowledge: which label materials each ribbon type prints on and what it is for.
 * Sellers don't answer this; it follows from the ribbon type (`ribbon_type`), and buyers see it
 * on the listing. Texts are English keys, translated in lang/*.json.
 */
final class RibbonKnowledge
{
    /** @var array<string, array{media: list<string>, use: string, durability: string}> by the type option's English name */
    private const TYPES = [
        'wax' => [
            'media' => ['Uncoated paper', 'Coated (semi-gloss) paper'],
            'use' => 'Shipping, warehouse and shelf labels, price tags',
            'durability' => 'Short to medium life; smudges if rubbed hard',
        ],
        'wax/resin' => [
            'media' => ['Coated (semi-gloss) paper', 'PP and PE film (matte or gloss)', 'Some PET'],
            'use' => 'Product, retail and chilled-food labels',
            'durability' => 'Good scratch and smudge resistance, withstands moisture',
        ],
        'resin' => [
            'media' => ['PET (polyester) film', 'PP and PE film', 'Polyimide (heat-resistant)', 'Textile care labels'],
            'use' => 'Chemicals, electronics, outdoor and medical labels',
            'durability' => 'Highest: resists solvents, heat, scratches and sunlight',
        ],
        'wash care' => [
            'media' => ['Nylon taffeta', 'Polyester satin', 'Cotton and textile tapes'],
            'use' => 'Garment care labels: washing, ironing and size marks',
            'durability' => 'Withstands washing, dry cleaning and ironing',
        ],
    ];

    public const CODE = 'ribbon_type';

    /** @return array{media: list<string>, use: string, durability: string}|null translated, for one type option */
    public static function forOption(?AttributeOption $option): ?array
    {
        $type = $option ? self::TYPES[mb_strtolower(trim((string) $option->t('value', 'en')))] ?? null : null;

        return $type === null ? null : [
            'media' => array_map(fn ($m) => __($m), $type['media']),
            'use' => __($type['use']),
            'durability' => __($type['durability']),
        ];
    }

    /** Spec rows a buyer sees under the ribbon type. @return list<array{code: string, label: string, value: string}> */
    public static function specRows(?AttributeOption $option): array
    {
        $k = self::forOption($option);

        return $k === null ? [] : [
            ['code' => 'ribbon_media', 'label' => __('Prints on'), 'value' => implode(', ', $k['media'])],
            ['code' => 'ribbon_use', 'label' => __('Typical use'), 'value' => $k['use']],
            ['code' => 'ribbon_durability', 'label' => __('Durability'), 'value' => $k['durability']],
        ];
    }
}
