<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Seller;

use App\Livewire\Concerns\ListingFields;
use App\Models\Category;
use App\Models\Listing;
use App\Services\ListingNameBuilder;
use App\Services\ListingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Seller's full-page add/edit listing form. Fields come from the chosen category's
 * attributes; the name and slug are generated, never typed.
 */
#[Layout('components.layouts.admin')]
class ListingForm extends Component
{
    use ListingFields;

    public ?Listing $listing = null;

    public function mount(?Listing $listing = null): void
    {
        $this->authorize('sell');

        if ($listing?->exists) {
            $this->authorize('update', $listing);
            $this->listing = $listing;
            $this->fillListingFields($listing);
        } else {
            $this->category_id = Category::where('is_active', true)->ordered()->value('id');
            $this->applyCategoryDefaults();
        }
    }

    protected function editingExisting(): bool
    {
        return $this->listing?->exists ?? false;
    }

    public function updatedCategoryId(): void
    {
        $this->resetSteps();
        $this->values = [];
        $this->resetValidation();
        $this->applyCategoryDefaults(); // new form only: the category can't change while editing
    }

    public function save(ListingService $service, bool $submit = false): void
    {
        [$fields, $values] = $this->validatedListing();

        if ($this->listing) {
            $this->authorize('update', $this->listing);
        }

        $listing = $service->save(auth()->user()->seller, $fields, $values, $this->listing);

        if ($submit) {
            $service->submit($listing);
        }

        session()->flash('status', $submit
            ? __('Sent for review: :name', ['name' => $listing->t('name')])
            : __('Draft saved: :name', ['name' => $listing->t('name')]));

        $this->redirectRoute('admin.listings', navigate: true);
    }

    public function saveAndSubmit(ListingService $service): void
    {
        $this->save($service, submit: true);
    }

    public function render(ListingNameBuilder $names): View
    {
        $previewNames = $this->category ? $names->names($this->category, $this->values, $this->name_suffix) : [];
        $baseName = $previewNames[\App\Support\Locales::default()] ?? '';

        return view('livewire.admin.seller.listing-form', [
            'categories' => Category::where('is_active', true)->ordered()->get(),
            'previewNames' => $previewNames,
            'previewSlug' => $baseName !== '' ? $names->uniqueSlug($baseName, $this->listing?->id) : '',
            'slugTaken' => $baseName !== '' && $names->slugTaken($baseName, $this->listing?->id),
        ])->title($this->listing ? __('Edit listing') : __('Add listing'));
    }
}
