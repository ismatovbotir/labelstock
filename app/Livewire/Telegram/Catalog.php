<?php

declare(strict_types=1);

namespace App\Livewire\Telegram;

use App\Livewire\Storefront\Catalog as StorefrontCatalog;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Seller;
use App\Support\ListingPresenter;
use App\Support\TelegramCatalogCache;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

/**
 * The Telegram web app catalog: the same filters as the website, laid out for a phone.
 * Opened from the LabelStock bot it shows every listing; opened from a seller's own bot
 * (/tg/shop/{seller}) only that seller's listings.
 */
#[Layout('components.layouts.telegram')]
class Catalog extends StorefrontCatalog
{
    #[Locked]
    public ?int $shopId = null;

    protected bool $groupItems = false; // the web app has no item pages: one card per batch

    /** Category slug: the web app has one page, categories are tabs. */
    #[Url(except: '')]
    public string $cat = '';

    /** @param  mixed  $seller  ulid from /tg/shop/{seller} (an old slug link redirects), or nothing for the LabelStock app */
    public function mount(mixed $seller = null): void
    {
        if (is_string($seller) && $seller !== '') {
            $shop = Seller::findForShop($seller);
            abort_unless($shop?->isVerified(), 404);
            if ($shop->ulid !== $seller) {
                // Links made with the company name (bot menu buttons set earlier) move to the permanent one.
                $this->redirect(route('tg.shop', [$shop, ...request()->query()]));

                return;
            }
            $this->shopId = $shop->id;
        }
        $this->category = $this->cat !== '' ? Category::where('slug', $this->cat)->where('is_active', true)->first() : null;
        if (! in_array($this->sort, self::SORTS, true)) {
            $this->sort = 'new';
        }
    }

    public function updatedCat(): void
    {
        $this->category = $this->cat !== '' ? Category::where('slug', $this->cat)->where('is_active', true)->first() : null;
        $this->reset(['f', 'r', 'sub']);
        $this->resetPage();
    }

    protected function scope(Builder $query): void
    {
        if ($this->shopId) {
            $query->where('seller_id', $this->shopId);
        }
    }

    /** Category tabs: top-level categories that have something to show here. */
    protected function tabs(): array
    {
        $counts = Listing::query()->visibleOnStorefront()->when($this->shopId, fn ($q) => $q->where('seller_id', $this->shopId))
            ->groupBy('category_id')->selectRaw('category_id, count(*) as c')->pluck('c', 'category_id');

        return Category::query()->whereNull('parent_id')->where('is_active', true)->ordered()->with('children')->get()
            ->map(fn ($c) => ['slug' => $c->slug, 'label' => $c->t('name'), 'count' => (int) ($counts[$c->id] ?? 0) + $c->children->sum(fn ($ch) => (int) ($counts[$ch->id] ?? 0))])
            ->filter(fn ($t) => $t['count'] > 0 || $t['slug'] === $this->cat)->values()->all();
    }

    /** The default view as plain data (cached by TelegramCatalogCache). */
    public function snapshot(): array
    {
        return [
            'tabs' => $this->tabs(),
            'facets' => $this->facets(),
            'subcategories' => $this->subcategories()->all(),
            'title' => $this->title(),
            'ids' => $this->listingsQuery()->limit(self::PER_PAGE)->pluck('listings.id')->all(),
            'total' => $this->query()->count(),
        ];
    }

    public function render(ListingPresenter $presenter): View
    {
        $shop = $this->shopId ? Seller::find($this->shopId) : null;

        if ($this->isDefaultView()) {
            // Most visits: the ready-made view; only the cards' listings are loaded (by id, still checked as visible).
            $snap = TelegramCatalogCache::remember($this->shopId, $this->cat, fn () => $this->snapshot());
            $order = array_flip($snap['ids']);
            $cards = Listing::query()->visibleOnStorefront()->whereIn('id', $snap['ids'])->with(self::CARD_RELATIONS)->get()
                ->sortBy(fn ($l) => $order[$l->id])->values();
            $data = [
                'listings' => new LengthAwarePaginator($cards, $snap['total'], self::PER_PAGE, 1, ['path' => request()->url(), 'pageName' => 'page']),
                'facets' => $snap['facets'],
                'chips' => [],
                'subcategories' => collect($snap['subcategories']),
                'presenter' => $presenter,
                'title' => $snap['title'],
                'filtered' => false,
            ];
            $tabs = collect($snap['tabs']);
        } else {
            $data = $this->catalogData($presenter);
            $tabs = collect($this->tabs());
        }

        return view('livewire.telegram.catalog', $data + ['shop' => $shop, 'tabs' => $tabs])
            ->layoutData(['shop' => $shop, 'title' => $shop?->name ?? 'LabelStock']);
    }
}
