{{-- One catalog card. Labels show their own drawing; other items their gallery photo. --}}
@php
  $layout = $listing->images->isEmpty() ? $presenter->layout($listing) : null;
  $paper = $listing->images->isEmpty() && ! $layout ? $presenter->paper($listing) : null;
  $ribbon = $listing->images->isEmpty() && ! $layout && ! $paper ? $presenter->ribbon($listing) : null;
  $specs = $presenter->cardSpecs($listing);
  $url = lroute('listings.show', $listing->slug);
  $initials = mb_strtoupper(collect(preg_split('/\s+/', trim($listing->seller->name)))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode(''));
@endphp
<article @class(['listing', 'is-out' => ! $listing->in_stock]) wire:key="card-{{ $listing->id }}">
  <a class="listing-thumb" href="{{ $url }}" tabindex="-1" aria-hidden="true">
    <div class="swatch"></div>
    <div class="listing-flags">
      @if (! $listing->in_stock)
        <span class="badge badge-line">{{ __('Out of stock') }}</span>
      @elseif ($listing->category->isStock())
        <span class="badge badge-accent">{{ __('Surplus lot') }}</span>
      @endif
    </div>
    @if ($listing->images->isNotEmpty())
      <img class="thumb-photo" src="{{ $listing->images->first()->url() }}" alt="" loading="lazy">
    @elseif ($layout)
      <div class="thumb-drawing">
        <x-admin.label-layout :shape="$layout['shape']" :w="$layout['w']" :h="$layout['h']" :across="$layout['across']" :gap="$layout['gap']" :liner-color="$layout['liner']" :face="$layout['face'] ?? null" :dims="false" />
      </div>
    @elseif ($paper)
      <div class="thumb-drawing"><x-admin.paper-roll :paper="$paper" dims="compact" /></div>
    @elseif ($ribbon)
      <div class="thumb-drawing"><x-admin.ribbon-3d :ribbon="$ribbon" /></div>
    @else
      <div class="roll"></div>
    @endif
  </a>
  <div class="listing-body">
    <div class="listing-cat">{{ $listing->category->t('name') }}</div>
    <h3 class="listing-title"><a href="{{ $url }}" wire:navigate>{{ $listing->t('name') }}</a></h3>
    <div class="spec-grid">
      @foreach ($specs as $spec)
        <div><div class="k">{{ $spec['label'] }}</div><div class="v">{{ $spec['value'] }}</div></div>
      @endforeach
      <div><div class="k">{{ __('Available') }}</div><div class="v">{{ number_format($listing->quantity, 0, '.', ' ') }} {{ __($listing->unit) }}</div></div>
    </div>
    <div class="listing-foot">
      @if ($listing->price_on_request || $listing->price === null)
        <div class="price quote">{{ __('Send request') }}</div>
      @else
        <div class="price">{{ \App\Support\Packing::money((float) $listing->price, $listing->currency) }} <span class="cur">{{ $listing->currency }}</span>
          <small>{{ __('per :unit', ['unit' => __('unit.'.$listing->unit)]) }}</small></div>
      @endif
      <div class="seller-mini" title="{{ $listing->seller->name }}">
        @if ($listing->seller->logoUrl())<img src="{{ $listing->seller->logoUrl() }}" alt="{{ $listing->seller->name }}">@else<span class="av">{{ $initials }}</span>@endif
      </div>
    </div>
  </div>
</article>
