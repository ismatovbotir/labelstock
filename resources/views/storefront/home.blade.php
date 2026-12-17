<x-layouts.storefront :seo="\App\Support\Seo::home()">
<section class="hero">
  <div class="container">
    <div class="hero-copy">
      <div class="eyebrow">{{ __('Surplus · overstock · end of run') }}</div>
      <h1>{!! __('Surplus labels, <em>cheaper than a new print run</em>.') !!}</h1>
      <p class="lede">{{ __('Producers, resellers and companies that bought more labels than they need list their extra rolls here. Filter by size, core and material, see the exact layout, and ask the seller for a price.') }}</p>
      <form class="hero-search" method="GET" action="{{ lroute('catalog') }}" role="search">
        <input type="search" name="q" placeholder="{{ __('58×40, termo, 76 mm…') }}" aria-label="{{ __('Search') }}">
        <button class="btn btn-primary" type="submit">{{ __('Find stock') }}</button>
      </form>
      <div class="hero-stats">
        <div><div class="n">{{ number_format($stats['listings'], 0, '.', ' ') }}</div><div class="l">{{ __('live listings') }}</div></div>
        <div><div class="n">{{ $stats['sellers'] }}</div><div class="l">{{ __('verified sellers') }}</div></div>
        <div><div class="n">{{ $stats['categories'] }}</div><div class="l">{{ __('categories') }}</div></div>
      </div>
    </div>

    <div class="hero-card" aria-label="{{ __('Just listed') }}">
      <div class="bar"><i></i><i></i><i></i><span class="t">{{ __('Just listed') }}</span></div>
      <div class="inner">
        @forelse ($heroRows as $row)
          @php $layout = $row->images->isEmpty() ? $presenter->layout($row) : null; $paper = $row->images->isEmpty() && ! $layout ? $presenter->paper($row) : null; @endphp
          <a class="mini-row" href="{{ lroute('listings.show', $row->slug) }}" wire:navigate>
            <div class="ic">
              @if ($row->images->isNotEmpty())<img src="{{ $row->images->first()->url() }}" alt="">
              @elseif ($layout)<x-admin.label-layout :shape="$layout['shape']" :w="$layout['w']" :h="$layout['h']" :across="1" :gap="0" :liner="false" :dims="false" :face="$layout['face'] ?? null" />
              @elseif ($paper)<x-admin.paper-roll :paper="$paper" :dims="false" />
              @else<span class="roll"></span>@endif
            </div>
            <div><div class="nm">{{ $row->t('name') }}</div><div class="sp">{{ number_format($row->quantity, 0, '.', ' ') }} {{ __($row->unit) }} · {{ $row->seller->city ?? $row->seller->name }}</div></div>
            <div class="pr">@if ($row->price_on_request || $row->price === null)<span class="q">{{ __('Request') }}</span>@else{{ number_format((float) $row->price, 0, '.', ' ') }}<small>{{ $row->currency }}</small>@endif</div>
          </a>
        @empty
          <div class="mini-empty">{{ __('The first listings are on their way.') }}</div>
        @endforelse
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head"><h2>{{ __('Browse by category') }}</h2><a href="{{ lroute('catalog') }}" wire:navigate>{{ __('All listings') }} →</a></div>
    @php
      $lead = ['labels' => __('Surplus rolls by size, core, material and liner. Free to list.'), 'thermal-paper' => __('Receipt rolls, price tags and hang tags by width, density and color. Free to list.')];
      [$featured, $rest] = $categories->partition(fn ($item) => isset($lead[$item['category']->slug]));
    @endphp
    <div class="cat-featured">
      @foreach ($featured as $item)
        @php $cat = $item['category']; @endphp
        <a class="cat-tile primary" href="{{ lroute('catalog.category', $cat) }}" wire:navigate>
          <div class="ic"><x-cat-icon :slug="$cat->slug" /></div>
          <h3>{{ $cat->t('name') }}</h3>
          <p>{{ $lead[$cat->slug] }}</p>
          <div class="ct">{{ trans_choice(':count listing|:count listings', $item['count'], ['count' => $item['count']]) }} <span class="arrow">→</span></div>
        </a>
      @endforeach
    </div>
    <div class="cat-grid">
      @foreach ($rest as $item)
        @php $cat = $item['category']; @endphp
        <a class="cat-tile" href="{{ lroute('catalog.category', $cat) }}" wire:navigate>
          <div class="ic"><x-cat-icon :slug="$cat->slug" /></div>
          <h3>{{ $cat->t('name') }}</h3>
          <div class="ct">{{ trans_choice(':count listing|:count listings', $item['count'], ['count' => $item['count']]) }} <span class="arrow">→</span></div>
        </a>
      @endforeach
    </div>
  </div>
</section>

@if ($latest->isNotEmpty())
<section class="section section-tight">
  <div class="container">
    <div class="section-head"><h2>{{ __('Fresh stock') }}</h2><a href="{{ lroute('catalog') }}" wire:navigate>{{ __('See everything') }} →</a></div>
    <div class="results-grid">
      @foreach ($latest as $listing)
        @include('storefront.partials.listing-card', ['listing' => $listing])
      @endforeach
    </div>
  </div>
</section>
@endif

<section class="value">
  <div class="container">
    <div class="value-card">
      <div class="eyebrow">{{ __('For buyers') }}</div>
      <h3>{{ __('Find the exact roll') }}</h3>
      <div class="step"><span class="num">01</span><div><b>{{ __('Filter by spec') }}</b><p>{{ __('Size, core, material, liner, winding: the filters follow how labels are actually specified.') }}</p></div></div>
      <div class="step"><span class="num">02</span><div><b>{{ __('See the layout') }}</b><p>{{ __('Every label batch is drawn to scale: labels across, gap, liner width, and the roll from the side.') }}</p></div></div>
      <div class="step"><span class="num">03</span><div><b>{{ __('Send a request') }}</b><p>{{ __('No checkout and no middleman. The seller calls you back, often the same day.') }}</p></div></div>
    </div>
    <div class="value-card sell">
      <div class="eyebrow">{{ __('For anyone with extra labels') }}</div>
      <h3>{{ __('Turn surplus into cash') }}</h3>
      <div class="step"><span class="num">01</span><div><b>{{ __('Register with your INN') }}</b><p>{{ __('We check every company before its listings go live.') }}</p></div></div>
      <div class="step"><span class="num">02</span><div><b>{{ __('List labels for free') }}</b><p>{{ __('Fill in the spec; the name, page and drawings are generated for you.') }}</p></div></div>
      <div class="step"><span class="num">03</span><div><b>{{ __('Get requests in Telegram') }}</b><p>{{ __('Quote requests arrive in the LabelStock bot, with buttons to track each lead.') }}</p></div></div>
    </div>
  </div>
</section>

<section class="cta-band">
  <div class="container">
    <div><h2>{{ __('Have extra label stock in the warehouse?') }}</h2><p>{{ __('Producer, dealer or a business that bought too many: list it in minutes. Labels are free; other categories have a free first month.') }}</p></div>
    <a class="btn btn-dark" href="{{ route('register') }}">{{ __('Register your company') }} →</a>
  </div>
</section>
</x-layouts.storefront>
