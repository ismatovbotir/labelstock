<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\AttributeType;
use App\Enums\ListingStatus;
use App\Livewire\Concerns\ListingFields;
use App\Models\Category;
use App\Models\GalleryImage;
use App\Models\Listing;
use App\Models\Seller;
use App\Services\ListingNameBuilder;
use App\Services\ListingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * One category's items. Super admin: every seller's items, adds or edits any item
 * for a chosen seller. Seller: only their own items. Add/edit form on the right.
 */
#[Layout('components.layouts.admin')]
class CategoryItems extends Component
{
    use ListingFields, WithPagination;

    public Category $category_model;

    #[Url]
    public string $status = '';

    #[Url]
    public string $search = '';

    #[Url(as: 'seller')]
    public string $sellerFilter = '';

    /** Item loaded in the right-hand form (null = new item). Sellers only. */
    public ?int $editingId = null;

    public ?string $notice = null;

    /** Seller: narrow the list to batches matching the values filled in the form. */
    public bool $formFilter = true;

    /** Super admin: the item whose gallery pictures are being chosen (sale-mode categories only). */
    public ?int $imagesFor = null;

    public string $gallerySearch = '';

    public function mount(Category $category): void
    {
        $user = auth()->user();
        abort_unless($user->isSuperAdmin() || ($user->isSeller() && $category->is_active), 403);

        $this->category_model = $category;
        $this->category_id = $category->id;
        $this->applyCategoryDefaults();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'search', 'sellerFilter'], true) || str_starts_with($property, 'values')) {
            $this->resetPage();
        }
    }

    protected function editingExisting(): bool
    {
        return $this->editingId !== null;
    }

    public function newItem(): void
    {
        $this->ensureSeller();
        $this->editingId = null;
        $this->formFilter = true;
        $this->resetListingFields();
    }

    public function edit(int $id): void
    {
        $this->ensureSeller();
        $listing = $this->findListing($id);
        $this->authorize('update', $listing);

        $this->editingId = $listing->id;
        $this->fillListingFields($listing);
        $this->resetValidation();
    }

    /**
     * Sellers add and edit their own items. The super admin only reviews them (no adding or editing).
     *
     * @param  bool  $publish  send for review
     */
    public function save(ListingService $service, bool $publish = false): void
    {
        $this->ensureSeller();
        $user = auth()->user();
        $listing = $this->editingId ? $this->findListing($this->editingId) : null;
        if ($listing) {
            $this->authorize('update', $listing);
        }

        [$fields, $values] = $this->validatedListing();
        $fields['category_id'] = $this->category_model->id; // never another category from this page

        $listing = $service->save($user->seller, $fields, $values, $listing);

        if ($publish && $listing->status->isEditableBySeller()) {
            $service->submit($listing);
        }

        $this->notice = $publish
            ? __('Sent for review: :name', ['name' => $listing->t('name')])
            : __('Saved: :name', ['name' => $listing->t('name')]);
        $this->newItem();
    }

    public function saveAndPublish(ListingService $service): void
    {
        $this->save($service, publish: true);
    }

    /** Quick edits in the list (seller's own batches, any status). Quantity 0 = out of stock. */
    public function setQuantity(int $id, $value): void
    {
        $listing = $this->stockListing($id);
        $qty = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000000]]);
        if ($qty === false) {
            $this->addError("qty.{$id}", __('Enter a whole number, 0 or more.'));

            return;
        }
        $listing->quantity = $qty;
        if ($qty === 0) {
            $listing->in_stock = false;
        } elseif (! $listing->getOriginal('in_stock') && (int) $listing->getOriginal('quantity') === 0) {
            $listing->in_stock = true; // restocked
        }
        $listing->save();
        $this->notice = __('Updated: :name', ['name' => $listing->t('name')]);
    }

    /** The price per unit; it can't be emptied (every batch has a price). */
    public function setPrice(int $id, $value): void
    {
        $listing = $this->stockListing($id);
        $value = trim(str_replace([' ', ','], ['', '.'], (string) $value));
        if (is_numeric($value) && (float) $value > 0 && (float) $value < 1e12) {
            $listing->forceFill(['price' => (float) $value, 'price_on_request' => false])->save();
        } else {
            $this->addError("price.{$id}", __('Enter a price.'));

            return;
        }
        $this->notice = __('Updated: :name', ['name' => $listing->t('name')]);
    }

    /** Label batches live for a month; the seller extends one by another period. */
    public function prolong(int $id, ListingService $service): void
    {
        $listing = Listing::with('category')->findOrFail($id);
        $this->authorize('prolong', $listing);
        $service->prolong($listing);
        $this->notice = __('Prolonged until :date', ['date' => $listing->active_until->format('d.m.Y')]).': '.$listing->t('name');
    }

    public function toggleStock(int $id): void
    {
        $listing = $this->stockListing($id);
        if (! $listing->in_stock && $listing->quantity < 1) {
            $this->addError("qty.{$id}", __('Set the quantity first.'));

            return;
        }
        $listing->update(['in_stock' => ! $listing->in_stock]);
        $this->notice = $listing->in_stock
            ? __('Available again: :name', ['name' => $listing->t('name')])
            : __('Marked out of stock: :name', ['name' => $listing->t('name')]);
    }

    /** Stop filtering the list by the form (the form values stay). */
    public function clearFormFilter(): void
    {
        $this->formFilter = false;
    }

    private function stockListing(int $id): Listing
    {
        $this->ensureSeller();
        $listing = $this->findListing($id);
        $this->authorize('updateStock', $listing);
        $this->resetErrorBag(["qty.{$id}", "price.{$id}"]);

        return $listing;
    }

    /**
     * Seller's list narrowed to batches with the values filled in the form (when adding),
     * so an existing batch can be found and updated instead of listed twice.
     */
    private function applyFormFilter($query): int
    {
        $used = 0;
        foreach ($this->fields as $attribute) {
            if (! $this->showsField($attribute)) {
                continue; // hidden by another field (e.g. the core of fan-fold labels)
            }
            $v = $this->values[$attribute->id] ?? null;
            if (($default = $this->defaultFor($attribute)) !== null && $v == $default) {
                continue; // a value the form starts with is not something the seller filled in
            }
            $match = match ($attribute->type) {
                AttributeType::Size => is_array($v) && is_numeric($v['w'] ?? null)
                    ? fn ($q) => $q->where('value_number', (float) $v['w'])
                        ->when(is_numeric($v['h'] ?? null), fn ($q) => $q->where('value_number_2', (float) $v['h']))
                    : null,
                AttributeType::Select => filled($v) && ! is_array($v) ? fn ($q) => $q->where('attribute_option_id', (int) $v) : null,
                AttributeType::Multi => is_array($v) && $v !== [] ? fn ($q) => $q->whereIn('attribute_option_id', array_map('intval', $v)) : null,
                AttributeType::Shape => filled($v) && ! is_array($v) ? fn ($q) => $q->where('label_shape_id', (int) $v) : null,
                AttributeType::Number => is_numeric($v) ? fn ($q) => $q->where('value_number', (float) $v) : null,
                AttributeType::Text => is_string($v) && trim($v) !== '' ? fn ($q) => $q->where('value_text', 'like', '%'.trim($v).'%') : null,
                default => null,
            };
            if ($match) {
                $used++;
                $query->whereHas('values', fn ($q) => $match($q->where('attribute_id', $attribute->id)));
            }
        }

        return $used;
    }

    public function submit(int $id, ListingService $service): void
    {
        $listing = $this->findListing($id);
        $this->authorize('submit', $listing);
        $service->submit($listing);
        $this->notice = __('Sent for review: :name', ['name' => $listing->t('name')]);
    }

    public function openImages(int $id): void
    {
        $this->authorize('manage-catalog');
        abort_if($this->category_model->isStock(), 404); // labels are drawn, not photographed
        $listing = $this->itemsQuery()->findOrFail($id);
        $this->imagesFor = $listing->id;
        $this->gallerySearch = $this->gallerySearch ?: (string) $listing->name;
    }

    public function closeImages(): void
    {
        $this->reset(['imagesFor', 'gallerySearch']);
    }

    /** Add a gallery picture to the item (at the end), or take it off. */
    public function toggleImage(int $imageId): void
    {
        $this->authorize('manage-catalog');
        $listing = $this->itemsQuery()->findOrFail($this->imagesFor);
        $image = GalleryImage::findOrFail($imageId);

        if ($listing->images()->whereKey($image->id)->exists()) {
            $listing->images()->detach($image->id);
        } else {
            $listing->images()->attach($image->id, ['position' => (int) $listing->images()->max('gallery_image_listing.position') + 1]);
        }
    }

    public function approve(int $id, ListingService $service): void
    {
        $this->authorize('manage-catalog');
        $listing = $this->findListing($id);
        $service->approve($listing);
        $this->notice = __('Approved: :name', ['name' => $listing->t('name')]);
    }

    /** Only items of this category; sellers only their own. */
    private function findListing(int $id): Listing
    {
        return $this->itemsQuery()->with('values')->findOrFail($id);
    }

    private function ensureSeller(): void
    {
        abort_unless(auth()->user()->isSeller(), 403, __('Only sellers add and edit items.'));
    }

    private function itemsQuery()
    {
        $user = auth()->user();

        return Listing::query()
            ->where('category_id', $this->category_model->id)
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('seller_id', $user->seller_id));
    }

    public function render(ListingNameBuilder $names): View
    {
        $isSuper = auth()->user()->isSuperAdmin();
        $status = ListingStatus::tryFrom($this->status);
        $search = trim($this->search);

        $previewNames = $names->names($this->category, $this->values, $this->name_suffix);
        $baseName = $previewNames[\App\Support\Locales::default()] ?? '';

        $query = $this->itemsQuery();
        $filterCount = (! $isSuper && $this->formFilter && ! $this->editingId) ? $this->applyFormFilter($query) : 0;

        // After step 1 of a new item: the seller's batches with the same specs (update one instead of listing twice).
        $sameBatches = collect();
        if (! $isSuper && ! $this->editingId && $this->formStep > self::STEP_SPECS) {
            $same = Listing::where('seller_id', auth()->user()->seller_id)->where('category_id', $this->category_model->id);
            if ($this->applyFormFilter($same) > 0) {
                $sameBatches = $same->latest('id')->limit(5)->get();
            }
        }

        return view('livewire.admin.category-items', [
            'isSuper' => $isSuper,
            'imagesListing' => $this->imagesFor ? Listing::with('images')->find($this->imagesFor) : null,
            'galleryImages' => $this->imagesFor ? GalleryImage::query()
                ->where(fn ($q) => $q->whereNull('category_id')->orWhere('category_id', $this->category_model->parent_id ?? $this->category_model->id))
                ->when(trim($this->gallerySearch) !== '', function ($q) {
                    // Match any word of the search ("Zebra ZT230 printer" finds "Zebra ZT230").
                    $q->where(function ($w) {
                        foreach (array_slice(preg_split('/\s+/', trim($this->gallerySearch)), 0, 5) as $word) {
                            $w->orWhere('title', 'like', '%'.$word.'%');
                        }
                    });
                })
                ->latest()->limit(48)->get() : collect(),
            'filterCount' => $filterCount,
            'items' => $query
                ->when($status, fn ($q) => $q->status($status))
                ->when($isSuper && $this->sellerFilter !== '', fn ($q) => $q->where('seller_id', (int) $this->sellerFilter))
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('name_i18n', 'like', "%{$search}%")->orWhere('erp_code', 'like', "%{$search}%")))
                ->with(['seller', 'category', 'images'])
                ->latest('updated_at')
                ->paginate(15),
            'statuses' => ListingStatus::cases(),
            'sellers' => $isSuper ? Seller::orderBy('name')->get(['id', 'name', 'status']) : collect(),
            'editing' => $this->editingId ? Listing::find($this->editingId) : null,
            'previewNames' => $previewNames,
            'sameBatches' => $sameBatches,
            'previewSlug' => $baseName !== '' ? $names->uniqueSlug($baseName, $this->editingId) : '',
            'slugTaken' => $baseName !== '' && $names->slugTaken($baseName, $this->editingId),
        ])->title($this->category_model->t('name'));
    }
}
