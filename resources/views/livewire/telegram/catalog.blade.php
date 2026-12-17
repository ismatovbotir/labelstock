<main class="tg-main" x-data="{ sheet: false }">
  <div class="tg-sticky">
    <label class="tg-search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input type="search" wire:model.live.debounce.400ms="q" placeholder="{{ __('Search: 58×40, thermal, 76 mm core…') }}" aria-label="{{ __('Search') }}">
    </label>
    <nav class="tg-tabs" aria-label="{{ __('Categories') }}">
      <button type="button" @class(['on' => $cat === '']) wire:click="$set('cat', '')">{{ __('All') }}</button>
      @foreach ($tabs as $t)
        <button type="button" @class(['on' => $cat === $t['slug']]) wire:click="$set('cat', '{{ $t['slug'] }}')">{{ $t['label'] }} <span>{{ $t['count'] }}</span></button>
      @endforeach
    </nav>
    <div class="tg-bar">
      <span class="tg-count">{!! trans_choice(':count listing|:count listings', $listings->total(), ['count' => '<b>'.$listings->total().'</b>']) !!}</span>
      <span class="tg-bar-acts">
        <select wire:model.live="sort" aria-label="{{ __('Sort') }}">
          <option value="new">{{ __('Sort: newest') }}</option>
          <option value="price_asc">{{ __('Price: low → high') }}</option>
          <option value="price_desc">{{ __('Price: high → low') }}</option>
          <option value="qty_desc">{{ __('Largest quantity') }}</option>
        </select>
        @if ($facets)
          <button type="button" class="tg-filter-btn" x-on:click="sheet = true">{{ __('Filters') }}@if ($chips) <i>{{ count($chips) }}</i>@endif</button>
        @endif
      </span>
    </div>
    @if ($chips)
      <div class="tg-chips">
        @foreach ($chips as $chip)
          <button type="button" wire:click="{{ $chip['action'] }}">{{ $chip['value'] }} ✕</button>
        @endforeach
        <button type="button" class="clear" wire:click="clearAll">{{ __('Clear all') }}</button>
      </div>
    @endif
  </div>

  <div class="tg-grid" wire:loading.class="is-loading">
    @forelse ($listings as $listing)
      @include('telegram.partials.card')
    @empty
      <div class="tg-empty">
        <b>{{ __('Nothing matches these filters') }}</b>
        <p>{{ __('Try removing a filter or widening a size range.') }}</p>
        @if ($filtered)<button type="button" wire:click="clearAll">{{ __('Clear all filters') }}</button>@endif
      </div>
    @endforelse
  </div>

  @if ($listings->hasMorePages() || ! $listings->onFirstPage())
    <div class="tg-pages">
      <button type="button" wire:click="previousPage" @disabled($listings->onFirstPage())>←</button>
      <span>{{ $listings->currentPage() }} / {{ $listings->lastPage() }}</span>
      <button type="button" wire:click="nextPage" @disabled(! $listings->hasMorePages())>→</button>
    </div>
  @endif

  {{-- Filters: bottom sheet --}}
  <div class="tg-sheet-bg" x-show="sheet" x-cloak x-on:click="sheet = false"></div>
  <section class="tg-sheet" x-show="sheet" x-cloak x-transition.opacity aria-label="{{ __('Filters') }}">
    <div class="tg-sheet-head"><b>{{ __('Filters') }}</b><button type="button" x-on:click="sheet = false">{{ __('Done') }}</button></div>
    <label class="tg-check"><input type="checkbox" wire:model.live="stock"> {{ __('In stock only') }}</label>
    @if ($subcategories->isNotEmpty())
      <div class="tg-fgroup"><div class="tg-flabel">{{ __('Type') }}</div><div class="tg-pills">
        <button type="button" @class(['on' => $sub === '']) wire:click="$set('sub', '')">{{ __('All') }}</button>
        @foreach ($subcategories as $s)<button type="button" @class(['on' => $sub === $s['slug']]) wire:click="$set('sub', '{{ $s['slug'] }}')">{{ $s['label'] }}</button>@endforeach
      </div></div>
    @endif
    @foreach ($facets as $g)
      <div class="tg-fgroup" wire:key="tgf-{{ $g['code'] }}">
        <div class="tg-flabel">{{ $g['label'] }}@if ($g['kind'] === 'range' && $g['unit']) <small>{{ __($g['unit']) }}</small>@endif</div>
        @if ($g['kind'] === 'options')
          <div class="tg-pills">
            @foreach ($g['options'] as $o)
              <button type="button" @class(['on' => $o['on']]) wire:click="toggle('{{ $g['code'] }}', {{ $o['id'] }})">{{ $o['label'] }} <span>{{ $o['count'] }}</span></button>
            @endforeach
          </div>
        @else
          @foreach ($g['rows'] as $row)
            <div class="tg-range">
              @if ($row['label'])<span class="lbl">{{ $row['label'] }}</span>@endif
              <input inputmode="decimal" wire:model.live.debounce.600ms="r.{{ $row['key'] }}.min" placeholder="{{ $row['lo'] !== null ? rtrim(rtrim(number_format($row['lo'], 2, '.', ''), '0'), '.') : __('from') }}">
              <span>—</span>
              <input inputmode="decimal" wire:model.live.debounce.600ms="r.{{ $row['key'] }}.max" placeholder="{{ $row['hi'] !== null ? rtrim(rtrim(number_format($row['hi'], 2, '.', ''), '0'), '.') : __('to') }}">
            </div>
          @endforeach
        @endif
      </div>
    @endforeach
    <button type="button" class="tg-show" x-on:click="sheet = false">{!! trans_choice('Show :count listing|Show :count listings', $listings->total(), ['count' => $listings->total()]) !!}</button>
  </section>
</main>
