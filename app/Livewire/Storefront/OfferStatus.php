<?php

declare(strict_types=1);

namespace App\Livewire\Storefront;

use App\Livewire\Storefront\Concerns\EditsOfferLines;
use App\Models\Seller;
use App\Services\QuickOffer;
use App\Services\Telegram\TelegramLinker;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** The private page of a quick offer (/offer/{token}): status of each item, buyers' requests, add more. */
#[Layout('components.layouts.storefront')]
class OfferStatus extends Component
{
    use EditsOfferLines;

    #[Locked]
    public string $token = '';

    #[Locked]
    public int $sellerId = 0;

    public bool $adding = false;

    public ?string $notice = null;

    public function mount(string $token): void
    {
        $seller = QuickOffer::find($token);
        abort_unless($seller && $seller->status !== 'blocked', 404);
        $this->token = $token;
        $this->sellerId = $seller->id;
        $this->startDraft();
        $this->notice = session('offer_created') ? __('Done! Your labels are sent for review. We also emailed you this link.') : null;
    }

    private function seller(): Seller
    {
        $seller = QuickOffer::find($this->token);
        abort_unless($seller && $seller->id === $this->sellerId && $seller->status !== 'blocked', 404);

        return $seller;
    }

    public function save(QuickOffer $offers): void
    {
        $key = 'offer-lines:'.$this->sellerId;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('lines', __('Too many attempts. Try again in :minutes minutes.', ['minutes' => ceil(RateLimiter::availableIn($key) / 60)]));

            return;
        }
        $this->takeDraft();
        $this->validate($this->lineRules(), ['lines.required' => __('Add at least one item: fill in the form and press “Add”.')], $this->lineAttributes());
        RateLimiter::hit($key, 3600);

        $offers->addLines($this->seller(), $this->lines);
        $this->lines = [];
        $this->startDraft();
        $this->adding = false;
        $this->notice = __('Added. The new items are sent for review.');
    }

    public function render(TelegramLinker $linker): View
    {
        $seller = $this->seller();
        $user = $seller->users()->orderBy('id')->first();
        $listings = $seller->listings()->with('category')->latest()->get();
        $quotes = \App\Models\QuoteRequest::where('seller_id', $seller->id)->with('listing')->latest()->limit(50)->get();

        return view('livewire.storefront.offer-status', $this->lineOptions() + [
            'seller' => $seller,
            'listings' => $listings,
            'quotes' => $quotes,
            'telegramLinked' => $user?->telegram_chat_id !== null,
            'telegramLink' => $user && ! $user->telegram_chat_id ? $linker->linkUrl($user) : null,
        ])->layoutData(['seo' => [
            'title' => __('My offer').' · LabelStock', 'description' => '', 'canonical' => url('/'), 'robots' => 'noindex,nofollow',
            'type' => 'website', 'image' => null, 'locale' => 'uz_UZ', 'localeAlternates' => [], 'jsonLd' => [],
        ]]);
    }
}
