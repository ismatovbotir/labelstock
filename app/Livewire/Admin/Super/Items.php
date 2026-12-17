<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Models\Category;
use App\Models\Item;
use App\Services\ItemCatalog;
use App\Support\ListingPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Super admin: every global item (labels) with its batches and sellers. Approve a new item, delete an empty one,
 * or merge duplicates: tick two or more items of one category, pick the one to keep, and the others' batches move to it
 * (taking its item values).
 */
#[Layout('components.layouts.admin')]
class Items extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'c')]
    public string $categorySlug = '';

    #[Url(as: 's')]
    public string $status = '';

    /** Only items whose size another item of the category shares (likely duplicates). */
    #[Url(as: 'dupes')]
    public bool $dupes = false;

    /** @var list<int> ticked items */
    public array $selected = [];

    /** The item the ticked ones merge into. */
    public ?int $keepId = null;

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('manage-catalog');
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['search', 'categorySlug', 'status', 'dupes'], true)) {
            $this->resetPage();
        }
        if (str_starts_with($name, 'selected')) {
            $this->selected = array_values(array_map('intval', $this->selected));
            if (! in_array($this->keepId, $this->selected, true)) {
                // Keep the one with the most batches by default.
                $this->keepId = Item::whereIn('id', $this->selected)->withCount('batches')
                    ->orderByDesc('batches_count')->orderBy('id')->value('id');
            }
        }
    }

    public function clearSelection(): void
    {
        $this->selected = [];
        $this->keepId = null;
    }

    public function approve(int $id): void
    {
        app(ItemCatalog::class)->approve(Item::findOrFail($id));
        $this->notice = __('Item approved.');
    }

    /** Only an item with no batches left can be deleted. */
    public function delete(int $id): void
    {
        $item = Item::withCount('batches')->findOrFail($id);
        if ($item->batches_count > 0) {
            $this->notice = __('This item still has batches: merge it into another item instead.');

            return;
        }
        $item->delete();
        $this->selected = array_values(array_diff($this->selected, [$id]));
        $this->notice = __('Item deleted.');
    }

    public function merge(ItemCatalog $catalog): void
    {
        $items = Item::with('category')->whereIn('id', $this->selected)->get();
        $target = $items->firstWhere('id', $this->keepId);
        if ($items->count() < 2 || ! $target) {
            $this->notice = __('Tick at least two items and pick the one to keep.');

            return;
        }
        if ($items->pluck('category_id')->unique()->count() > 1) {
            $this->notice = __('Only items of one category can be merged.');

            return;
        }
        $sources = $items->reject(fn (Item $i) => $i->id === $target->id);
        $moved = $catalog->merge($target, $sources);
        $this->clearSelection();
        $this->notice = __(':items items merged into “:name”, :batches batches moved.', [
            'items' => $sources->count(), 'name' => $target->t('name'), 'batches' => $moved,
        ]);
    }

    private function query(): Builder
    {
        $categories = Category::with('parent')->get()->filter->usesItems();
        $ids = $categories->filter(fn (Category $c) => $this->categorySlug === ''
            || $c->slug === $this->categorySlug || $c->parent?->slug === $this->categorySlug)->pluck('id');

        $query = Item::query()->whereIn('category_id', $ids)
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when(trim($this->search) !== '', function ($q) {
                $like = '%'.trim($this->search).'%';
                $q->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('name_i18n', 'like', $like)->orWhere('slug', 'like', $like));
            });

        if ($this->dupes) {
            $sizes = Item::whereIn('category_id', $ids)->get(['id', 'category_id', 'values'])
                ->groupBy(fn (Item $i) => $i->category_id.'|'.($i->values['size'] ?? ''))
                ->filter(fn ($group, $key) => $group->count() > 1 && ! str_ends_with($key, '|'))
                ->flatten()->pluck('id');
            $query->whereIn('id', $sizes)->orderByRaw("json_extract(`values`, '$.size')");
        }

        return $query;
    }

    public function render(ListingPresenter $presenter): View
    {
        $items = $this->query()
            ->with(['category.parent', 'creator'])
            ->withCount(['batches', 'batches as live_count' => fn ($q) => $q->visibleOnStorefront()])
            ->addSelect(['sellers_count' => \App\Models\Listing::selectRaw('count(distinct seller_id)')->whereColumn('item_id', 'items.id')])
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")->latest('id')
            ->paginate(30);

        $selectedItems = count($this->selected) > 0
            ? Item::with('category')->withCount('batches')->whereIn('id', $this->selected)->get() : collect();

        return view('livewire.admin.super.items', [
            'items' => $items,
            'presenter' => $presenter,
            'tops' => Category::whereNull('parent_id')->where('uses_items', true)->orderBy('sort')->get(),
            'selectedItems' => $selectedItems,
            'pending' => Item::where('status', Item::PENDING)->count(),
        ])->title(__('Items'));
    }
}
