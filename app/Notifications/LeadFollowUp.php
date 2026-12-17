<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\QuoteRequest;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** Asks the seller what happened with an open lead, with one button per next status. */
class LeadFollowUp extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public readonly QuoteRequest $quote) {}

    /** @return list<class-string> */
    public function via(object $notifiable): array
    {
        return [TelegramChannel::class];
    }

    /** @return array{text: string, buttons: list<list<array<string, string>>>} */
    public function toTelegram(object $notifiable): array
    {
        $q = $this->quote->loadMissing('listing');

        $lines = [
            '🔔 <b>'.e(__('What happened with this request?')).'</b>',
            '',
            '<b>'.e($q->listing?->t('name') ?? '—').'</b> × '.$q->quantity.' '.e(__($q->listing?->unit ?? '')),
            '👤 '.e($q->buyer_name).($q->buyer_company ? ' · '.e($q->buyer_company) : '').' · 📞 '.e($q->buyer_phone),
            e(__('Received :date · status: :status', ['date' => $q->created_at->format('d.m.Y'), 'status' => $q->status->label()])),
            e(__('From')).': '.e($q->sourceLabel()),
            '',
            e(__('Please update the status. We will ask again in :days days until it is agreed or cancelled.', ['days' => (int) config('labelstock.leads.follow_up_days', 5)])),
        ];

        return ['text' => implode("\n", $lines), 'buttons' => $q->statusButtons()];
    }
}
