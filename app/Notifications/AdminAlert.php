<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * One marketplace event for the super admins, in Telegram, in each admin's own language.
 * Built by App\Services\AdminAlerts; the text is translated when it is sent.
 */
class AdminAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    /** Event => [icon, translatable text with :placeholders]. */
    public const EVENTS = [
        'listing_submitted' => ['📝', 'New listing for review: :listing (:seller)'],
        'listing_approved' => ['✅', 'Listing approved by :actor: :listing (:seller)'],
        'listing_rejected' => ['↩️', 'Listing rejected by :actor: :listing (:seller). Reason: :reason'],
        'listing_prolonged' => ['🔄', 'Batch prolonged: :listing (:seller), live until :date'],
        'listings_expired' => ['⌛', ':count batches ended and were hidden: :list'],
        'quote_status' => ['📇', 'Lead :buyer → :seller (:listing): :status, by :actor'],
        'quote_request' => ['📩', 'Quote request: :buyer → :seller, :listing × :quantity. From: :source'],
        'batch_feedback' => ['💬', 'Box label feedback for :seller, :listing (box :box) :stars: :message · :phone'],
        'seller_pending' => ['🏢', 'New seller waiting for verification: :seller'],
        'seller_verified' => ['🛡', ':seller verified by :actor (INN :inn, :vat)'],
        'seller_bot_connected' => ['🤖', ':seller connected their own bot :bot (web app with only their products)'],
        'seller_blocked' => ['⛔', ':seller blocked by :actor'],
        'payment_recorded' => ['💰', 'Payment recorded by :actor: :seller, paid until :date'],
        'logo_uploaded' => ['🖼', ':seller uploaded a new logo'],
    ];

    /**
     * @param  array<string, string|int|float>  $params  values for the placeholders (plain text)
     * @param  array<string, string|array{0: string, 1: array<string, string>}>  $translate  placeholders whose value is an
     *         interface string, translated per admin: 'vat' => 'VAT payer', or [key, params] for one with placeholders
     */
    public function __construct(
        public readonly string $event,
        public readonly array $params = [],
        public readonly ?string $url = null,
        public readonly array $translate = [],
        public readonly ?int $sellerId = null, // seller_pending: the company's card and the "Confirm" buttons
    ) {}

    /** @return list<class-string> */
    public function via(object $notifiable): array
    {
        return [TelegramChannel::class];
    }

    /** @return array{text: string, buttons: list<list<array<string, string>>>} */
    public function toTelegram(object $notifiable): array
    {
        [$icon, $template] = self::EVENTS[$this->event];
        $params = array_map(fn ($v) => '<b>'.e((string) $v).'</b>', $this->params);
        foreach ($this->translate as $key => $text) {
            $params[$key] = is_array($text) ? e($text[2] ?? '').e(__($text[0], $text[1])) : e(__($text));
        }

        $buttons = [];
        // Telegram rejects URL buttons that point at localhost.
        if ($this->url && ! Str::contains($this->url, ['localhost', '127.0.0.1', '.test'])) {
            $buttons[] = [['text' => __('Open in admin panel'), 'url' => $this->url]];
        }

        $text = $icon.' '.__(e($template), $params);
        if ($this->event === 'seller_pending' && $this->sellerId && $seller = \App\Models\Seller::find($this->sellerId)) {
            $text .= "\n\n".\App\Support\SellerCard::telegram($seller);
            $buttons = [...\App\Support\SellerCard::buttons($seller), ...$buttons];
        }

        return ['text' => $text, 'buttons' => $buttons];
    }
}
