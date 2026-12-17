<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How a category's listings are sold. Labels are surplus stock (lots with manufacture and
 * expiry dates, in rolls/cases); every other category is a regular sale (pieces, no dates).
 */
enum SaleMode: string
{
    case Stock = 'stock';
    case Sale = 'sale';

    public function label(): string
    {
        return match ($this) {
            self::Stock => __('Surplus stock'),
            self::Sale => __('Regular sale'),
        };
    }

    /** @return list<string> */
    public function units(): array
    {
        return match ($this) {
            self::Stock => ['rolls', 'cases', 'pcs'],
            self::Sale => ['pcs', 'boxes'], // quantity in pieces; a box price when a box holds more than 1 (2026-12-15)
        };
    }
}
