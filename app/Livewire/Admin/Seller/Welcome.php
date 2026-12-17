<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Seller;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** First page after sign-up: the onboarding steps and how LabelStock works for sellers. */
#[Layout('components.layouts.admin')]
class Welcome extends Component
{
    public function mount(): void
    {
        $this->authorize('sell');
    }

    public function render(): View
    {
        $user = auth()->user();
        $seller = $user->seller;

        return view('livewire.admin.seller.welcome', [
            'seller' => $seller,
            'steps' => [
                ['done' => true, 'title' => __('Company registered'), 'text' => __('INN :inn, :company.', ['inn' => $seller->inn ?? '—', 'company' => $seller->name])],
                ['done' => $seller->hasCompleteProfile(), 'title' => __('Fill in the company profile'), 'text' => __('Mobile phone, address and a few words about your company. Buyers see this next to your listings.'), 'url' => route('admin.company'), 'cta' => __('Open the company profile')],
                ['done' => $seller->isVerified(), 'title' => __('Verification by LabelStock'), 'text' => __('The admin checks your INN and VAT status, usually within one working day. Until then your listings are not shown to buyers.')],
                ['done' => $user->hasTelegram(), 'title' => __('Connect Telegram'), 'text' => __('Quote requests, reminders and status questions come from the LabelStock bot.'), 'url' => $seller->hasCompleteProfile() ? route('admin.quotes') : null, 'cta' => __('Connect Telegram')],
                ['done' => $seller->listings()->exists(), 'title' => __('Add your first listing'), 'text' => __('Pick a category in the menu and fill in the form on the right.'), 'url' => $seller->hasCompleteProfile() ? route('admin.listings.create') : null, 'cta' => __('Add listing')],
            ],
            'price' => number_format((int) config('labelstock.subscription.price'), 0, '.', ' '),
            'followUpDays' => (int) config('labelstock.leads.follow_up_days', 5),
        ])->title(__('Getting started'));
    }
}
