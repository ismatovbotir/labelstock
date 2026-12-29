<x-layouts.storefront :title="$listing->t('name')" :seo="\App\Support\Seo::listing($listing, $specs)">
<div class="container">
  <div class="crumb">
    <a href="{{ lroute('home') }}" wire:navigate>{{ __('Home') }}</a><span class="arr">/</span>
    @if ($listing->category->parent)<a href="{{ lroute('catalog.category', $listing->category->parent) }}" wire:navigate>{{ $listing->category->parent->t('name') }}</a><span class="arr">/</span>@endif
    <a href="{{ lroute('catalog.category', $listing->category) }}" wire:navigate>{{ $listing->category->t('name') }}</a><span class="arr">/</span>
    <span>{{ $listing->t('name') }}</span>
  </div>

  <div class="detail">
    <div>
      <div class="title-row">
        <div>
          <h1 class="dt">{{ $listing->t('name') }}</h1>
          <div class="sub">{{ $listing->category->isStock() ? __('Surplus lot') : __('For sale') }} · {{ __('Sold by') }} @if ($listing->seller->logoUrl())<img class="seller-logo" src="{{ $listing->seller->logoUrl() }}" alt="">@endif<b>{{ $listing->seller->name }}</b>@if ($listing->seller->location()) · {{ $listing->seller->location() }}@endif
            <span class="seller-badges"><span class="badge ok">✓ {{ __('Verified company') }}</span>
              @if ($listing->seller->vat_payer !== null)<span @class(['badge', 'vat' => $listing->seller->vat_payer])>{{ $listing->seller->vat_payer ? __('VAT payer') : __('Not a VAT payer') }}</span>@endif</span></div>
        </div>
      </div>

      @if ($listing->images->isNotEmpty())
        <div class="photos" x-data="{ i: 0 }">
          @foreach ($listing->images as $n => $img)
            <img class="photo-main" src="{{ $img->url() }}" alt="{{ $listing->t('name') }}" x-show="i === {{ $n }}" @if ($n) x-cloak loading="lazy" @endif>
          @endforeach
          @if ($listing->images->count() > 1)
            <div class="photo-thumbs">
              @foreach ($listing->images as $n => $img)
                <button type="button" x-on:click="i = {{ $n }}" :class="{ on: i === {{ $n }} }" aria-label="{{ __('Photo :n', ['n' => $n + 1]) }}"><img src="{{ $img->url() }}" alt="" loading="lazy"></button>
              @endforeach
            </div>
          @endif
        </div>
      @endif

      @if ($layout)
        <div @class(['drawings' => $layout['roll']]) style="margin-top:8px">
          <figure style="margin:0">
            <div class="layout-stage" style="height:240px">
              <x-admin.label-layout :shape="$layout['shape']" :w="$layout['w']" :h="$layout['h']" :across="$layout['across']" :gap="$layout['gap']" :liner-color="$layout['liner']" :face="$layout['face'] ?? null" />
            </div>
            <figcaption class="layout-caption">{{ $layout['caption'] }}</figcaption>
          </figure>
          @if ($layout['roll'])
            <figure style="margin:0">
              <div class="layout-stage" style="height:240px"><x-admin.label-roll :roll="$layout['roll']" :label-h="$layout['h']" /></div>
              <figcaption class="layout-caption">{{ $layout['roll']['caption'] }}</figcaption>
            </figure>
          @endif
        </div>
        @if ($layout['seal'] ?? null)
          <figure style="margin:8px 0 0">
            <div class="layout-stage seal-stage"><x-admin.seal-design :seal="$layout['seal']" /></div>
            <figcaption class="layout-caption">{{ $layout['seal']['caption'] }}</figcaption>
          </figure>
        @endif
      @elseif ($listing->images->isEmpty() && ($paper = app(\App\Support\ListingPresenter::class)->paper($listing)))
        <figure style="margin:8px 0 0">
          <div class="layout-stage paper-stage" style="height:300px"><x-admin.paper-roll :paper="$paper" /></div>
          <figcaption class="layout-caption">{{ $paper['caption'] }}</figcaption>
        </figure>
      @elseif ($listing->images->isEmpty() && ($ribbon = app(\App\Support\ListingPresenter::class)->ribbon($listing)))
        <figure style="margin:8px 0 0">
          {{-- 3D roll first (the main picture), then the front and end views with the measurements --}}
          <div class="layout-stage paper-stage" style="height:320px"><x-admin.ribbon-3d :ribbon="$ribbon" /></div>
          <div class="layout-stage paper-stage" style="height:220px;margin-top:8px"><x-admin.ribbon-roll :ribbon="$ribbon" /></div>
          <figcaption class="layout-caption">{{ $ribbon['caption'] }}</figcaption>
        </figure>
      @endif

      @if ($itemBatches->count() > 1)
        <a class="item-link" href="{{ lroute('items.show', $listing->item->slug) }}" wire:navigate>
          <b>{{ __('Same label from other sellers') }}</b>
          <span>{{ trans_choice(':count batch|:count batches', $itemBatches->count(), ['count' => $itemBatches->count()]) }} · {{ trans_choice(':count seller|:count sellers', $itemBatches->pluck('seller_id')->unique()->count(), ['count' => $itemBatches->pluck('seller_id')->unique()->count()]) }} · {{ __('compare') }} →</span>
        </a>
      @endif

      <table class="spec-table">
        <caption>{{ __('Specifications') }}</caption>
        @foreach ($specs as $spec)
          <tr><td>{{ $spec['label'] }}</td><td>
            @if ($spec['code'] === 'label_color_code' && ($hex = \App\Support\LabelDrawing::hex($spec['value'])))<i class="swatch" style="background:{{ $hex }}"></i>@endif
            {{ $spec['value'] }}
          </td></tr>
        @endforeach
        @if ($listing->fits->isNotEmpty())
          {{-- A spare part: the device models the LabelStock team confirmed it fits. --}}
          <tr><td>{{ __('Fits') }}</td><td class="fits">
            @foreach ($listing->fits as $fit)<a href="{{ lroute('catalog.category', $fit->category).'?'.http_build_query(['q' => $fit->model]) }}" wire:navigate>{{ $fit->label() }}</a>@endforeach
          </td></tr>
        @endif
      </table>

      <table class="spec-table">
        <caption>{{ $listing->category->isStock() ? __('Stock & price') : __('Quantity & price') }}</caption>
        @if ($listing->class_code)<tr><td>{{ __('Class code (MXIK)') }}</td><td class="mono">{{ $listing->class_code }}</td></tr>@endif
        @if ($listing->package_code)<tr><td>{{ __('Package code') }}</td><td class="mono">{{ $listing->package_code }}</td></tr>@endif
        <tr><td>{{ __('Quantity') }}</td><td>{{ number_format($listing->quantity, 0, '.', ' ') }} {{ __($listing->unit) }}</td></tr>
        @if ($sold = \App\Support\SellTerms::buyerText($listing))<tr><td>{{ __('Sold') }}</td><td><b>{{ $sold }}</b></td></tr>@endif
        @if ($listing->pcs_per_roll)<tr><td>{{ __('Pieces per roll') }}</td><td>{{ number_format($listing->pcs_per_roll, 0, '.', ' ') }}</td></tr>@endif
        @if ($listing->rolls_per_box)<tr><td>{{ \App\Support\SupplyForm::listingIsFanfold($listing) ? __('Stacks per box') : __('Rolls per box') }}</td><td>{{ number_format($listing->rolls_per_box, 0, '.', ' ') }}</td></tr>@endif
        @if ($listing->pcs_per_box)<tr><td>{{ __('Pieces per box') }}</td><td>{{ number_format($listing->pcs_per_box, 0, '.', ' ') }}</td></tr>@endif
        @if ($listing->boxes_per_carton)<tr><td>{{ __('Boxes per carton') }}</td><td>{{ number_format($listing->boxes_per_carton, 0, '.', ' ') }}</td></tr>@endif
      </table>

      @if ($listing->description)
        <div class="desc"><h3>{{ __('Notes for buyers') }}</h3><p>{{ $listing->description }}</p></div>
      @endif
    </div>

    <aside class="buybox">
      <div class="card">
        <div class="eyebrow">{{ __('Price') }}</div>
        <div class="bb-price" style="margin:6px 0 4px">
          @if ($listing->price_on_request)
            {{ __('On request') }}
          @else
            {{ \App\Support\Packing::money((float) $listing->price, $listing->currency) }} <small>{{ $listing->currency }} / {{ __('unit.'.$listing->unit) }}</small>
          @endif
        </div>
        @php $table = $listing->priceTable(); $others = collect($table['units'])->except($listing->unit); @endphp
        @if ($others->isNotEmpty() || $table['batch'])
          <ul class="bb-prices">
            @foreach ($others as $u => $row)
              <li><span>{{ __('1 :unit', ['unit' => __('unit.'.$u)]) }}</span>
                <b class="mono">{{ $row['own'] ? '' : '≈ ' }}{{ \App\Support\Packing::money($row['price'], $listing->currency) }} {{ $listing->currency }}</b></li>
            @endforeach
            @if ($table['batch'])
              <li class="total"><span>{{ __('Whole batch') }}</span><b class="mono">{{ \App\Support\Packing::money($table['batch'], $listing->currency) }} {{ $listing->currency }}</b></li>
            @endif
          </ul>
          @if ($others->contains(fn ($r) => ! $r['own']))<small class="hint">{{ __('≈ worked out from the packing; ask the seller for the exact price.') }}</small>@endif
        @endif
        @if ($listing->in_stock)
          <div class="bb-line"><span class="k">{{ __('Available') }}</span><span class="v">{{ number_format($listing->quantity, 0, '.', ' ') }} {{ __($listing->unit) }}</span></div>

          <livewire:storefront.quote-request-form :listing="$listing" />
        @else
          <div class="out-of-stock">
            <b>{{ __('Out of stock') }}</b>
            <p>{{ __('This batch is sold out for now. The seller may restock it; check the seller’s other batches.') }}</p>
          </div>
        @endif
      </div>
    </aside>
  </div>

  @foreach ($goesWith as $block)
    <section class="related goes-with">
      <div class="section-head"><h2>{{ ! empty($block['parts']) ? $block['title'] : __('Goes well with').': '.$block['title'] }}</h2>
        <a href="{{ $block['url'] }}" wire:navigate>{{ __('See all') }} →</a></div>
      <div class="results-grid">
        @foreach ($block['items'] as $item)
          @include('storefront.partials.listing-card', ['listing' => $item, 'presenter' => app(\App\Support\ListingPresenter::class)])
        @endforeach
      </div>
    </section>
  @endforeach

  @if ($related->isNotEmpty())
    <section class="related">
      <div class="section-head"><h2>{{ __('More in :category', ['category' => $listing->category->t('name')]) }}</h2>
        <a href="{{ lroute('catalog.category', $listing->category) }}" wire:navigate>{{ __('See all') }} →</a></div>
      <div class="results-grid">
        @foreach ($related as $item)
          @include('storefront.partials.listing-card', ['listing' => $item, 'presenter' => app(\App\Support\ListingPresenter::class)])
        @endforeach
      </div>
    </section>
  @endif
</div>

{{-- Scanned the QR code on a box label (/batch/{ulid} → ?feedback=1&box=N): the feedback form opens by itself. --}}
@if (request()->boolean('feedback'))
  @php $fbBox = max(0, (int) request()->query('box')) ?: null; @endphp
  <dialog class="fb-modal" x-data x-init="$el.showModal()" aria-labelledby="fb-title">
    <div class="fb-modal-head">
      <div><div class="eyebrow">{{ __('Batch') }} № {{ \App\Support\BoxLabels::batchNumber($listing) }}@if ($fbBox) · {{ __('Box') }} {{ $fbBox }}@endif</div>
        <h2 id="fb-title">{{ __('Leave feedback about this batch') }}</h2></div>
      <form method="dialog"><button class="fb-x" aria-label="{{ __('Close') }}" title="{{ __('Close') }}">×</button></form>
    </div>
    <p class="fb-name">{{ $listing->t('name') }}</p>
    <livewire:storefront.batch-feedback-form :listing="$listing" :box="$fbBox" />
  </dialog>
@endif
</x-layouts.storefront>

