<?php

declare(strict_types=1);

namespace App\Livewire\Telegram;

use App\Enums\ListingStatus;
use App\Enums\QuoteStatus;
use App\Livewire\Storefront\Concerns\EditsOfferLines;
use App\Models\BatchFeedback;
use App\Models\Listing;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Services\ListingService;
use App\Services\QuickOffer;
use App\Support\TelegramIdentity;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The seller's side of the LabelStock web app (2026-12-18): opened by a Telegram account linked to a seller login.
 * Batches (time left, extend, stock on/off), requests (status, call the buyer), feedback from box labels, and adding
 * items with the short quick-sell form (free categories; sent for review). The full form stays in the cabinet.
 */
#[Layout('components.layouts.telegram')]
class SellerApp extends Component
{
    use EditsOfferLines;

    #[Url]
    public string $tab = 'batches';

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless($this->user(), 403);
        $this->tab = in_array($this->tab, ['batches', 'requests', 'add'], true) ? $this->tab : 'batches';
        $this->startDraft();
    }

    /** The seller login behind this Telegram account; checked on every call. */
    private function user(): ?User
    {
        $user = TelegramIdentity::seller();
        if ($user) {
            auth()->setUser($user); // policies and "who did it" in alerts; not a web login
        }

        return $user;
    }

    private function own(int $id): Listing
    {
        $user = $this->user();
        abort_unless($user, 403);

        return Listing::where('seller_id', $user->seller_id)->findOrFail($id);
    }

    public function prolong(int $id, ListingService $listings): void
    {
        $listing = $this->own($id);
        Gate::authorize('prolong', $listing);
        $listings->prolong($listing);
        $this->notice = '✅ '.__('Prolonged until :date', ['date' => $listing->active_until->format('d.m.Y')]);
    }

    public function toggleStock(int $id): void
    {
        $listing = $this->own($id);
        Gate::authorize('updateStock', $listing);
        $listing->forceFill(['in_stock' => ! $listing->in_stock])->save();
    }

    public function setStatus(int $quoteId, string $status): void
    {
        $user = $this->user();
        abort_unless($user, 403);
        $quote = QuoteRequest::where('seller_id', $user->seller_id)->findOrFail($quoteId);
        $quote->moveTo(QuoteStatus::from($status));
    }

    public function save(QuickOffer $offers): void
    {
        $user = $this->user();
        abort_unless($user, 403);
        $key = 'tg-seller-lines:'.$user->seller_id;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('lines', __('Too many attempts. Try again in :minutes minutes.', ['minutes' => ceil(RateLimiter::availableIn($key) / 60)]));

            return;
        }
        $this->takeDraft();
        $this->validate($this->lineRules(), ['lines.required' => __('Add at least one item: fill in the form and press “Add”.')], $this->lineAttributes());
        RateLimiter::hit($key, 3600);

        $offers->addLines($user->seller, $this->lines);
        $this->lines = [];
        $this->startDraft();
        $this->tab = 'batches';
        $this->notice = __('Added. The new items are sent for review.');
    }

    public function render(): View
    {
        $user = $this->user();
        abort_unless($user, 403);
        $seller = $user->seller;

        $batches = $seller->listings()->with('category')
            ->orderByRaw('case status when ? then 0 when ? then 1 when ? then 2 else 3 end', [ListingStatus::Approved->value, ListingStatus::Pending->value, ListingStatus::Expired->value])
            ->latest('id')->limit(100)->get();
        $quotes = QuoteRequest::where('seller_id', $seller->id)->with('listing')->latest()->limit(50)->get();

        return view('livewire.telegram.seller-app', $this->lineOptions() + [
            'seller' => $seller,
            'batches' => $batches,
            'quotes' => $quotes,
            'openQuotes' => $quotes->filter(fn ($q) => $q->status->isOpen())->count(),
            'feedback' => BatchFeedback::where('seller_id', $seller->id)->with('listing')->latest()->limit(20)->get(),
            'statuses' => QuoteStatus::cases(),
        ])->layoutData(['title' => __('My Stock').' · LabelStock', 'back' => null]);
    }
}
