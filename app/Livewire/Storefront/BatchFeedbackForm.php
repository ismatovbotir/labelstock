<?php

declare(strict_types=1);

namespace App\Livewire\Storefront;

use App\Models\BatchFeedback;
use App\Models\Listing;
use App\Notifications\BatchFeedbackReceived;
use App\Services\AdminAlerts;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Feedback on a batch from whoever scanned the QR code on a box label (2026-12-18): stars (optional), text and a mobile
 * number. Works for any batch status (the box is already with the buyer). Goes to the seller in Telegram and the cabinet.
 */
class BatchFeedbackForm extends Component
{
    public const MAX_PER_HOUR = 5;

    #[Locked]
    public int $listingId;

    #[Locked]
    public ?int $box = null;

    public ?int $rating = null;

    public string $message = '';

    public string $phone = '';

    /** Honeypot: people never see it. */
    public string $website = '';

    public bool $sent = false;

    public function mount(Listing $listing, ?int $box = null): void
    {
        $this->listingId = $listing->id;
        $this->box = $box && $box > 0 ? $box : null;
    }

    public function rate(int $stars): void
    {
        $this->rating = $stars >= 1 && $stars <= 5 ? ($this->rating === $stars ? null : $stars) : null;
    }

    public function submit(AdminAlerts $alerts): void
    {
        $listing = Listing::with('seller')->findOrFail($this->listingId);
        $data = $this->validate([
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'message' => ['required', 'string', 'min:3', 'max:2000'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{7,30}$/'],
        ], [], ['message' => __('Your feedback'), 'phone' => __('Mobile phone')]);

        if ($this->website !== '') {
            $this->sent = true; // pretend success to the bot

            return;
        }
        $key = 'batch-feedback:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            $this->addError('message', __('Too many requests. Try again in :minutes min.', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]));

            return;
        }
        RateLimiter::hit($key, 3600);

        $feedback = new BatchFeedback($data + ['box' => $this->box, 'locale' => app()->getLocale()]);
        $feedback->forceFill(['listing_id' => $listing->id, 'seller_id' => $listing->seller_id])->save();

        Notification::send($listing->seller->users()->whereNotNull('telegram_chat_id')->get(), new BatchFeedbackReceived($feedback));
        $alerts->send('batch_feedback', [
            'seller' => $listing->seller->name, 'listing' => $listing->name, 'box' => $this->box ?? '—',
            'stars' => $feedback->stars() ?? '', 'message' => Str::limit($feedback->message, 300), 'phone' => $feedback->phone,
        ]);

        $this->reset('rating', 'message', 'phone');
        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.storefront.batch-feedback-form');
    }
}
