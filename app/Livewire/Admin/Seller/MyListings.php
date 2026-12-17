<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Seller;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Services\ListingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class MyListings extends Component
{
    use WithPagination;

    #[Url]
    public string $status = '';

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('sell');
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function submit(Listing $listing, ListingService $service): void
    {
        $this->authorize('submit', $listing);
        $service->submit($listing);
        $this->notice = __('Sent for review: :name', ['name' => $listing->t('name')]);
    }

    public function render(): View
    {
        $status = ListingStatus::tryFrom($this->status);

        return view('livewire.admin.seller.my-listings', [
            'listings' => Listing::where('seller_id', auth()->user()->seller_id)
                ->when($status, fn ($q) => $q->status($status))
                ->with('category')
                ->latest('updated_at')
                ->paginate(20),
            'statuses' => ListingStatus::cases(),
        ])->title(__('My listings'));
    }
}
