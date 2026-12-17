<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Listing;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Tells the seller's staff that a label batch ends soon (or has ended), with a "Prolong" button. */
class ListingLifetimeNotice extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    /** @param 'ending'|'ended' $kind */
    public function __construct(public readonly Listing $listing, public readonly string $kind) {}

    /** @return list<class-string> */
    public function via(object $notifiable): array
    {
        return [TelegramChannel::class];
    }

    /** @return array{text: string, buttons: list<list<array<string, string>>>} */
    public function toTelegram(object $notifiable): array
    {
        $l = $this->listing;
        $months = (int) config('labelstock.listing_lifetime.months', 1);

        $text = $this->kind === 'ending'
            ? '⏳ '.__('Your batch ends on :date and will be hidden from buyers:', ['date' => '<b>'.e($l->active_until->format('d.m.Y')).'</b>'])
            : '⌛ '.e(__('Your batch has ended and is hidden from buyers:'));
        $text .= "\n\n<b>".e($l->t('name')).'</b>'
            ."\n".e(__('Quantity')).': '.$l->quantity.' '.e(__($l->unit))
            ."\n\n".e(trans_choice('Still in stock? Prolong it for :count month.|Still in stock? Prolong it for :count months.', $months));

        $buttons = [[['text' => '🔄 '.trans_choice('Prolong :count month|Prolong :count months', $months), 'callback_data' => "listing:prolong:{$l->id}"]]];
        $url = route('admin.categories.show', $l->category);
        if (! Str::contains($url, ['localhost', '127.0.0.1', '.test'])) {
            $buttons[] = [['text' => __('Open in admin panel'), 'url' => $url]];
        }

        return ['text' => $text, 'buttons' => $buttons];
    }
}
