{{-- One listing card in the Telegram web app. Needs $listing, $presenter, $shop (or null). --}}
      @php
        $layout = $listing->images->isEmpty() ? $presenter->layout($listing) : null;
        $paper = $listing->images->isEmpty() && ! $layout ? $presenter->paper($listing) : null;
        $ribbon = $listing->images->isEmpty() && ! $layout && ! $paper ? $presenter->ribbon($listing) : null;
        $url = route('tg.listing', ['slug' => $listing->slug] + ($shop ? ['shop' => $shop->ulid] : []));
      @endphp
      <a class="tg-card {{ $listing->in_stock ? '' : 'is-out' }}" href="{{ $url }}" wire:navigate wire:key="tgc-{{ $listing->id }}">
        <div class="tg-thumb">
          @if ($listing->images->isNotEmpty())<img src="{{ $listing->images->first()->url() }}" alt="" loading="lazy">
          @elseif ($layout)<x-admin.label-layout :shape="$layout['shape']" :w="$layout['w']" :h="$layout['h']" :across="$layout['across']" :gap="$layout['gap']" :liner-color="$layout['liner']" :face="$layout['face'] ?? null" :dims="false" />
          @elseif ($paper)<x-admin.paper-roll :paper="$paper" dims="compact" />
          @elseif ($ribbon)<x-admin.ribbon-3d :ribbon="$ribbon" />
          @else<span class="roll"></span>@endif
          @unless ($listing->in_stock)<em>{{ __('Out of stock') }}</em>@endunless
        </div>
        <div class="tg-card-body">
          <b>{{ $listing->t('name') }}</b>
          <span class="q">{{ number_format($listing->quantity, 0, '.', ' ') }} {{ __($listing->unit) }}@unless ($shop) · {{ $listing->seller->name }}@endunless</span>
          <span class="p">@if ($listing->price_on_request || $listing->price === null){{ __('Send request') }}@else{{ number_format((float) $listing->price, 0, '.', ' ') }} <small>{{ $listing->currency }}</small>@endif</span>
        </div>
      </a>
