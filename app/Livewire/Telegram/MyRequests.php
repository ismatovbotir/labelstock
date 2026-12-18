<?php

declare(strict_types=1);

namespace App\Livewire\Telegram;

use App\Models\QuoteRequest;
use App\Support\TelegramIdentity;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** A buyer's requests sent from the LabelStock web app, with their status (2026-12-18). */
#[Layout('components.layouts.telegram')]
class MyRequests extends Component
{
    public function render(): View
    {
        $id = TelegramIdentity::id();
        abort_unless($id, 403);

        return view('livewire.telegram.my-requests', [
            'quotes' => QuoteRequest::where('buyer_telegram_id', $id)->with('listing.seller')->latest()->limit(50)->get(),
        ])->layoutData(['title' => __('My requests').' · LabelStock']);
    }
}
