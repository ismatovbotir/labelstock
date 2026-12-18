<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\QuoteRequest;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Tells the buyer in the LabelStock bot that the seller moved their request (2026-12-18). */
class QuoteStatusForBuyer extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly QuoteRequest $quote) {}

    /** @return list<class-string> */
    public function via(object $notifiable): array
    {
        return [TelegramChannel::class];
    }

    /** @return array{text: string, buttons: list<list<array<string, mixed>>>} */
    public function toTelegram(object $notifiable): array
    {
        $q = $this->quote->loadMissing('listing.seller');
        $buttons = [];
        $url = route('tg.requests');
        if (str_starts_with($url, 'https://')) {
            $buttons[] = [['text' => '📋 '.__('My requests'), 'web_app' => ['url' => $url]]];
        }

        return ['text' => implode("\n", [
            $q->status->icon().' <b>'.e(__('Your request: :status', ['status' => $q->status->label()])).'</b>',
            '',
            '<b>'.e((string) $q->listing?->t('name')).'</b>',
            e($q->amountText()).' · '.e((string) $q->listing?->seller?->name),
        ]), 'buttons' => $buttons];
    }
}
