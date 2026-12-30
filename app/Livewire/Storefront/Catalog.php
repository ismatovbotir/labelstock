<?php

declare(strict_types=1);

namespace App\Livewire\Storefront;

use App\Enums\AttributeType;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\LabelShape;
use App\Models\Listing;
use App\Models\ListingAttributeValue;
use App\Support\ListingPresenter;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The filtered catalog: every visible listing, or one category (with its sub-categories).
 * Filters come from the category's filterable attributes and live in the query string, so a
 * filtered view can be shared: ?f[core][]=3&r[size_w][min]=50&sort=price_asc.
 * Counts next to options are facets: how many results the option would give with the other filters.
 */
#[Layout('components.layouts.storefront')]
class Catalog extends Component
{
    use WithPagination;

    public ?Category $category = null;

    #[Url(except: '')]
    public string $q = '';

    /** Selected options per attribute code: select → option ids, shape → shape ids. */
    #[Url(except: [])]
    public array $f = [];

    /** Ranges per key: number → code, size → code_w / code_h. Each ['min' => , 'max' => ]. */
    #[Url(except: [])]
    public array $r = [];

    /** Sub-category slug inside the current category. */
    #[Url(except: '')]
    public string $sub = '';

    #[Url(except: 'new')]
    public string $sort = 'new';

    /** Only batches that are in stock. */
    #[Url(except: false)]
    public bool $stock = false;

    /** One brand across every category (printers, terminals, scanners, ribbons, accessories, producers): a brand banner. */
    #[Url(except: '')]
    public string $brand = '';

    /** One company's listings (its permanent ulid): where a seller banner leads. */
    #[Url(except: '')]
    public string $company = '';

    public const SORTS = ['new', 'price_asc', 'price_desc', 'qty_desc'];

    public function mount(?Category $category = null): void
    {
        abort_if($category && ! $category->is_active, 404);
        $this->category = $category;
        if (! in_array($this->sort, self::SORTS, true)) {
            $this->sort = 'new';
        }
    }

    public function updated(string $property): void
    {
        if (preg_match('/^(q|f|r|sub|sort|stock)(\.|$)/', $property)) {
            $this->resetPage();
        }
    }

    public function toggle(string $code, int $id): void
    {
        $current = array_map('intval', (array) ($this->f[$code] ?? []));
        $current = in_array($id, $current, true) ? array_values(array_diff($current, [$id])) : [...$current, $id];
        if ($current) {
            $this->f[$code] = $current;
        } else {
            unset($this->f[$code]);
        }
        $this->resetPage();
    }

    public function clearRange(string $key): void
    {
        unset($this->r[$key]);
        $this->resetPage();
    }

    public function clearCompany(): void
    {
        $this->company = '';
        $this->resetPage();
    }

    public function clearBrand(): void
    {
        $this->brand = '';
        $this->resetPage();
    }

    public function clearAll(): void
    {
        $this->reset(['f', 'r', 'sub', 'stock', 'q', 'company', 'brand']);
        $this->resetPage();
    }

    /** Filterable attributes of the category (with its parent's), keyed by code. */
    #[Computed]
    public function filterAttributes(): Collection
    {
        if (! $this->category) {
            return collect();
        }
        $types = [AttributeType::Select, AttributeType::Multi, AttributeType::Shape, AttributeType::Number, AttributeType::Size];

        return $this->activeCategory()->fieldAttributes()
            ->filter(fn (Attribute $a) => $a->is_filterable && in_array($a->type, $types, true))
            ->reject(fn (Attribute $a) => in_array($a->code, ['labels_across', 'gap'], true))
            ->keyBy('code');
    }

    /** The category whose fields apply: the chosen sub-category, or the page's category. */
    protected function activeCategory(): Category
    {
        if ($this->sub !== '' && $this->category) {
            return $this->category->children->firstWhere('slug', $this->sub) ?? $this->category;
        }

        return $this->category;
    }

    /** Extra limit on what this catalog shows (the Telegram web app narrows it to one seller). */
    protected function scope(Builder $query): void {}

