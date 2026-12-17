<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Services\ListingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class Moderation extends Component
{
    use WithPagination;

    #[Url]
    public string $status = 'pending';

    public ?int $rejectingId = null;

    public string $reason = '';

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('manage-catalog');
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function approve(Listing $listing, ListingService $service): void
    {
        $this->authorize('moderate', $listing);
        $service->approve($listing);
        $this->notice = __('Approved: :name', ['name' => $listing->t('name')]);
    }

    public function startReject(int $id): void
    {
        $this->rejectingId = $id;
        $this->reason = '';
    }

    public function reject(ListingService $service): void
    {
        $this->validate(['reason' => ['required', 'string', 'max:255']]);
        $listing = Listing::findOrFail($this->rejectingId);
        $this->authorize('moderate', $listing);
        $service->reject($listing, $this->reason);
        $this->reset(['rejectingId', 'reason']);
        $this->notice = __('Sent back to seller: :name', ['name' => $listing->t('name')]);
    }

    public function render(): View
    {
        $status = ListingStatus::tryFrom($this->status) ?? ListingStatus::Pending;

        return view('livewire.admin.super.moderation', [
            'listings' => Listing::status($status)
                ->with(['seller', 'category', 'item', 'values.attribute', 'values.option', 'values.shape'])
                ->oldest($status === ListingStatus::Pending ? 'submitted_at' : 'updated_at')
                ->paginate(15),
            'statuses' => ListingStatus::cases(),
        ])->title(__('Moderation'));
    }
}
