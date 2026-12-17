<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Seller;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email with the private link to a quick offer (sent once; the link is the key, so keep the email). */
class QuickOfferLink extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Seller $seller, public readonly string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $bot = config('services.telegram.bot_username');

        return (new MailMessage)
            ->subject(__('Your offer on LabelStock'))
            ->greeting(__('Thank you, :name!', ['name' => $notifiable->name]))
            ->line(__('We received your labels for :company. We check the company and each item, usually within one working day.', ['company' => $this->seller->name]))
            ->action(__('Open my offer'), route('offer.show', $this->token))
            ->line(__('The link opens your offer without a password: status of each item and buyers’ requests. Keep this email and don’t share the link.'))
            ->when($bot, fn ($m) => $m->line(__('Get updates in Telegram: open @:bot and share your phone number.', ['bot' => $bot])));
    }
}