    /** Visible listings matching every filter, except the one named (for its facet counts). */
    protected function query(?string $skip = null): Builder
    {
        $query = Listing::query()->visibleOnStorefront();
        $this->scope($query);
        if ($this->company !== '') {
            $query->whereHas('seller', fn (Builder $s) => $s->where('ulid', strtolower($this->company)));
        }
        if (trim($this->brand) !== '') {
            $name = mb_strtolower(trim($this->brand));
            $query->whereHas('values', fn (Builder $v) => $v
                ->whereHas('attribute', fn (Builder $a) => $a->whereIn('code', \App\Models\Banner::BRAND_CODES))
                ->whereHas('option', fn (Builder $o) => $o->whereRaw('lower(value) = ?', [$name])));
        }

        if ($this->category) {
            $ids = $this->category->children->pluck('id')->push($this->category->id);
            $query->whereIn('category_id', $ids);
            if ($skip !== '#sub' && $this->sub !== '' && ($child = $this->category->children->firstWhere('slug', $this->sub))) {
                $query->where('category_id', $child->id);
            }
        }

        // "58x40", "58 х 40", "58*40" → "58×40" (how names write sizes)
        $term = trim(preg_replace('/(\d)\s*[xXхХ*×]\s*(\d)/u', '$1×$2', $this->q));
        if ($term !== '') {
            $mysql = $query->getConnection()->getDriverName() !== 'sqlite';
            $query->where(function (Builder $w) use ($term, $mysql) {
                foreach (array_slice(preg_split('/\s+/', $term), 0, 6) as $word) {
                    $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $word).'%';
                    // Translations are JSON with \uXXXX escapes: match that form too.
                    $forms = array_unique([$word, mb_strtolower($word), mb_convert_case($word, MB_CASE_TITLE)]);
                    $j = fn ($f) => '%'.($mysql ? str_replace('\\', '\\\\', substr(json_encode($f), 1, -1)) : substr(json_encode($f), 1, -1)).'%';
                    $w->where(function (Builder $x) use ($like, $forms, $j) {
                        $x->where('name', 'like', $like)->orWhere('name_i18n', 'like', $like);
                        foreach ($forms as $f) {
                            $x->orWhere('name_i18n', 'like', $j($f));
                        }
                    });
                }
            });
        }

        if ($this->stock) {
            $query->where('in_stock', true);
        }

        foreach ($this->filterAttributes as $code => $attribute) {
            if ($code === $skip) {
                continue;
            }
            $this->applyFilter($query, $attribute);
        }

