<?php

declare(strict_types=1);

namespace App\Enums;

/** A buyer's quote request is a lead: new → in progress → agreed (deal) or cancelled. */
enum QuoteStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Agreed = 'agreed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::New => __('New'),
            self::InProgress => __('In progress'),
            self::Agreed => __('Agreed'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::New => '🆕',
            self::InProgress => '🔄',
            self::Agreed => '🤝',
            self::Cancelled => '✖️',
        };
    }

    /** Open leads are followed up until the seller sets a final status. */
    public function isOpen(): bool
    {
        return in_array($this, [self::New, self::InProgress], true);
    }

    /** @return list<self> statuses the seller can move an open lead to */
    public function next(): array
    {
        return match ($this) {
            self::New => [self::InProgress, self::Agreed, self::Cancelled],
            self::InProgress => [self::Agreed, self::Cancelled],
            default => [self::InProgress],
        };
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return [self::New->value, self::InProgress->value];
    }
}
