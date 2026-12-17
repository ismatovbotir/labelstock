<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\QuoteRequest;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Tells a seller's staff about a new quote request, in Telegram, in each user's own language. */
class NewQuoteRequest extends Notification implements ShouldQueue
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
        $unit = __($q->listing->unit);

        $lines = [
            '📩 <b>'.e(__('New quote request')).'</b>',
            '',
            '<b>'.e($q->listing->t('name')).'</b>',
            e(__('Quantity')).': <b>'.$q->quantity.' '.e($unit).'</b>',
            '',
            '👤 '.e($q->buyer_name).($q->buyer_company ? ' · '.e($q->buyer_company) : ''),
            '📞 '.e($q->buyer_phone),
            '',
            e(__('From')).': '.e($q->sourceLabel()),
        ];

        if ($q->buyer_email) {
            $lines[] = '✉️ '.e($q->buyer_email);
        }
        if ($q->buyer_telegram_username) {
            $lines[] = '💬 Telegram: @'.e($q->buyer_telegram_username);
        } elseif ($q->buyer_telegram_id) {
            $lines[] = '💬 <a href="tg://user?id='.(int) $q->buyer_telegram_id.'">Telegram</a>';
        }
        if ($q->message) {
            $lines[] = '';
            $lines[] = '💬 '.e(Str::limit($q->message, 1500));
        }

        $buttons = $q->statusButtons();

        // Telegram rejects URL buttons that point at localhost.
        $url = route('admin.quotes');
        if (! Str::contains($url, ['localhost', '127.0.0.1', '.test'])) {
            $buttons[] = [['text' => __('Open in admin panel'), 'url' => $url]];
        }

        return ['text' => implode("\n", $lines), 'buttons' => $buttons];
    }
}
