<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\AttributeType;
use App\Models\Attribute;
use App\Models\LabelShape;
use Illuminate\Support\Collection;

/**
 * Data for the two label drawings, built from a listing's attribute values (by attribute code):
 *
 *  1. labels on the liner: size, labels across, gap, liner width (x-admin.label-layout);
 *  2. the roll seen from the side: core, core wall, outer diameter, winding (x-admin.label-roll);
 *     for fan-fold labels, the folded stack.
 *
 * The outer diameter is an estimate: labels per roll × (label height + feed gap) gives the
 * length of liner, wound with a typical label + liner thickness around the core.
 */
final class LabelDrawing
{
    /** Liner edge on each side of the labels, mm. */
    public const LINER_MARGIN = 2.0;

    /** Gap between labels along the roll (feed direction), mm. Not asked from sellers. */
    public const FEED_GAP = 3.0;

    /** Label + liner thickness, mm. */
    public const THICKNESS = 0.15;

    /**
     * @param  Collection<int, Attribute>  $fields  the category's fields (inherited included), options loaded
     * @param  array<int|string, mixed>  $values  attribute_id => form value (size: ['w','h'], select: option id)
     */
    public static function build(Collection $fields, array $values, ?LabelShape $shape): ?array
    {
        $size = $fields->firstWhere('code', 'size') ?? $fields->firstWhere('type', AttributeType::Size);
        $value = $size ? ($values[$size->id] ?? null) : null;
        if (! is_array($value) || ! is_numeric($value['w'] ?? null) || $value['w'] <= 0) {
            return null;
        }

        $num = function (string $code) use ($fields, $values): ?float {
            $a = $fields->firstWhere('code', $code);

            return $a && is_numeric($values[$a->id] ?? null) ? (float) $values[$a->id] : null;
        };
        $option = function (string $code) use ($fields, $values) {
            $a = $fields->firstWhere('code', $code);
            $id = $a ? ($values[$a->id] ?? null) : null;

            return $id ? $a->options->firstWhere('id', (int) $id) : null;
        };

        $round = $shape?->isRound() ?? false;
        $width = (float) $value['w'];                                // the entered width: the whole row
        $across = max(1, (int) ($num('labels_across') ?? 1));
        $gap = max(0.0, $num('gap') ?? 0.0);
        if ($across > 1 && $width - ($across - 1) * $gap <= 0) {
            $gap = 0.0;                                              // gaps wider than the row: ignore them
        }
        // The row is divided into the columns: each label = (width − gaps) ÷ columns.
        $w = round(($width - ($across - 1) * $gap) / $across, 2);
        $h = ($shape?->hasSingleSize() ?? false) ? $w : (is_numeric($value['h'] ?? null) && $value['h'] > 0 ? (float) $value['h'] : $w);
        $linerless = str_contains(mb_strtolower((string) $option('liner')?->t('value', 'en')), 'linerless');
        $linerWidth = $linerless ? $width : $width + 2 * self::LINER_MARGIN; // linerless: the web is the labels

        $caption = ($round ? 'Ø'.self::fmt($width) : self::fmt($width).'×'.self::fmt($h)).' mm · '
            .__(':count across', ['count' => $across]).' · '
            .($across > 1 ? __('each :size mm', ['size' => $round ? 'Ø'.self::fmt($w) : self::fmt($w).'×'.self::fmt($h)]).' · ' : '')
            .($gap > 0 ? __('gap :gap mm', ['gap' => self::fmt($gap)]) : __('No gap'))
            .' · '.($linerless ? __('Linerless') : __('liner ≈ :width mm', ['width' => self::fmt($linerWidth)]));

        // A linerless label is drawn without a liner (the layout component reads 'none').
        $liner = $linerless ? ['fill' => 'none', 'stroke' => 'none', 'clear' => false, 'none' => true] : self::linerColor($option('liner_color'));
        $codeAttr = $fields->firstWhere('code', 'label_color_code');
        $face = self::faceColor($option('label_color'), $codeAttr ? ($values[$codeAttr->id] ?? null) : null);

        $fanfold = SupplyForm::isFanfold($fields, $values);
        $roll = $fanfold ? self::fanfold($num('labels_per_roll'), $across, $linerWidth, $linerless ? null : $liner) : self::roll(
            self::coreMm($option('core')?->getRawOriginal('value')),
            $num('labels_per_roll'),
            $h, $across, $linerWidth,
            self::winding($option('winding')),
            $linerless ? null : $liner,
        );
        if ($roll && ! $fanfold) {
            // Plastic cores are black; cardboard ones keep the cardboard colour.
            $roll['plastic'] = str_contains(mb_strtolower((string) $option('core_material')?->t('value', 'en')), 'plastic');
        }

        return [
            'shape' => $shape, 'w' => $w, 'h' => $h, 'across' => $across, 'gap' => $gap,
            'linerWidth' => $linerWidth, 'caption' => $caption, 'liner' => $liner, 'face' => $face,
            'roll' => $roll,
            // Security seal (VOID) labels: the seal design, a third picture (2026-12-18).
            'seal' => SealDrawing::build($fields, $values, $w, $h, $round),
        ];
    }

