<div class="container" x-data="{ filtersOpen: false }">
  <div class="crumb">
    <a href="{{ url('/') }}" wire:navigate>{{ __('Home') }}</a><span class="arr">/</span>
    @if ($category)
      @if ($category->parent)<a href="{{ lroute('catalog.category', $category->parent) }}" wire:navigate>{{ $category->parent->t('name') }}</a><span class="arr">/</span>@endif
      <span>{{ $category->t('name') }}</span>
    @else
      <span>{{ __('Catalog') }}</span>
    @endif
  </div>

  <div class="catalog-head">
    <div>
      <h1>{{ $title }}</h1>
      @if ($category)
        @if ($intro = \App\Support\SeoSettings::localOnly($category, 'seo_intro'))
          <div class="muted cat-intro">{!! nl2br(e($intro)) !!}</div>
        @else
        <p class="muted">{{ $category->isStock() ? __('Surplus and overstock batches from producers and resellers. Filter by the exact spec you need and ask the seller for a price.') : __('Equipment and supplies from verified sellers. Ask for a quote; the seller contacts you directly.') }}</p>
        @endif
      @endif
    </div>
    @if ($subcategories->isNotEmpty())
      <div class="subcats" role="group" aria-label="{{ __('Type') }}">
        <button type="button" @class(['pill', 'on' => $sub === '']) wire:click="$set('sub', '')">{{ __('All') }}</button>
        @foreach ($subcategories as $s)
          <button type="button" @class(['pill', 'on' => $sub === $s['slug']]) wire:click="$set('sub', '{{ $s['slug'] }}')">{{ $s['label'] }} <span class="cnt">{{ $s['count'] }}</span></button>
        @endforeach
      </div>
    @endif
  </div>

  <div class="catalog">
    {{-- FILTERS --}}
    <aside class="filters" :class="{ 'open': filtersOpen }" aria-label="{{ __('Filters') }}">
      <div class="filter-head">
        <h3>{{ __('Filters') }}</h3>
        <span>
          @if ($filtered)<a href="#" wire:click.prevent="clearAll">{{ __('Clear all') }}</a>@endif
          <button type="button" class="close-filters" x-on:click="filtersOpen = false" aria-label="{{ __('Close') }}">✕</button>
        </span>
      </div>

      <div class="fgroup fgroup-plain">
        <label class="check"><input type="checkbox" wire:model.live="stock"> {{ __('In stock only') }}</label>
      </div>

      @foreach ($facets as $g)
        <details class="fgroup" open wire:key="fg-{{ $g['code'] }}">
          <summary>{{ $g['label'] }}@if ($g['kind'] === 'range' && $g['unit']) <span class="unit">{{ __($g['unit']) }}</span>@endif <span class="chev">▾</span></summary>
          <div class="fbody">
            @if ($g['kind'] === 'options')
              @if ($g['pills'])
                <div class="pills">
                  @foreach ($g['options'] as $o)
                    <button type="button" @class(['pill', 'on' => $o['on']]) wire:click="toggle('{{ $g['code'] }}', {{ $o['id'] }})" aria-pressed="{{ $o['on'] ? 'true' : 'false' }}">{{ $o['label'] }} <span class="cnt">{{ $o['count'] }}</span></button>
                  @endforeach
                </div>
              @else
                @foreach ($g['options'] as $o)
                  <label class="check"><input type="checkbox" @checked($o['on']) wire:click="toggle('{{ $g['code'] }}', {{ $o['id'] }})"> {{ $o['label'] }} <span class="cnt">{{ $o['count'] }}</span></label>
                @endforeach
              @endif
            @else
              @foreach ($g['rows'] as $row)
                @if ($row['label'])<div class="range-label">{{ $row['label'] }}</div>@endif
                <div class="range">
                  <input inputmode="decimal" wire:model.live.debounce.600ms="r.{{ $row['key'] }}.min" placeholder="{{ $row['lo'] !== null ? rtrim(rtrim(number_format($row['lo'], 2, '.', ''), '0'), '.') : __('from') }}" aria-label="{{ $g['label'] }} {{ $row['label'] }} {{ __('from') }}">
                  <span>—</span>
                  <input inputmode="decimal" wire:model.live.debounce.600ms="r.{{ $row['key'] }}.max" placeholder="{{ $row['hi'] !== null ? rtrim(rtrim(number_format($row['hi'], 2, '.', ''), '0'), '.') : __('to') }}" aria-label="{{ $g['label'] }} {{ $row['label'] }} {{ __('to') }}">
                </div>
              @endforeach
            @endif
          </div>
        </details>
      @endforeach

      @if (! $category)
        <p class="muted filter-hint">{{ __('Pick a category to filter by size, core, material and other specs.') }}</p>
      @endif
    </aside>

    {{-- RESULTS --}}
    <main>
      <div class="results-bar">
        <div class="count">{!! trans_choice(':count listing|:count listings', $listings->total(), ['count' => '<b>'.number_format($listings->total(), 0, '.', ' ').'</b>']) !!}</div>
        <div class="controls">
          <label class="search search-sm">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" wire:model.live.debounce.400ms="q" placeholder="{{ __('Search in results…') }}" aria-label="{{ __('Search') }}">
          </label>
          <button type="button" class="btn btn-ghost btn-sm mobile-filter-btn" x-on:click="filtersOpen = true">⚲ {{ __('Filters') }}@if ($chips) <span class="cnt-badge">{{ count($chips) }}</span>@endif</button>
          <select class="select" wire:model.live="sort" aria-label="{{ __('Sort') }}">
            <option value="new">{{ __('Sort: newest') }}</option>
            <option value="price_asc">{{ __('Price: low → high') }}</option>
            <option value="price_desc">{{ __('Price: high → low') }}</option>
            <option value="qty_desc">{{ __('Largest quantity') }}</option>
          </select>
        </div>
      </div>

      @if ($chips)
        <div class="active-chips">
          @foreach ($chips as $chip)
            <span class="chip"><b>{{ $chip['label'] }}:</b> {{ $chip['value'] }} <button type="button" class="x" wire:click="{{ $chip['action'] }}" aria-label="{{ __('Remove') }}">✕</button></span>
          @endforeach
        </div>
      @endif

      <div class="results-grid" wire:loading.class="is-loading">
        @forelse ($listings as $listing)
          @if ($listing->relationLoaded('groupBatches'))
            @include('storefront.partials.item-card', ['listing' => $listing, 'batches' => $listing->groupBatches])
          @else
            @include('storefront.partials.listing-card', ['listing' => $listing])
          @endif
        @empty
          <div class="no-results">
            <div class="nr-mark">∅</div>
            <h3>{{ __('Nothing matches these filters') }}</h3>
            <p class="muted">{{ __('Try removing a filter or widening a size range.') }}</p>
            @if ($filtered)<button type="button" class="btn btn-ghost btn-sm" wire:click="clearAll">{{ __('Clear all filters') }}</button>@endif
          </div>
        @endforelse
      </div>

      {{ $listings->links('storefront.partials.pager') }}
    </main>
  </div>
  <div class="filters-backdrop" x-show="filtersOpen" x-cloak x-on:click="filtersOpen = false"></div>
</div>
