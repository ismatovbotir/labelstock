<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Notifications\ListingLifetimeNotice;
use App\Services\AdminAlerts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Runs hourly: reminds sellers a few days before a label batch ends, and hides batches whose
 * month has run out (status "expired"; the seller can prolong them back to live).
 */
class ListingLifetime extends Command
{
    protected $signature = 'listings:lifetime';

    protected $description = 'Remind sellers about label batches that end soon and expire the ended ones';

    public function handle(AdminAlerts $alerts): int
    {
        $days = (int) config('labelstock.listing_lifetime.remind_days', 3);

        $ending = Listing::query()->with('seller.users')
            ->where('status', ListingStatus::Approved->value)
            ->whereNull('reminded_at')
            ->whereBetween('active_until', [now(), now()->addDays($days)])
            ->get();
        foreach ($ending as $listing) {
            $this->notifySeller($listing, 'ending');
            $listing->forceFill(['reminded_at' => now()])->save();
        }

        $ended = Listing::query()->with('seller.users')
            ->where('status', ListingStatus::Approved->value)
            ->where('active_until', '<=', now())
            ->get();
        foreach ($ended as $listing) {
            $listing->forceFill(['status' => ListingStatus::Expired])->save();
            $this->notifySeller($listing, 'ended');
        }

        if ($ended->isNotEmpty()) {
            $alerts->send('listings_expired', [
                'count' => $ended->count(),
                'list' => $ended->take(10)->map(fn ($l) => $l->name.' ('.$l->seller->name.')')->implode('; '),
            ]);
        }

        $this->info("Reminded: {$ending->count()}, expired: {$ended->count()}.");

        return self::SUCCESS;
    }

    private function notifySeller(Listing $listing, string $kind): void
    {
        $recipients = $listing->seller->users->whereNotNull('telegram_chat_id');
        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new ListingLifetimeNotice($listing, $kind));
        }
    }
}
