<x-layouts.storefront :seo="\App\Support\Seo::home()">
{{-- 1 · Hero slides: slide 1 = the promise + search and the spec finder; then the super admin's banners (brands, sellers,
     promos), as big as the hero. Fades every 7 s, pauses on hover/focus, still with reduced motion; without JS only slide 1. --}}
@php $slides = 1 + $banners->count(); @endphp
<section class="hx">
  <div class="hx-slides" @if ($slides > 1) role="region" aria-roledescription="carousel" aria-label="{{ __('Featured') }}"
    x-data="{ i: 0, n: {{ $slides }}, paused: false,
      go(k) { this.i = (k + this.n) % this.n },
      init() { if (matchMedia('(prefers-reduced-motion: reduce)').matches) return; setInterval(() => { if (! this.paused && ! document.hidden) this.go(this.i + 1) }, 7000) } }"
    x-on:mouseenter="paused = true" x-on:mouseleave="paused = false" x-on:focusin="paused = true" x-on:focusout="paused = false" @endif>
  <div class="hx-slide on" @if ($slides > 1) x-bind:class="{ on: i === 0 }" x-bind:inert="i !== 0" aria-roledescription="slide" aria-label="1 / {{ $slides }}" @endif>
  <div class="container hx-grid">
    <div class="hx-copy">
      <div class="eyebrow">{{ __('Surplus · overstock · end of run') }}</div>
      <h1>{!! __('Surplus labels, <em>cheaper than a new print run</em>.') !!}</h1>
      <p class="lede">{{ __('Producers, resellers and companies that bought more labels than they need list their extra rolls here. Filter by size, core and material, see the exact layout, and ask the seller for a price.') }}</p>
      <form class="hero-search" method="GET" action="{{ lroute('catalog') }}" role="search">
        <input type="search" name="q" placeholder="{{ __('58×40, termo, 76 mm…') }}" aria-label="{{ __('Search') }}">
        <button class="btn btn-primary" type="submit">{{ __('Find stock') }}</button>
      </form>
      <ul class="hx-trust">
        <li><b>{{ __('Free') }}</b> {{ __('to list labels and thermal paper') }}</li>
        <li><b>{{ __('INN') }}</b> {{ __('every company checked before it goes live') }}</li>
        <li><b>Telegram</b> {{ __('requests reach the seller in seconds') }}</li>
      </ul>
    </div>

    <div class="finder" aria-label="{{ __('Find by spec') }}">
      <div class="finder-head">
        <span>{{ __('Find by spec') }}</span>
        <span class="mono">{{ trans_choice(':count live batch|:count live batches', $stats['listings'], ['count' => $stats['listings']]) }}</span>
      </div>
      @if ($finder)
        <div class="finder-tabs">
          @foreach ($finder as $i => $tab)
            <input type="radio" name="finder" id="ft-{{ $tab['key'] }}" @checked($i === 0)>
            <label for="ft-{{ $tab['key'] }}">{{ $tab['label'] }}</label>
          @endforeach
          @foreach ($finder as $tab)
            <div class="finder-panel">
              @foreach ($tab['chips'] as $chip)
                <a class="spec-chip" href="{{ $chip['url'] }}" wire:navigate>{{ $chip['label'] }}<i>{{ $chip['count'] }}</i></a>
              @endforeach
            </div>
          @endforeach
        </div>
      @endif
      <div class="finder-cats">
        @foreach ($categories->where('count', '>', 0) as $item)
          <a href="{{ lroute('catalog.category', $item['category']) }}" wire:navigate><x-cat-icon :slug="$item['category']->slug" /> {{ $item['category']->t('name') }} <i>{{ $item['count'] }}</i></a>
        @endforeach
      </div>
      <p class="finder-note">{{ __('Only sizes and specs that are in stock right now. A click opens the filtered catalog.') }}</p>
    </div>
  </div>
  </div>
  @foreach ($banners as $n => $banner)
    @php $pal = $banner->palette(); @endphp
    <div class="hx-slide hx-bnr" inert x-bind:class="{ on: i === {{ $n + 1 }} }" x-bind:inert="i !== {{ $n + 1 }}"
      style="--bn-bg: {{ $pal['bg'] }}; --bn-fg: {{ $pal['fg'] }}; --bn-ac: {{ $pal['accent'] }};"
      aria-roledescription="slide" aria-label="{{ $n + 2 }} / {{ $slides }}">
      <div class="container"><x-banner :banner="$banner" hero /></div>
    </div>
  @endforeach
  @if ($slides > 1)
    <div class="hx-nav">
      <button type="button" class="hx-arrow" x-on:click="go(i - 1)" aria-label="{{ __('Previous') }}">‹</button>
      @for ($k = 0; $k < $slides; $k++)
        <button type="button" class="hx-dot" x-bind:class="{ on: i === {{ $k }} }" x-on:click="go({{ $k }})" aria-label="{{ $k + 1 }} / {{ $slides }}"></button>
      @endfor
      <button type="button" class="hx-arrow" x-on:click="go(i + 1)" aria-label="{{ __('Next') }}">›</button>
    </div>
  @endif
  </div>

  {{-- 2 · The signature: a roll unwinding a strip of labels, each one a batch that was just listed. --}}
  @if ($heroRows->isNotEmpty())
    <div class="belt" aria-label="{{ __('Just listed') }}">
      <div class="container belt-head">
        <span class="live">{{ __('Just listed') }}</span>
        <a href="{{ lroute('catalog') }}" wire:navigate>{{ __('See everything') }} →</a>
      </div>
      <div class="belt-track">
        <div class="belt-roll" aria-hidden="true"></div>
        <div class="belt-liner">
          <div class="belt-run">
            @foreach ([false, true] as $copy)
              @foreach ($heroRows as $row)
                @php
                  // Big line = what tells batches apart: the name without its category prefix ("Label", "Thermal paper"),
                  // plus the next part when that alone has no number (Receipt → Receipt · 57 mm).
                  $parts = explode(' · ', $row->t('name'));
                  $prefix = $row->category->t('listing_prefix') ?: $row->category->t('name');
                  $first = trim(\Illuminate\Support\Str::startsWith($parts[0], $prefix) ? mb_substr($parts[0], mb_strlen($prefix)) : $parts[0]) ?: $parts[0];
                  $rest = array_slice($parts, 1);
                  $big = preg_match('/\d/', $first) || ! $rest ? $first : $first.' · '.array_shift($rest);
                @endphp
                <a class="tag" href="{{ lroute('listings.show', $row->slug) }}" wire:navigate @if ($copy) aria-hidden="true" tabindex="-1" @endif>
                  <span class="tag-cat">{{ $row->category->t('name') }}</span>
                  <span class="tag-big">{{ $big }}</span>
                  <span class="tag-sub">{{ implode(' · ', array_slice($rest, 0, 2)) }}</span>
                  <span class="tag-foot">
                    <span>{{ number_format($row->quantity, 0, '.', ' ') }} {{ __($row->unit) }}</span>
                    @if ((float) $row->price > 0)<b>{{ number_format((float) $row->price, 0, '.', ' ') }} <small>{{ $row->currency }}</small></b>@else<b class="ask">{{ __('Request') }}</b>@endif
                  </span>
                </a>
              @endforeach
            @endforeach
          </div>
        </div>
      </div>
    </div>
  @endif