    /**
     * Fan-fold labels: the second picture is a folded stack instead of a roll (x-admin.label-fanfold).
     *
     * @return array{fanfold: true, across: int, width: float, perRoll: ?int, caption: string, liner: ?array}
     */
    public static function fanfold(?float $perStack, int $across, float $width, ?array $liner = null): array
    {
        $count = $perStack !== null && $perStack > 0 ? (int) $perStack : null;

        return [
            'fanfold' => true, 'across' => $across, 'width' => $width, 'perRoll' => $count, 'liner' => $liner,
            'caption' => implode(' · ', array_filter([
                __('Fan-fold stack'),
                $count ? __(':count labels', ['count' => number_format($count, 0, '.', ' ')]) : null,
                __('width :w mm', ['w' => self::fmt($width)]),
            ])),
        ];
    }

    /** Core inner diameter from an option like "3″ (76 mm)" or "40 mm". */
    public static function coreMm(?string $value): ?float
    {
        if ($value === null) {
            return null;
        }
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*mm/i', $value, $m)) {
            return (float) str_replace(',', '.', $m[1]);
        }
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:″|"|in)/u', $value, $m)) {
            return round((float) str_replace(',', '.', $m[1]) * 25.4, 1);
        }

        return null;
    }

    /**
     * @return array{core: ?float, wall: float, outer: float, known: bool, width: float, perRoll: ?int, winding: ?string, caption: string}|null
     */
    public static function roll(?float $core, ?float $perRoll, float $labelHeight, int $across, float $width, ?string $winding, ?array $liner = null): ?array
    {
        if (! $core && ! $perRoll) {
            return null;
        }
        $coreD = $core ?: 76.0;
        $wall = $coreD >= 70 ? 4.0 : 2.5;
        $coreOuter = $coreD + 2 * $wall;

        $known = $perRoll !== null && $perRoll > 0;
        if ($known) {
            $length = ceil($perRoll / max($across, 1)) * ($labelHeight + self::FEED_GAP);
            $outer = sqrt($coreOuter ** 2 + 4 * $length * self::THICKNESS / M_PI);
        } else {
            $outer = $coreOuter * 2; // drawn only; not a real figure
        }

        $parts = [];
        if ($core) {
            $parts[] = __('core :d mm', ['d' => self::fmt($core)]);
        }
        if ($known) {
            $parts[] = __('roll Ø ≈ :d mm', ['d' => self::fmt(round($outer))]);
            $parts[] = __(':count labels', ['count' => number_format((int) $perRoll, 0, '.', ' ')]);
        }
        $parts[] = __('width :w mm', ['w' => self::fmt($width)]);
        if ($winding) {
            $parts[] = $winding === 'in' ? __('labels inside') : __('labels outside');
        }

        return [
            'core' => $core, 'wall' => $wall, 'outer' => $outer, 'known' => $known, 'width' => $width,
            'perRoll' => $known ? (int) $perRoll : null, 'winding' => $winding, 'caption' => implode(' · ', $parts),
            'liner' => $liner,
        ];
    }

    /**
     * Drawing colour of the liner from the liner colour option's English name.
     *
     * @return array{fill: string, stroke: string, clear: bool}|null
     */
    public static function linerColor($option): ?array
    {
        if (! $option) {
            return null;
        }
        $text = mb_strtolower($option->t('value', 'en'));
        $colors = [
            'transparent' => ['#eef3f6', '#9fb3c0', true], 'clear' => ['#eef3f6', '#9fb3c0', true],
            'yellow' => ['#f4dc6a', '#c9a92f', false], 'honey' => ['#e8b75a', '#b98a2f', false], 'amber' => ['#e8b75a', '#b98a2f', false],
            'blue' => ['#9cc5ea', '#5f8fbd', false], 'green' => ['#a9d4a4', '#6f9e69', false],
            'brown' => ['#c39a6b', '#8f6a42', false], 'kraft' => ['#c39a6b', '#8f6a42', false],
            'black' => ['#3a3d40', '#15181b', false], 'white' => ['#ffffff', '#cfcabb', false],
        ];
        foreach ($colors as $word => [$fill, $stroke, $clear]) {
            if (str_contains($text, $word)) {
                return ['fill' => $fill, 'stroke' => $stroke, 'clear' => $clear];
            }
        }

        return null;
    }

    /**
     * Fill of the labels themselves: transparent film, or the colour picked for a coloured label (a #hex in the
     * colour code; a Pantone number alone can't be drawn, so it gets a neutral tint). White = default.
     *
     * @return array{fill: string, clear: bool}|null
     */
    public static function faceColor($option, mixed $code): ?array
    {
        $name = $option ? mb_strtolower((string) $option->t('value', 'en')) : '';
        if (str_contains($name, 'transparent')) {
            return ['fill' => 'rgba(160, 190, 210, .18)', 'clear' => true];
        }
        if (str_starts_with($name, 'colo')) {
            return preg_match('/#[0-9a-f]{6}/i', (string) $code, $m)
                ? ['fill' => strtoupper($m[0]), 'clear' => false]
                : ['fill' => '#f1d9cc', 'clear' => false];
        }

        return null;
    }

    /** First #RRGGBB in a colour code, for a swatch. */
    public static function hex(?string $code): ?string
    {
        return preg_match('/#[0-9a-f]{6}/i', (string) $code, $m) ? strtoupper($m[0]) : null;
    }

    /** "out" (face out) or "in" (face in), read from the option's English name. */
    private static function winding($option): ?string
    {
        if (! $option) {
            return null;
        }
        $text = mb_strtolower($option->t('value', 'en').' '.$option->getRawOriginal('value'));

        return str_contains($text, 'inside') || str_contains($text, 'ichkari') ? 'in' : 'out';
    }

    private static function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    }
}
