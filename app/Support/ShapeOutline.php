<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Outline of a custom die-cut, as drawn in the visual shape editor: a closed polygon
 * whose corners may be rounded, plus round holes. Units are mm in the drawing box.
 *
 *   ['points' => [['x' => 0, 'y' => 0, 'r' => 1.5], ...], 'holes' => [['x' => 8, 'y' => 12, 'd' => 4]]]
 *
 * public/js/shape-editor.js builds the same path in the browser; keep the two in step.
 */
final class ShapeOutline
{
    /** Build from compact rows: points [[x, y, r?], ...], holes [[x, y, d], ...]. */
    public static function make(array $points, array $holes = []): array
    {
        return [
            'points' => array_map(fn (array $p) => ['x' => (float) $p[0], 'y' => (float) $p[1], 'r' => (float) ($p[2] ?? 0)], $points),
            'holes' => array_map(fn (array $h) => ['x' => (float) $h[0], 'y' => (float) $h[1], 'd' => (float) $h[2]], $holes),
        ];
    }

    /** Keep only the expected keys as numbers. */
    public static function normalize(array $outline): array
    {
        return [
            'points' => array_values(array_map(fn ($p) => [
                'x' => round((float) ($p['x'] ?? 0), 2), 'y' => round((float) ($p['y'] ?? 0), 2), 'r' => round(max(0, (float) ($p['r'] ?? 0)), 2),
            ], $outline['points'] ?? [])),
            'holes' => array_values(array_map(fn ($h) => [
                'x' => round((float) ($h['x'] ?? 0), 2), 'y' => round((float) ($h['y'] ?? 0), 2), 'd' => round(max(0, (float) ($h['d'] ?? 0)), 2),
            ], $outline['holes'] ?? [])),
        ];
    }

    public static function toPath(array $outline): string
    {
        $pts = array_values($outline['points'] ?? []);
        $n = count($pts);
        if ($n < 3) {
            return '';
        }

        $corners = [];
        foreach ($pts as $i => $p) {
            $corners[] = self::corner($pts[($i - 1 + $n) % $n], $p, $pts[($i + 1) % $n]);
        }

        $d = 'M'.self::xy($corners[0]['to']);
        for ($i = 1; $i <= $n; $i++) {
            $c = $corners[$i % $n];
            $d .= ' L'.self::xy($c['from']);
            if ($c['r'] > 0) {
                $d .= ' A'.self::n($c['r']).' '.self::n($c['r']).' 0 0 '.$c['sweep'].' '.self::xy($c['to']);
            }
        }
        $d .= ' Z';

        foreach ($outline['holes'] ?? [] as $h) {
            $r = (float) $h['d'] / 2;
            if ($r <= 0) {
                continue;
            }
            $rr = self::n($r);
            $d .= ' M'.self::n($h['x'] - $r).' '.self::n($h['y'])
                ." A{$rr} {$rr} 0 1 0 ".self::n($h['x'] + $r).' '.self::n($h['y'])
                ." A{$rr} {$rr} 0 1 0 ".self::n($h['x'] - $r).' '.self::n($h['y']).' Z';
        }

        return $d;
    }

    /** Where the edges meet a rounded corner: the radius shrinks to fit half of each edge. */
    private static function corner(array $a, array $p, array $b): array
    {
        $flat = ['from' => $p, 'to' => $p, 'r' => 0, 'sweep' => 0];
        $r = (float) ($p['r'] ?? 0);
        $ax = $a['x'] - $p['x'];
        $ay = $a['y'] - $p['y'];
        $bx = $b['x'] - $p['x'];
        $by = $b['y'] - $p['y'];
        $la = hypot($ax, $ay);
        $lb = hypot($bx, $by);
        if ($r <= 0 || $la == 0.0 || $lb == 0.0) {
            return $flat;
        }
        $cos = max(-1.0, min(1.0, ($ax * $bx + $ay * $by) / ($la * $lb)));
        $angle = acos($cos);
        if ($angle < 0.01 || $angle > M_PI - 0.01) {
            return $flat;
        }
        $tan = tan($angle / 2);
        $t = min($r / $tan, min($la, $lb) / 2);
        $r = $t * $tan;
        $cross = ($p['x'] - $a['x']) * ($b['y'] - $p['y']) - ($p['y'] - $a['y']) * ($b['x'] - $p['x']);

        return [
            'from' => ['x' => $p['x'] + $ax / $la * $t, 'y' => $p['y'] + $ay / $la * $t],
            'to' => ['x' => $p['x'] + $bx / $lb * $t, 'y' => $p['y'] + $by / $lb * $t],
            'r' => $r,
            'sweep' => $cross > 0 ? 1 : 0,
        ];
    }

    private static function xy(array $p): string
    {
        return self::n($p['x']).' '.self::n($p['y']);
    }

    private static function n(float $v): string
    {
        $s = rtrim(rtrim(number_format(round($v, 2), 2, '.', ''), '0'), '.');

        return $s === '-0' ? '0' : $s;
    }
}
