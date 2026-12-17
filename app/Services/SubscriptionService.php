<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Seller;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Seller subscriptions for paid categories: 3 free months from the first approved batch there, then 500 000 UZS a month.
 * Payments are recorded by the super admin (bank transfer / invoice) for now.
 */
final class SubscriptionService
{
    /** Record one paid period and extend the seller from whichever is later: now or the current end. */
    public function recordPayment(Seller $seller, User $admin, ?string $note = null): SubscriptionPayment
    {
        return DB::transaction(function () use ($seller, $admin, $note): SubscriptionPayment {
            $seller = Seller::lockForUpdate()->findOrFail($seller->id);

            $start = $seller->paid_until?->isFuture() ? $seller->paid_until->copy() : now();
            $end = $start->copy()->addMonths((int) config('labelstock.subscription.period_months'));

            $payment = $seller->payments()->create([
                'recorded_by' => $admin->id,
                'amount' => (int) config('labelstock.subscription.price'),
                'currency' => config('labelstock.subscription.currency'),
                'period_start' => $start,
                'period_end' => $end,
                'note' => $note,
            ]);

            $seller->forceFill(['paid_until' => $end])->save();

            DB::afterCommit(fn () => app(AdminAlerts::class)->send('payment_recorded', [
                'seller' => $seller->name, 'date' => $end->format('d.m.Y'), 'actor' => $admin->name,
            ], route('admin.sellers')));

            return $payment;
        });
    }
}
