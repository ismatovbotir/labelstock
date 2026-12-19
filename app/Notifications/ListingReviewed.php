<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Listing;
use App\Notifications\Channels\TelegramChannel;
use App\Support\Locales;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** Tells the seller's linked staff in Telegram that an item was approved or rejected; approved roll goods get a "Box labels PDF" button. */
class ListingReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly Listing $listing) {}

    public function via(object $notifiable): array
    {
        return [TelegramChannel::class];
    }

    /** @return array{text: string, buttons: list<list<array<string, string>>>} */
    public function toTelegram(object $notifiable): array
    {
        $l = $this->listing;
        $approved = $l->status->value === 'approved';
        $text = ($approved ? '🟢 '.e(__('Your item is approved:')) : '🔴 '.e(__('Your item was not approved:')))
            ."\n\n<b>".e($l->t('name')).'</b>';
        if (! $approved && $l->rejection_reason) {
            $text .= "\n".e(__('Reason')).': '.e($l->rejection_reason);
        }
        if ($approved && ! $l->seller->isVerified()) {
            $text .= "\n\n".e(__('It goes live once your company is verified.'));
        }

        $buttons = [];
        $url = Locales::route('listings.show', ['slug' => $l->slug]);
        if ($approved && $l->seller->isVerified() && str_starts_with($url, 'https://')) {
            $buttons[] = [['text' => __('Open'), 'url' => $url]];
        }
        // Roll goods: the box labels PDF, made on the server and sent here (MakeBoxLabelsPdf → SendBoxLabelsPdf).
        if ($approved && \App\Support\BoxLabels::applies($l)) {
            $buttons[] = [['text' => '🏷 '.__('Box labels PDF'), 'callback_data' => 'boxpdf:'.$l->id]];
        }

        return ['text' => $text, 'buttons' => $buttons];
    }
}
