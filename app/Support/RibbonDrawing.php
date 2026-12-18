<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Picture of a thermal-transfer ribbon roll (2026-12-18), built from the ribbons category's values: the roll seen
 * from the front, to scale (ribbon width × outer Ø) in the ribbon colour, the core sticking out at its own width with
 * its notches, and the roll from the end (core hole, notch). Drawn by x-admin.ribbon-roll.
 */
final class RibbonDrawing
{
    /** Ribbon film + ink, mm: 110 mm × 300 m on a 1″ core comes out ≈ 68 mm across. */
    private const THICKNESS = 0.01;

    /** Core wall, mm (paper and plastic alike). */
    private const WALL = 2.5;

    /** Ink colour by the colour option's English name: [fill, stroke]. */
    private const COLORS = [
        'Black' => ['#1d1f22', '#000000'], 'White' => ['#f6f6f2', '#b9b6aa'], 'Red' => ['#c62828', '#8e1c1c'],
        'Blue' => ['#1f4fa3', '#163a78'], 'Green' => ['#2e7d32', '#1f5a23'], 'Gold' => ['#c9a227', '#94761b'],
        'Silver' => ['#b9bdc3', '#8a8f96'],
    ];

    public static function build(Collection $fields, array $values): ?array
    {
        if (! $fields->contains('code', 'ribbon_type')) {
            return null;
        }
        $num = function (string $code) use ($fields, $values): ?float {
            $a = $fields->firstWhere('code', $code);

            return $a && is_numeric($values[$a->id] ?? null) && (float) $values[$a->id] > 0 ? (float) $values[$a->id] : null;
        };
        $en = function (string $code) use ($fields, $values): ?string {
            $a = $fields->firstWhere('code', $code);
            $id = $a ? ($values[$a->id] ?? null) : null;

            return $id && is_numeric($id) ? $a->options->firstWhere('id', (int) $id)?->t('value', 'en') : null;
        };

        $width = $num('width');
        if ($width === null) {
            return null;
        }
        $coreWidth = $num('core_width');
        $coreWidthGiven = $coreWidth !== null;
        $coreWidth = max($coreWidth ?? $width, $width);      // left empty (or too small): as wide as the ribbon
        $length = $num('length');                            // m

        $core = LabelDrawing::coreMm($en('core')) ?? 25.4;   // inner Ø
        $coreOuter = $core + 2 * self::WALL;
        $known = $length !== null;
        $outer = $known
            ? sqrt($coreOuter ** 2 + 4 * $length * 1000 * self::THICKNESS / M_PI)
            : $coreOuter * 2.2;                              // drawn only

        $notchEn = (string) $en('core_notch');
        $notch = match (true) {
            str_starts_with($notchEn, 'Both') => 'both',
            str_starts_with($notchEn, 'One') => 'one',
            default => null,
        };
        $colorEn = $en('ribbon_color') ?? 'Black';
        [$fill, $stroke] = self::COLORS[$colorEn] ?? self::COLORS['Black'];
        $ink = $en('ink_side');

        $parts = [self::fmt($width).' mm'.($length ? ' × '.self::fmt($length).' m' : '')];
        $parts[] = __('core :d mm', ['d' => self::fmt($core)]).' · '.__('core width :w mm', ['w' => self::fmt($coreWidth)]);
        if ($notch) {
            $parts[] = $notch === 'both' ? __('notch on both sides') : __('notch on one side');
        }
        if ($known) {
            $parts[] = 'Ø ≈ '.self::fmt(round($outer)).' mm';
        }
        if ($ink) {
            $parts[] = __('ink :side', ['side' => $ink]);
        }

        return [
            'width' => $width, 'coreWidth' => $coreWidth, 'coreWidthGiven' => $coreWidthGiven, 'length' => $length,
            'core' => $core, 'coreOuter' => $coreOuter, 'outer' => $outer, 'known' => $known,
            'notch' => $notch, 'fill' => $fill, 'stroke' => $stroke, 'light' => in_array($colorEn, ['White', 'Silver', 'Gold'], true),
            'plastic' => str_contains(strtolower((string) $en('core_material')), 'plastic'),
            'ink' => $ink, 'caption' => implode(' · ', $parts),
        ];
    }

    private static function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    }
}
