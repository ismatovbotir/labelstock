<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Seller;

use App\Enums\QuoteStatus;
use App\Models\QuoteRequest;
use App\Services\Telegram\TelegramLinker;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Seller: buyers' quote requests, plus linking this login to Telegram. */
#[Layout('components.layouts.admin')]
class QuoteRequests extends Component
{
    use WithPagination;

    #[Url]
    public string $status = '';

    public ?string $telegramLink = null;

    public function mount(): void
    {
        $this->authorize('sell');
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function setStatus(int $id, string $status): void
    {
        $quote = $this->find($id);
        $quote->moveTo(QuoteStatus::from($status));
    }

    public function connectTelegram(TelegramLinker $linker): void
    {
        $this->telegramLink = $linker->linkUrl(auth()->user());
    }

    public function disconnectTelegram(TelegramLinker $linker): void
    {
        $linker->unlink(auth()->user());
        $this->telegramLink = null;
    }

    private function find(int $id): QuoteRequest
    {
        // Sellers only ever reach their own company's requests.
        return QuoteRequest::where('seller_id', auth()->user()->seller_id)->findOrFail($id);
    }

    public function render(): View
    {
        $status = QuoteStatus::tryFrom($this->status);

        return view('livewire.admin.seller.quote-requests', [
            'quotes' => QuoteRequest::where('seller_id', auth()->user()->seller_id)
                ->when($status, fn ($q) => $q->status($status))
                ->with('listing')
                ->latest()
                ->paginate(20),
            'statuses' => QuoteStatus::cases(),
            // Feedback left from the QR codes on box labels (newest 30).
            'feedback' => \App\Models\BatchFeedback::where('seller_id', auth()->user()->seller_id)->with('listing')->latest()->limit(30)->get(),
            'user' => auth()->user()->fresh(),
            'botConfigured' => filled(config('services.telegram.bot_token')) && filled(config('services.telegram.bot_username')),
            'linkMinutes' => TelegramLinker::TOKEN_MINUTES,
        ])->title(__('Quote requests'));
    }
}
