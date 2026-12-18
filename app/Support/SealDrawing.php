<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * The seal design picture for security seal (VOID) labels (2026-12-18), from the seal parameters: one label as applied
 * (film colour, numbering) and after peeling (the hidden pattern left behind, a clean lift, eggshell cracks or a
 * holographic film). Drawn by x-admin.seal-design; null for other labels.
 */
final class SealDrawing
{
    /** Film colours: fill, pattern ink, silver/holographic get gradients in the component. */
    private const COLORS = [
        'silver' => ['fill' => '#cfd4d9', 'ink' => '#6b7178'],
        'white' => ['fill' => '#ffffff', 'ink' => '#9aa0a6'],
        'red' => ['fill' => '#d33b2c', 'ink' => '#8f1f15'],
        'blue' => ['fill' => '#2a62b8', 'ink' => '#173c75'],
        'transparent' => ['fill' => '#ffffff', 'ink' => '#7a8088'],
    ];

    /** @param Collection<int, \App\Models\Attribute> $fields */
    public static function build(Collection $fields, array $values, float $w, float $h, bool $round): ?array
    {
        $en = function (string $code) use ($fields, $values): string {
            $a = $fields->firstWhere('code', $code);
            $id = $a ? ($values[$a->id] ?? null) : null;

            return $id && ! is_array($id) ? mb_strtolower((string) $a->options->firstWhere('id', (int) $id)?->t('value', 'en')) : '';
        };
        if (! $fields->contains('code', 'seal_type')) {
            return null;
        }
        $type = $en('seal_type');
        $pattern = $en('seal_pattern');
        $color = $en('seal_color');
        $numbering = $en('seal_numbering');

        $kind = match (true) {
            str_contains($type, 'eggshell') || str_contains($type, 'destructible') => 'eggshell',
            str_contains($type, 'holo') => 'holo',
            str_contains($type, 'no residue') => 'clean',
            default => 'residue',                       // "VOID, leaves residue" and not chosen yet
        };
        $key = collect(array_keys(self::COLORS))->first(fn ($c) => str_contains($color, $c)) ?? 'silver';

        return [
            'w' => $w, 'h' => $h, 'round' => $round, 'kind' => $kind, 'color' => $key,
            'fill' => self::COLORS[$key]['fill'], 'ink' => self::COLORS[$key]['ink'], 'clear' => $key === 'transparent',
            'pattern' => match (true) {
                str_contains($pattern, 'checker') => 'checker',
                str_contains($pattern, 'opened') => 'opened',
                str_contains($pattern, 'logo') => 'logo',
                default => 'void',
            },
            'numbering' => match (true) {
                str_contains($numbering, 'barcode') || str_contains($numbering, 'qr') => 'code',
                str_contains($numbering, 'sequential') => 'numbers',
                default => 'none',
            },
            'caption' => match ($kind) {
                'eggshell' => __('Breaks into pieces when someone tries to peel it'),
                'holo' => __('Holographic film: hard to copy'),
                'clean' => __('Peeled: the pattern shows in the label, the surface stays clean'),
                default => __('Peeled: the pattern stays on the surface'),
            },
        ];
    }
}
