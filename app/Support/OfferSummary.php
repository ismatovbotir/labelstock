<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Seller;
use Illuminate\Support\Str;

/** The seller's items and their status, as a Telegram message (HTML). */
final class OfferSummary
{
    public static function telegram(Seller $seller): string
    {
        $lines = ['📦 <b>'.e($seller->name).'</b>'];
        $lines[] = $seller->isVerified() ? '✅ '.e(__('Company verified')) : '⏳ '.e(__('Company is being checked'));
        $lines[] = '';
        $listings = $seller->listings()->latest()->limit(30)->get();
        foreach ($listings as $l) {
            $icon = match ($l->status->value) {
                'approved' => '🟢', 'pending' => '🟡', 'rejected' => '🔴', 'expired' => '⚪️', 'sold' => '🔵', default => '▫️',
            };
            $lines[] = $icon.' '.e(Str::limit($l->t('name'), 70)).' · '.$l->quantity.' '.e(__($l->unit)).' — <i>'.e($l->status->label()).'</i>';
            if ($l->status->value === 'rejected' && $l->rejection_reason) {
                $lines[] = '   ↳ '.e($l->rejection_reason);
            }
        }
        if ($listings->isEmpty()) {
            $lines[] = e(__('No items yet.'));
        }
        $quotes = \App\Models\QuoteRequest::where('seller_id', $seller->id)->count();
        $lines[] = '';
        $lines[] = '💬 '.e(trans_choice(':count buyer request|:count buyer requests', $quotes, ['count' => $quotes]));

        return implode("\n", $lines);
    }
}
