<?php

declare(strict_types=1);

namespace App\Enums;

enum ListingStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Sold = 'sold';
    case Expired = 'expired';

    public function label(): string
    {
        return __(ucfirst($this->value));
    }

    /** Sellers may edit a listing only before it goes live. */
    public function isEditableBySeller(): bool
    {
        return in_array($this, [self::Draft, self::Rejected], true);
    }
}
