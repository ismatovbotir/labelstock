<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\BatchFeedback;
use App\Notifications\Channels\TelegramChannel;
use App\Support\BoxLabels;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Tells a seller's staff about feedback left from a box label's QR code, in Telegram, in each user's language. */
class BatchFeedbackReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public readonly BatchFeedback $feedback) {}

    /** @return list<class-string> */
    public function via(object $notifiable): array
    {
        return [TelegramChannel::class];
    }

    /** @return array{text: string, buttons: list<list<array<string, string>>>} */
    public function toTelegram(object $notifiable): array
    {
        $f = $this->feedback->loadMissing('listing');
        $lines = [
            '💬 <b>'.e(__('Feedback from a box label')).'</b>',
            '',
            '<b>'.e($f->listing->t('name')).'</b>',
            e(__('Batch')).' № '.e(BoxLabels::batchNumber($f->listing)).($f->box ? ' · '.e(__('Box')).' '.$f->box : ''),
        ];
        if ($f->stars()) {
            $lines[] = $f->stars();
        }
        $lines[] = '';
        $lines[] = e(Str::limit($f->message, 1500));
        $lines[] = '';
        $lines[] = '📞 '.e($f->phone);

        $buttons = [];
        $url = route('admin.quotes');
        if (! Str::contains($url, ['localhost', '127.0.0.1', '.test'])) {   // Telegram rejects such URL buttons
            $buttons[] = [['text' => __('Open in admin panel'), 'url' => $url]];
        }

        return ['text' => implode("\n", $lines), 'buttons' => $buttons];
    }
}
