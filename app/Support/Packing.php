<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Listing;

/**
 * Packing of a batch and price conversion between its units. The ladder is piece → roll → box → carton for roll
 * goods, piece → box → carton otherwise; a conversion needs every step between two units, else null.
 */
final class Packing
{
    public const PIECES = ['labels', 'price_tags', 'tags', 'pcs']; // a set has no fixed piece count

    public function __construct(
        public readonly ?int $perRoll = null,
        public readonly ?int $rollsPerBox = null,
        public readonly ?int $perBox = null,
        public readonly ?int $boxesPerCarton = null,
    ) {}

    /** The listing's packing; labels per roll falls back to the "labels_per_roll" attribute. */
    public static function of(Listing $listing): self
    {
        $perRoll = $listing->pcs_per_roll;
        if (! $perRoll) {
            $perRoll = (int) $listing->values->first(fn ($v) => $v->attribute?->code === 'labels_per_roll')?->value_number ?: null;
        }

        return new self($perRoll, $listing->rolls_per_box, $listing->pcs_per_box, $listing->boxes_per_carton);
    }

    /** How many $small are in one $big (below 1 when $big is the smaller unit); null when packing is missing. */
    public function ratio(string $big, string $small, bool $rollGoods): ?float
    {
        $level = fn (string $u) => match (true) {
            in_array($u, self::PIECES, true) => 0,
            in_array($u, ['rolls', 'stacks'], true) => 1, // a fan-fold stack takes the roll's place
            in_array($u, ['boxes', 'cases'], true) => 2,
            $u === 'cartons' => 3,
            default => null,
        };
        [$a, $b] = [$level($big), $level($small)];
        if ($a === null || $b === null) {
            return null;
        }
        if ($a === $b) {
            return 1.0;
        }
        // Links between levels 0-1, 1-2, 2-3; goods without rolls go straight from piece to box.
        $links = $rollGoods ? [$this->perRoll, $this->rollsPerBox, $this->boxesPerCarton] : [1, $this->perBox, $this->boxesPerCarton];
        $product = 1.0;
        for ($i = min($a, $b); $i < max($a, $b); $i++) {
            if (! $links[$i]) {
                return null;
            }
            $product *= $links[$i];
        }

        return $a > $b ? $product : 1 / $product;
    }

    /**
     * Price of every unit: the seller's own price where given, else worked out from the price per batch unit.
     *
     * @param  array<string, float|int|string|null>  $own  prices the seller typed, by unit
     * @param  list<string>  $units
     * @return array{units: array<string, array{price: float, own: bool}>, batch: float}
     */
    public function prices(float $unitPrice, string $unit, int $quantity, array $units, array $own = []): array
    {
        $rollGoods = Units::wound($units) !== null;
        $out = [];
        foreach ($units as $u) {
            if ($u === $unit) {
                $out[$u] = ['price' => $unitPrice, 'own' => true];
            } elseif (is_numeric($own[$u] ?? null) && (float) $own[$u] > 0) {
                $out[$u] = ['price' => (float) $own[$u], 'own' => true];
            } elseif (($r = $this->ratio($u, $unit, $rollGoods)) !== null) {
                $out[$u] = ['price' => $unitPrice * $r, 'own' => false];
            }
        }

        return ['units' => $out, 'batch' => $unitPrice * $quantity];
    }

    /** Whole sums for so'm from 100 up; otherwise up to two decimals. */
    public static function money(float $amount, string $currency): string
    {
        $decimals = $currency === 'UZS' && $amount >= 100 ? 0 : 2;
        $s = number_format($amount, $decimals, '.', ' ');

        return $decimals ? rtrim(rtrim($s, '0'), '.') : $s;
    }
}