        return $query;
    }

    private function applyFilter(Builder $query, Attribute $attribute): void
    {
        $code = $attribute->code;
        $column = $attribute->type === AttributeType::Shape ? 'label_shape_id' : 'attribute_option_id';

        $ids = array_values(array_filter(array_map('intval', (array) ($this->f[$code] ?? []))));
        if ($ids && in_array($attribute->type, [AttributeType::Select, AttributeType::Multi, AttributeType::Shape], true)) {
            $query->whereHas('values', fn (Builder $v) => $v->where('attribute_id', $attribute->id)->whereIn($column, $ids));
        }

        $ranges = match ($attribute->type) {
            AttributeType::Number => [$code => 'value_number'],
            AttributeType::Size => [$code.'_w' => 'value_number', $code.'_h' => 'value_number_2'],
            default => [],
        };
        foreach ($ranges as $key => $col) {
            [$min, $max] = $this->range($key);
            if ($min !== null || $max !== null) {
                $query->whereHas('values', function (Builder $v) use ($attribute, $col, $min, $max) {
                    $v->where('attribute_id', $attribute->id)
                        ->when($min !== null, fn ($x) => $x->where($col, '>=', $min))
                        ->when($max !== null, fn ($x) => $x->where($col, '<=', $max));
                });
            }
        }
    }

    /** @return array{0: ?float, 1: ?float} */
    private function range(string $key): array
    {
        $min = $this->r[$key]['min'] ?? null;
        $max = $this->r[$key]['max'] ?? null;

        return [is_numeric($min) ? (float) $min : null, is_numeric($max) ? (float) $max : null];
    }

    /** Filter groups with options and counts, in the category's field order. */
    protected function facets(): array
    {
        $groups = [];
        foreach ($this->filterAttributes as $code => $attribute) {
            $ids = $this->query($code)->select('listings.id');

            if (in_array($attribute->type, [AttributeType::Select, AttributeType::Multi, AttributeType::Shape], true)) {
                $column = $attribute->type === AttributeType::Shape ? 'label_shape_id' : 'attribute_option_id';
                $counts = ListingAttributeValue::query()->where('attribute_id', $attribute->id)->whereIn('listing_id', $ids)
                    ->whereNotNull($column)->groupBy($column)->selectRaw("{$column} as k, count(*) as c")->pluck('c', 'k');
                $selected = array_map('intval', (array) ($this->f[$code] ?? []));
                $options = $attribute->type === AttributeType::Shape
                    ? LabelShape::whereIn('id', $counts->keys()->merge($selected))->orderBy('sort')->get()->map(fn ($s) => ['id' => $s->id, 'label' => $s->label()])
                    : $attribute->options->map(fn ($o) => ['id' => $o->id, 'label' => $o->t('value')]);
                $options = $options->map(fn ($o) => $o + ['count' => (int) ($counts[$o['id']] ?? 0), 'on' => in_array($o['id'], $selected, true)])
                    ->filter(fn ($o) => $o['count'] > 0 || $o['on'])->values();
                if ($options->isNotEmpty()) {
                    $groups[] = ['code' => $code, 'kind' => 'options', 'label' => $attribute->t('name'), 'options' => $options,
                        'pills' => $options->count() <= 8 && $options->every(fn ($o) => mb_strlen($o['label']) <= 14)];
                }
            } else {
                $cols = $attribute->type === AttributeType::Size
                    ? [$code.'_w' => ['value_number', __('Width')], $code.'_h' => ['value_number_2', __('Height')]]
                    : [$code => ['value_number', null]];
                $rows = [];
                foreach ($cols as $key => [$col, $sub]) {
                    $bounds = ListingAttributeValue::query()->where('attribute_id', $attribute->id)->whereIn('listing_id', $ids)
                        ->selectRaw("min({$col}) as lo, max({$col}) as hi")->first();
                    if ($bounds?->lo !== null || isset($this->r[$key])) {
                        $rows[] = ['key' => $key, 'label' => $sub, 'lo' => $bounds?->lo !== null ? (float) $bounds->lo : null, 'hi' => $bounds?->hi !== null ? (float) $bounds->hi : null];
                    }
                }
                if ($rows) {
                    $groups[] = ['code' => $code, 'kind' => 'range', 'label' => $attribute->t('name'), 'unit' => $attribute->unit ?: ($attribute->type === AttributeType::Size ? 'mm' : null), 'rows' => $rows];
                }
            }
        }

        return $groups;
    }

    /** Removable chips for everything currently filtered. */
    private function chips(array $facets): array
    {
        $chips = [];
        if ($this->company !== '' && ($seller = \App\Models\Seller::where('ulid', strtolower($this->company))->first())) {
            $chips[] = ['label' => __('Seller'), 'value' => $seller->name, 'action' => 'clearCompany'];
        }
        if (trim($this->brand) !== '') {
            $chips[] = ['label' => __('Brand'), 'value' => trim($this->brand), 'action' => 'clearBrand'];
        }
        foreach ($facets as $g) {
            if ($g['kind'] === 'options') {
                foreach ($g['options']->where('on', true) as $o) {
                    $chips[] = ['label' => $g['label'], 'value' => $o['label'], 'action' => "toggle('{$g['code']}', {$o['id']})"];
                }
            } else {
                foreach ($g['rows'] as $row) {
                    [$min, $max] = $this->range($row['key']);
                    if ($min !== null || $max !== null) {
                        $fmt = fn ($n) => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
                        $value = ($min !== null ? $fmt($min) : '…').'–'.($max !== null ? $fmt($max) : '…').($g['unit'] ? ' '.__($g['unit']) : '');
                        $chips[] = ['label' => $g['label'].($row['label'] ? ' · '.$row['label'] : ''), 'value' => $value, 'action' => "clearRange('{$row['key']}')"];
                    }
                }
            }
        }

        return $chips;
    }

    /** Everything the catalog views need: results, filter groups, chips, sub-categories. */
    public const PER_PAGE = 18;

    /** Relations a catalog card needs. */
    public const CARD_RELATIONS = ['seller', 'category', 'values.attribute.options', 'values.shape', 'images'];

    /** The result list in display order (available batches first, then the chosen sort). */
    protected function listingsQuery(): Builder
    {
        return $this->query()
            ->orderByDesc('in_stock') // available batches first, whatever the sort
            ->when($this->sort === 'price_asc', fn ($q) => $q->orderByRaw('price is null')->orderBy('price'))
            ->when($this->sort === 'price_desc', fn ($q) => $q->orderByRaw('price is null')->orderByDesc('price'))
            ->when($this->sort === 'qty_desc', fn ($q) => $q->orderByDesc('quantity'))
            ->latest('approved_at')->orderByDesc('id');
    }

    /** Labels: batches of one item share one card (the website catalog; the Telegram app lists batches). */
    protected bool $groupItems = true;

    /**
     * One page of results where batches of the same item make one entry. Each entry is a Listing: the item's first
     * batch in display order, with `groupBatches` (all its matching batches) when the item has more than one.
     */
    protected function entriesPage(): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $key = 'CASE WHEN listings.item_id IS NOT NULL THEN -listings.item_id ELSE listings.id END';
        $page = $this->query()->reorder()->toBase()->select([])
            ->selectRaw("$key as gkey, max(in_stock) as avail, min(price) as pmin, max(price) as pmax, sum(quantity) as qty, max(approved_at) as fresh, max(listings.id) as mid")
            ->groupByRaw($key)
            ->orderByDesc('avail')
            ->when($this->sort === 'price_asc', fn ($q) => $q->orderBy('pmin'))
            ->when($this->sort === 'price_desc', fn ($q) => $q->orderByDesc('pmax'))
            ->when($this->sort === 'qty_desc', fn ($q) => $q->orderByDesc('qty'))
            ->orderByDesc('fresh')->orderByDesc('mid')
            ->paginate(self::PER_PAGE);

        $keys = collect($page->items())->pluck('gkey')->map(fn ($k) => (int) $k);
        $itemIds = $keys->filter(fn ($k) => $k < 0)->map(fn ($k) => -$k)->values();
        $batches = $itemIds->isEmpty() ? collect() : $this->listingsQuery()->whereIn('listings.item_id', $itemIds)
            ->with([...self::CARD_RELATIONS, 'item'])->get()->groupBy('item_id');
        $singles = Listing::query()->whereIn('id', $keys->filter(fn ($k) => $k > 0))->with(self::CARD_RELATIONS)->get()->keyBy('id');

        return $page->setCollection($keys->map(function (int $k) use ($batches, $singles) {
            if ($k > 0) {
                return $singles[$k] ?? null;
            }
            $group = $batches[-$k] ?? collect();
            $first = $group->first();

            return $first && $group->count() > 1 ? $first->setRelation('groupBatches', $group) : $first;
        })->filter()->values());
    }

    protected function subcategories(): Collection
    {
        if (! $this->category?->children->isNotEmpty()) {
            return collect();
        }
        $counts = $this->query('#sub')->groupBy('category_id')->selectRaw('category_id, count(*) as c')->pluck('c', 'category_id');

        return $this->category->children->map(fn ($c) => ['slug' => $c->slug, 'label' => $c->t('name'), 'count' => (int) ($counts[$c->id] ?? 0)])
            ->filter(fn ($c) => $c['count'] > 0 || $c['slug'] === $this->sub)->values();
    }

    protected function title(): string
    {
        return $this->category ? $this->category->t('name') : (trim($this->q) !== '' ? __('Search: :q', ['q' => trim($this->q)]) : __('All listings'));
    }

    /** No filters, no search, default sort, first page: the view most visitors open. */
    protected function isDefaultView(): bool
    {
        return ! $this->f && ! $this->r && $this->sub === '' && ! $this->stock && trim($this->q) === ''
            && $this->sort === 'new' && $this->getPage() === 1;
    }

    protected function catalogData(ListingPresenter $presenter): array
    {
        $facets = $this->facets();

        $listings = $this->groupItems ? $this->entriesPage() : $this->listingsQuery()->with(self::CARD_RELATIONS)->paginate(self::PER_PAGE);
        if (trim($this->q) !== '') {
            $narrowed = $this->category || $this->f || $this->r || $this->stock || $this->company !== '' || trim($this->brand) !== '' || ($this->shopId ?? null);
            rescue(fn () => \App\Support\Visits::search(request(), $this->q, $narrowed ? null : $listings->total(), $this->groupItems ? 'web' : 'telegram'));
        }

        return [
            'listings' => $listings,
            'facets' => $facets,
            'chips' => $this->chips($facets),
            'subcategories' => $this->subcategories(),
            'presenter' => $presenter,
            'title' => $this->title(),
            'filtered' => $this->f || $this->r || $this->sub !== '' || $this->stock || trim($this->q) !== '' || $this->company !== '' || trim($this->brand) !== '',
        ];
    }

    public function render(ListingPresenter $presenter): View
    {
        $data = $this->catalogData($presenter);
        $variant = $data['filtered'] || $this->sort !== 'new' || $data['listings']->currentPage() > 1;

        return view('livewire.storefront.catalog', $data)->title($data['title'])
            ->layoutData(['seo' => Seo::catalog($this->category, $data['title'], $data['listings'], $variant)]);
    }
}
