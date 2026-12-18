<?php

declare(strict_types=1);

namespace App\Livewire\Storefront;

use App\Enums\QuoteSource;
use App\Models\Listing;
use App\Models\Seller;
use App\Support\TelegramWebAppData;
use App\Services\QuoteRequestService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** "Request quote" box on the public listing page. */
class QuoteRequestForm extends Component
{
    /** Per visitor IP. */
    public const MAX_PER_HOUR = 5;

    #[Locked]
    public int $listingId;

    /** Set in a seller's own web app (/tg/shop/{ulid}): the request is from that seller's bot. */
    #[Locked]
    public ?string $shop = null;

    /** Telegram.WebApp.initData, sent by the page when it runs inside Telegram. Checked on submit. */
    public string $tgInitData = '';

    public ?int $quantity = null;

    public string $buyer_name = '';

    public string $buyer_company = '';

    public string $buyer_phone = '';

    public string $buyer_email = '';

    public string $message = '';

    /** Honeypot: hidden from people, bots fill it in. */
    public string $website = '';

    public bool $sent = false;

    public function mount(Listing $listing, ?string $shop = null): void
    {
        $this->shop = $shop;
        $this->listingId = $listing->id;
        $this->quantity = 1;
        // A buyer registered in the LabelStock bot: name, phone and company are already known, so one tap sends.
        if ($buyer = \App\Support\TelegramIdentity::buyer()) {
            $this->buyer_name = $buyer->name;
            $this->buyer_phone = $buyer->phone;
            $this->buyer_company = (string) $buyer->company;
        } elseif ($name = \App\Support\TelegramIdentity::name()) {
            $this->buyer_name = $name;
        }
    }

    public function submit(QuoteRequestService $quotes): void
    {
        // The listing may have been hidden since the page loaded.
        $listing = Listing::visibleOnStorefront()->where('in_stock', true)->findOrFail($this->listingId);

        // The buyer asks only in what the seller offers: rolls, boxes or the whole batch.
        $unit = \App\Support\SellTerms::requestUnit($listing);
        $max = \App\Support\SellTerms::requestMax($listing);
        if ($unit === 'batch') {
            $this->quantity = 1;
        }
        $data = $this->validate([
            'quantity' => ['required', 'integer', 'min:1', ...($max ? ['max:'.$max] : [])],
            'buyer_name' => ['required', 'string', 'max:100'],
            'buyer_company' => ['nullable', 'string', 'max:120'],
            'buyer_phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{7,30}$/'],
            'buyer_email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($this->website !== '') {
            $this->sent = true; // pretend success to the bot

            return;
        }

        $key = 'quote-request:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            $this->addError('quantity', __('Too many requests. Try again in :minutes min.', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]));

            return;
        }
        RateLimiter::hit($key, 3600);

        [$source, $ref, $tgUser] = $this->source($listing);
        $data = array_map(fn ($v) => $v === '' ? null : $v, $data);
        $data['unit'] = $unit;
        if ($tgUser) {
            $data['buyer_telegram_id'] = (int) $tgUser['id'];
            $data['buyer_telegram_username'] = $tgUser['username'] ?? null;
        } elseif (! $this->shop && $tgId = \App\Support\TelegramIdentity::id()) {
            // Signed once when the LabelStock app opened (TelegramIdentity): keeps the request in the buyer's list.
            $data['buyer_telegram_id'] = $tgId;
            $data['buyer_telegram_username'] = \App\Support\TelegramIdentity::username();
        }

        $quotes->create($listing, $data, app()->getLocale(), $source, $ref);
        $this->sent = true;
    }

    /**
     * Where the request came from. Only data signed by the bot's token counts as Telegram:
     * the seller's own bot in their web app, the LabelStock bot otherwise.
     *
     * @return array{0: QuoteSource, 1: ?string, 2: ?array}
     */
    private function source(Listing $listing): array
    {
        if ($this->tgInitData === '') {
            return [QuoteSource::Website, null, null];
        }

        if ($this->shop !== null) {
            $seller = Seller::findForShop($this->shop);
            if ($seller?->id === $listing->seller_id && $seller->hasOwnBot()
                && $user = TelegramWebAppData::verify($this->tgInitData, $seller->bot->token)) {
                \App\Services\Telegram\TelegramAudience::appOpened($seller->bot, $user);

                return [QuoteSource::SellerBot, $seller->bot->username, $user];
            }
        }

        if ($user = TelegramWebAppData::verify($this->tgInitData, config('services.telegram.bot_token'))) {
            return [QuoteSource::LabelStockBot, null, $user];
        }

        return [QuoteSource::Website, null, null];
    }

    public function render(): View
    {
        $listing = Listing::with('values.attribute')->find($this->listingId);

        return view('livewire.storefront.quote-request-form', [
            'listing' => $listing,
            'unit' => \App\Support\SellTerms::requestUnit($listing),
            'max' => \App\Support\SellTerms::requestMax($listing),
        ]);
    }
}
