<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Seller;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells the seller's staff who linked Telegram that the company was verified (2026-12-19): by the super admin (panel or the
 * bot's Confirm button) or by the business register. In each person's language; buttons only on https.
 */
class SellerVerified extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly Seller $seller) {}

    public function via(object $notifiable): array
    {
        return [TelegramChannel::class];
    }

    /** @return array{text: string, buttons: list<list<array<string, mixed>>>} */
    public function toTelegram(object $notifiable): array
    {
        $s = $this->seller;
        $vat = $s->vat_payer === null ? null : ($s->vat_payer ? __('VAT payer') : __('Not a VAT payer'));
        $text = '✅ '.e(__('Your company is verified:')).' <b>'.e($s->name).'</b>'
            .($vat ? "\n".e(__('VAT status')).': '.e($vat) : '')
            ."\n\n".e(__('Buyers now see your approved batches with the “Verified company” badge. You can also upload your logo and connect your own Telegram shop on the Company page.'));

        $buttons = [];
        if (str_starts_with($url = route('admin.company'), 'https://')) {
            $buttons[] = [['text' => __('Company page'), 'url' => $url]];
        }
        if (str_starts_with($app = route('tg.seller'), 'https://')) {
            $buttons[] = [['text' => '🏷 '.__('My Stock'), 'web_app' => ['url' => $app]]];
        }

        return ['text' => $text, 'buttons' => $buttons];
    }
}
