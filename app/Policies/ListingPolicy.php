<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    public function view(User $user, Listing $listing): bool
    {
        return $user->isSuperAdmin() || $this->owns($user, $listing);
    }

    /** Sellers edit only their own listings, and only while draft or rejected. */
    public function update(User $user, Listing $listing): bool
    {
        return $this->owns($user, $listing) && $listing->status->isEditableBySeller();
    }

    /**
     * Quantity, price and stock status: the owner may change them at any status, even on a
     * live batch, without another review (they don't change what the product is).
     */
    public function prolong(User $user, Listing $listing): bool
    {
        return $this->owns($user, $listing) && $listing->canBeProlonged();
    }

    public function updateStock(User $user, Listing $listing): bool
    {
        return $this->owns($user, $listing);
    }

    public function submit(User $user, Listing $listing): bool
    {
        return $this->update($user, $listing);
    }

    public function moderate(User $user, Listing $listing): bool
    {
        return $user->isSuperAdmin();
    }

    private function owns(User $user, Listing $listing): bool
    {
        return $user->isSeller() && $user->seller_id === $listing->seller_id;
    }
}