</section>

{{-- 3 · Categories --}}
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

{{-- 4 · Fresh stock --}}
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

{{-- 5 · Why surplus: the buyer's decision, side by side. --}}
<section class="section why">
  <div class="container">
    <div class="section-head"><h2>{{ __('Why buy surplus?') }}</h2></div>
    <div class="why-grid">
      <div class="why-col">
        <div class="why-title">{{ __('A new print run') }}</div>
        <dl>
          <dt>{{ __('Quantity') }}</dt><dd>{{ __('The printer\'s minimum run, often far more than you need') }}</dd>
          <dt>{{ __('When') }}</dt><dd>{{ __('After plates, printing and finishing') }}</dd>
          <dt>{{ __('Price') }}</dt><dd>{{ __('Setup and plates are paid on every new run') }}</dd>
          <dt>{{ __('Leftovers') }}</dt><dd>{{ __('Extra rolls wait in a warehouse') }}</dd>
        </dl>
      </div>
      <div class="why-col good">
        <div class="why-title">{{ __('Surplus on LabelStock') }}</div>
        <dl>
          <dt>{{ __('Quantity') }}</dt><dd>{{ __('Any amount the seller has, even one roll') }}</dd>
          <dt>{{ __('When') }}</dt><dd>{{ __('Already made, in a warehouse in Uzbekistan') }}</dd>
          <dt>{{ __('Price') }}</dt><dd>{{ __('Sellers want the space back, so the price is usually lower') }}</dd>
          <dt>{{ __('Leftovers') }}</dt><dd>{{ __('Labels get used instead of thrown away') }}</dd>
        </dl>
      </div>
      <div class="why-tip">
        <div class="eyebrow">{{ __('Good to know') }}</div>
        <p>{{ __('Surplus works best for plain and standard labels: direct thermal and thermal transfer rolls, common sizes like 58×40 or 100×150, standard cores. Check the drawing: every batch is drawn to scale, with labels across, gap and winding.') }}</p>
      </div>
    </div>
  </div>
</section>

{{-- 5b · Everything LabelStock does, for buyers and for sellers (nothing from the admin side). --}}
@php
  $months = (int) config('labelstock.subscription.trial_months');
  $features = [
    'buyers' => [__('For buyers'), [
      [__('Drawn to scale'), __('Every label batch is drawn: labels across, gap, liner and the roll with its core and winding. Thermal paper shows black marks, notches and perforation.')],
      [__('Filters by real specs'), __('Size, core, material, adhesive, liner, winding and finishing: search the way labels are ordered.')],
      [__('One label, every seller'), __('The same label from different sellers is gathered on one page, so you compare batches and prices side by side.')],
      [__('Prices you can compare'), __('Price per label, roll or box and for the whole batch; worked-out prices are marked ≈.')],
      [__('Checked companies'), __('Every seller is checked by INN; VAT payers carry a badge; MXIK and package codes help with the electronic invoice.')],
      [__('Catalog inside Telegram'), __('Open the LabelStock bot: the whole catalog and the request form work right in Telegram.')],
      [__('Goes well with'), __('Looking at thermal transfer labels? We show matching ribbons and printers.')],
      [__('Label know-how'), __('Guides on cores, liners, ribbons, printer DPI and real cases, written for buyers.')],
      [__('Four languages'), __('Uzbek, Russian, English and Chinese: every page and every listing name.')],
    ]],
    'sellers' => [__('For sellers'), [
      [__('Sell without a password'), __('“Sell labels”: describe the rolls, enter your INN and phone. The company name comes from the tax register.')],
      [__('Free to list'), __('Labels and thermal paper are always free. Other categories: :months months free from your first approved listing.', ['months' => $months])],
      [__('A form made for labels'), __('Pick the shape and size; the name, page and drawings are made for you, and prices for other units are suggested.')],
      [__('Requests in Telegram'), __('Each buyer request arrives in the bot as a lead with status buttons, and a reminder if it stays open.')],
      [__('Prolong in one tap'), __('Label batches stay live for a month; 3 days before the end the bot reminds you with a Prolong button.')],
      [__('Quick stock edits'), __('Change quantity, price or stock status right in the list, without a new review.')],
      [__('Your own shop bot'), __('Connect your own Telegram bot: it opens a shop with only your products.')],
      [__('Ready for ESF'), __('Add MXIK (IKPU) and package codes once per batch; buyers see them before they ask.')],
      [__('Box labels for your Stock'), __('Print a 58 × 40 mm label for every box of a batch: batch number, box N of M, what the box holds and a QR code to the batch page. Print or download as PDF.')],
    ]],
  ];
@endphp
<section class="section feats">
  <div class="container">
    <div class="section-head"><div><h2>{{ __('Everything in LabelStock') }}</h2><p>{{ __('Built only for labels and the things around them.') }}</p></div></div>
    <div class="feat-tabs">
      @foreach ($features as $key => [$label, $items])
        <input type="radio" name="feats" id="feat-{{ $key }}" @checked($loop->first)>
        <label for="feat-{{ $key }}">{{ $label }}</label>
      @endforeach
      @foreach ($features as $key => [$label, $items])
        <div class="feat-grid">
          @foreach ($items as $n => [$title, $text])
            <div class="feat"><span class="feat-n">{{ str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT) }}</span><h3>{{ $title }}</h3><p>{{ $text }}</p></div>
          @endforeach
        </div>
      @endforeach
    </div>
    <div class="feat-next">
      <span class="eyebrow">{{ __('Coming next') }}</span>
      <span>{{ __('Pre-printed and two-colour labels (scale labels with bars and frames)') }}</span>
      <span>{{ __('Online payment for subscriptions: Click and Payme') }}</span>
    </div>
  </div>
</section>

{{-- 6 · How it works, for both sides --}}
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

{{-- 7 · Know-how: the guides and cases from News --}}
@if ($articles->isNotEmpty())
<section class="section">
  <div class="container">
    <div class="section-head"><h2>{{ __('Label know-how') }}</h2><a href="{{ lroute('news.index') }}" wire:navigate>{{ __('All articles') }} →</a></div>
    <div class="know-grid">
      @foreach ($articles as $article)
        <a class="know-card" href="{{ lroute('news.show', $article->slug) }}" wire:navigate>
          <div class="know-pic">@if ($article->imageUrl())<img src="{{ $article->imageUrl() }}" alt="" loading="lazy" onerror="this.remove()">@else<span aria-hidden="true">{{ mb_substr($article->t('title'), 0, 1) }}</span>@endif</div>
          <div class="know-body">
            <time class="mono" datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->translatedFormat('j M Y') }}</time>
            <h3>{{ $article->t('title') }}</h3>
            <p>{{ \Illuminate\Support\Str::limit($article->summary(), 140) }}</p>
          </div>
        </a>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- 8 · Questions --}}
<section class="section faq">
  <div class="container faq-grid">
    <div>
      <h2>{{ __('Questions, answered') }}</h2>
      <p class="muted">{{ __('Something else? Write to us: the contacts are at the bottom of the page.') }}</p>
    </div>
    <div class="faq-list">
      @foreach (\App\Support\HomeFaq::items() as $i => $faq)
        <details @if ($i === 0) open @endif><summary>{{ $faq['q'] }}</summary><p>{{ $faq['a'] }}</p></details>
      @endforeach
    </div>
  </div>
</section>

{{-- 9 · Call to action --}}
<section class="cta-band">
  <div class="container">
    <div><h2>{{ __('Have extra label stock in the warehouse?') }}</h2><p>{{ __('Producer, dealer or a business that bought too many: list it in minutes. Labels are free; other categories are free for 3 months.') }}</p></div>
    <div class="cta-actions">
      <a class="btn btn-dark" href="{{ lroute('sell') }}" wire:navigate>{{ __('Sell labels') }} →</a>
      <a class="btn btn-line-dark" href="{{ route('register') }}">{{ __('Register your company') }}</a>
    </div>
  </div>
</section>
</x-layouts.storefront>
