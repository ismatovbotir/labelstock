<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Picture of a thermal paper roll (2026-12-16), built from the listing's values (codes of the thermal-paper
 * category): the roll lying on its side, to scale (width × outer Ø), its core from the end, and the paper coming off
 * it with the black marks, side notches, holes and perforation at their step. Drawn by x-paper-roll.
 */
final class PaperDrawing
{
    /** Paper thickness per g/m² (mm): 48 g/m² ≈ 0.053 mm, 200 g/m² ≈ 0.22 mm. */
    private const MM_PER_GSM = 0.0011;

    private const COLORS = [
        'White' => '#fbfbf8', 'Yellow' => '#fbe99a', 'Pink' => '#f8cbd8', 'Blue' => '#c9dcf3', 'Green' => '#cdeccb', 'Orange' => '#fbd0a2',
    ];

    public static function build(Collection $fields, array $values): ?array
    {
        $num = function (string $code) use ($fields, $values): ?float {
            $a = $fields->firstWhere('code', $code);

            return $a && is_numeric($values[$a->id] ?? null) && (float) $values[$a->id] > 0 ? (float) $values[$a->id] : null;
        };
        $en = function (string $code) use ($fields, $values): ?string {
            $a = $fields->firstWhere('code', $code);
            $id = $a ? ($values[$a->id] ?? null) : null;

            return $id && is_numeric($id) ? $a->options->firstWhere('id', (int) $id)?->t('value', 'en') : null;
        };

        $width = $num('paper_width');
        if ($width === null || ! $fields->contains('code', 'paper_width')) {
            return null;
        }
        $length = $num('paper_length');            // m
        $density = $num('paper_density') ?? 55.0;  // g/m²
        $coreName = $en('paper_core');
        $coreless = $coreName !== null && str_contains(strtolower($coreName), 'coreless');
        $core = $coreless ? null : (LabelDrawing::coreMm($coreName) ?? 12.0);
        $wall = $core === null ? 0.0 : ($core >= 70 ? 4.0 : 2.0);
        $coreOuter = $core === null ? 8.0 : $core + 2 * $wall;

        // Outer Ø: as entered, else worked out from the length and thickness, else a drawn guess.
        $outer = $num('paper_diameter');
        $known = $outer !== null;
        if (! $known && $length) {
            $outer = sqrt($coreOuter ** 2 + 4 * $length * 1000 * $density * self::MM_PER_GSM / M_PI);
        }
        $estimated = ! $known && $length !== null;
        $outer = max($outer ?? $coreOuter * 3.2, $coreOuter + 6);

        $purposeEn = (string) $en('paper_purpose');
        $purpose = match (true) {
            str_starts_with($purposeEn, 'Price') => 'price',
            str_starts_with($purposeEn, 'Hang') => 'hang',
            str_starts_with($purposeEn, 'Ticket') => 'ticket',
            default => 'receipt',
        };
        $markEn = $en('black_mark');
        $notchEn = $en('notch');
        $holeEn = $en('hole');
        $mark = $markEn ? ['back' => str_contains($markEn, 'back'), 'pitch' => $num('mark_pitch'), 'height' => $num('mark_height') ?? 5.0] : null;
        $notch = $notchEn ? [
            'both' => str_contains($notchEn, 'Both'), 'center' => str_contains($notchEn, 'Center'),
            'pitch' => $num('notch_pitch'), 'height' => $num('notch_height') ?? 3.0, 'width' => $num('notch_width'),
        ] : null;
        $hole = $holeEn ? ['slot' => str_contains($holeEn, 'Slot'), 'd' => $num('hole_diameter') ?? 4.0] : null;
        // One piece (ticket, tag) = the black mark / notch step; tags without one look square-ish.
        $step = $mark['pitch'] ?? $notch['pitch'] ?? (in_array($purpose, ['price', 'hang'], true) ? round($width * 1.2) : null);

        $parts = [self::fmt($width).' mm'.($length ? ' × '.self::fmt($length).' m' : '')];
        if ($purpose !== 'receipt' && $step) {
            array_unshift($parts, self::fmt($width).'×'.self::fmt($step).' mm'); // one tag / ticket
        }
        if ($known || $estimated) {
            $parts[] = ($known ? 'Ø ' : 'Ø ≈ ').self::fmt(round($outer)).' mm';
        }
        $parts[] = $core === null ? __('coreless') : __('core :d mm', ['d' => self::fmt($core)]);
        if ($num('paper_density')) {
            $parts[] = self::fmt($density).' g/m²';
        }

        return [
            'width' => $width, 'length' => $length, 'outer' => $outer, 'known' => $known, 'estimated' => $estimated,
            'core' => $core, 'coreOuter' => $coreOuter, 'coreless' => $core === null,
            'plastic' => str_contains(strtolower((string) $en('core_material')), 'plastic'),
            'color' => self::COLORS[$en('paper_color') ?? 'White'] ?? self::COLORS['White'],
            'top' => str_contains((string) $en('paper_coating'), 'TOP'),
            'purpose' => $purpose, 'step' => $step, 'mark' => $mark, 'notch' => $notch, 'hole' => $hole,
            'perforation' => $en('perforation') === 'Yes',
            'caption' => implode(' · ', $parts),
        ];
    }

    private static function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    }
}
