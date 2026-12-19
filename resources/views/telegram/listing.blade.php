<x-layouts.telegram :shop="$shop" :title="$listing->t('name')" :back="$shop ? route('tg.shop', $shop) : route('tg.home')">
<main class="tg-main tg-detail">
  @if ($listing->images->isNotEmpty())
    <div class="tg-photos">@foreach ($listing->images as $img)<img src="{{ $img->url() }}" alt="{{ $listing->t('name') }}" loading="lazy">@endforeach</div>
  @elseif ($layout)
    <div class="tg-drawings">
      <figure><x-admin.label-layout :shape="$layout['shape']" :w="$layout['w']" :h="$layout['h']" :across="$layout['across']" :gap="$layout['gap']" :liner-color="$layout['liner']" :face="$layout['face'] ?? null" /><figcaption>{{ $layout['caption'] }}</figcaption></figure>
      @if ($layout['roll'])<figure><x-admin.label-roll :roll="$layout['roll']" :label-h="$layout['h']" /><figcaption>{{ $layout['roll']['caption'] }}</figcaption></figure>@endif
      @if ($layout['seal'] ?? null)<figure><x-admin.seal-design :seal="$layout['seal']" /><figcaption>{{ $layout['seal']['caption'] }}</figcaption></figure>@endif
    </div>
  @elseif ($paper = app(\App\Support\ListingPresenter::class)->paper($listing))
    <div class="tg-drawings"><figure><x-admin.paper-roll :paper="$paper" /><figcaption>{{ $paper['caption'] }}</figcaption></figure></div>
  @elseif ($listing->images->isEmpty() && ($ribbon = app(\App\Support\ListingPresenter::class)->ribbon($listing)))
    <div class="tg-drawings">
      <figure><x-admin.ribbon-3d :ribbon="$ribbon" /></figure>
      <figure><x-admin.ribbon-roll :ribbon="$ribbon" /><figcaption>{{ $ribbon['caption'] }}</figcaption></figure>
    </div>
  @endif

  <div class="tg-cat">{{ $listing->category->t('name') }} · {{ $listing->category->isStock() ? __('Surplus lot') : __('For sale') }}</div>
  <h1>{{ $listing->t('name') }}</h1>
  <div class="tg-price">
    @if ($listing->price_on_request || $listing->price === null){{ __('Price on request') }}
    @else{{ number_format((float) $listing->price, 0, '.', ' ') }} <small>{{ $listing->currency }} / {{ __($listing->unit) }}</small>@endif
  </div>
  <div class="tg-stock">
    <span><b>{{ number_format($listing->quantity, 0, '.', ' ') }}</b> {{ __($listing->unit) }} {{ __('available') }}</span>
    @if ($sold = \App\Support\SellTerms::buyerText($listing->sell_by))<span>{{ $sold }}</span>@endif
  </div>

  <dl class="tg-specs">
    @foreach ($specs as $spec)<div><dt>{{ $spec['label'] }}</dt><dd>@if ($spec['code'] === 'label_color_code' && ($hex = \App\Support\LabelDrawing::hex($spec['value'])))<i class="swatch" style="background:{{ $hex }}"></i>@endif{{ $spec['value'] }}</dd></div>@endforeach
    @if ($listing->fits->isNotEmpty())<div><dt>{{ __('Fits') }}</dt><dd>{{ $listing->fits->map->label()->implode(', ') }}</dd></div>@endif
  </dl>

  @if ($listing->description)<p class="tg-desc">{{ $listing->description }}</p>@endif

  <div class="tg-seller">
    @if ($listing->seller->logoUrl())<img src="{{ $listing->seller->logoUrl() }}" alt="">@endif
    <div><b>{{ $listing->seller->name }}</b><small>✓ {{ __('Verified company') }}@if ($listing->seller->cityName()) · {{ $listing->seller->cityName() }}@endif</small></div>
  </div>

  <section class="tg-quote">
    @if ($listing->in_stock)
      <h2>{{ __('Send a request') }}</h2>
      <livewire:storefront.quote-request-form :listing="$listing" :shop="$shop?->ulid" />
    @else
      <div class="out-of-stock"><b>{{ __('Out of stock') }}</b><p>{{ __('This batch is sold out for now. The seller may restock it; check the seller’s other batches.') }}</p></div>
    @endif
  </section>

  @foreach ($goesWith as $block)
    <section class="tg-related">
      <h2>{{ ! empty($block['parts']) ? $block['title'] : __('Goes well with').': '.$block['title'] }}</h2>
      <div class="tg-grid">
        @foreach ($block['items'] as $item)
          @include('telegram.partials.card', ['listing' => $item, 'presenter' => app(\App\Support\ListingPresenter::class)])
        @endforeach
      </div>
    </section>
  @endforeach
</main>
</x-layouts.telegram>

