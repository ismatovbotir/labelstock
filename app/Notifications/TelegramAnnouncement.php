<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** A message from the platform admin to linked staff (announcements, test messages). */
class TelegramAnnouncement extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public readonly string $text) {}

    /** @return list<class-string> */
    public function via(object $notifiable): array
    {
        return [TelegramChannel::class];
    }

    /** @return array{text: string, buttons: array<never>} */
    public function toTelegram(object $notifiable): array
    {
        return ['text' => '📢 <b>LabelStock</b>'."\n\n".e($this->text), 'buttons' => []];
    }
}
