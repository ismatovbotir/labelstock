{{-- One card for an item sold in several batches (labels): its drawing, item specs, cheapest price, batches and sellers. --}}
@php
  $item = $listing->item;
  $drawing = $presenter->itemDrawing($item);
  $specs = $presenter->itemSpecs($item)->take(3);
  $url = lroute('items.show', $item->slug);
  $live = $batches->where('in_stock', true);
  $sellers = $batches->pluck('seller')->unique('id');
  // Cheapest price in the most common unit (rolls and labels are not compared).
  $unit = $batches->countBy('unit')->sortDesc()->keys()->first();
  $cheapest = $batches->where('unit', $unit)->whereNotNull('price')->sortBy('price')->first();
  $stock = $live->where('unit', $unit)->sum('quantity');
@endphp
<article @class(['listing', 'item-card', 'is-out' => $live->isEmpty()]) wire:key="item-card-{{ $item->id }}">
  <a class="listing-thumb" href="{{ $url }}" tabindex="-1" aria-hidden="true">
    <div class="swatch"></div>
    <div class="listing-flags">
      @if ($live->isEmpty())<span class="badge badge-line">{{ __('Out of stock') }}</span>@else<span class="badge badge-accent">{{ trans_choice(':count batch|:count batches', $batches->count(), ['count' => $batches->count()]) }}</span>@endif
    </div>
    @if ($drawing)
      <div class="thumb-drawing">
        <x-admin.label-layout :shape="$drawing['shape']" :w="$drawing['w']" :h="$drawing['h']" :across="1" :gap="0" :liner-color="$drawing['liner']" :face="$drawing['face'] ?? null" :dims="false" />
      </div>
    @else
      <div class="roll"></div>
    @endif
  </a>
  <div class="listing-body">
    <div class="listing-cat">{{ $listing->category->t('name') }}</div>
    <h3 class="listing-title"><a href="{{ $url }}" wire:navigate>{{ $item->t('name') }}</a></h3>
    <div class="spec-grid">
      @foreach ($specs as $spec)
        <div><div class="k">{{ $spec['label'] }}</div><div class="v">{{ $spec['value'] }}</div></div>
      @endforeach
      <div><div class="k">{{ __('Available') }}</div><div class="v">{{ number_format($stock, 0, '.', ' ') }} {{ __($unit) }}</div></div>
    </div>
    <div class="listing-foot">
      @if ($cheapest)
        <div class="price"><small class="from">{{ __('from') }}</small> {{ \App\Support\Packing::money((float) $cheapest->price, $cheapest->currency) }} <span class="cur">{{ $cheapest->currency }}</span>
          <small>{{ __('per :unit', ['unit' => __('unit.'.$unit)]) }}</small></div>
      @else
        <div class="price quote">{{ __('Send request') }}</div>
      @endif
      <div class="seller-stack" title="{{ trans_choice(':count seller|:count sellers', $sellers->count(), ['count' => $sellers->count()]) }}">
        @foreach ($sellers->take(3) as $s)
          @if ($s->logoUrl())<img src="{{ $s->logoUrl() }}" alt="{{ $s->name }}">@else<span class="av">{{ mb_strtoupper(collect(preg_split('/\s+/', trim($s->name)))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('')) }}</span>@endif
        @endforeach
        @if ($sellers->count() > 3)<span class="av more">+{{ $sellers->count() - 3 }}</span>@endif
      </div>
    </div>
    <div class="item-card-meta">{{ trans_choice(':count seller|:count sellers', $sellers->count(), ['count' => $sellers->count()]) }} · {{ trans_choice(':count batch|:count batches', $batches->count(), ['count' => $batches->count()]) }} →</div>
  </div>
</article>
