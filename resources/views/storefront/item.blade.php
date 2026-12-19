<x-layouts.storefront :title="$item->t('name')" :seo="\App\Support\Seo::item($item, $specs, $batches)">
<div class="container">
  <div class="crumb">
    <a href="{{ lroute('home') }}" wire:navigate>{{ __('Home') }}</a><span class="arr">/</span>
    @if ($item->category->parent)<a href="{{ lroute('catalog.category', $item->category->parent) }}" wire:navigate>{{ $item->category->parent->t('name') }}</a><span class="arr">/</span>@endif
    <a href="{{ lroute('catalog.category', $item->category) }}" wire:navigate>{{ $item->category->t('name') }}</a><span class="arr">/</span>
    <span>{{ $item->t('name') }}</span>
  </div>

  @php $sellers = $batches->pluck('seller_id')->unique()->count(); @endphp
  <div class="item-head">
    <div class="item-pic">
      @if ($drawing)
        <div class="layout-stage" style="height:220px">
          <x-admin.label-layout :shape="$drawing['shape']" :w="$drawing['w']" :h="$drawing['h']" :across="1" :gap="0" :liner-color="$drawing['liner']" :face="$drawing['face'] ?? null" />
        </div>
        <div class="layout-caption">{{ __('One label to scale') }}</div>
        @if ($drawing['seal'] ?? null)
          <div class="layout-stage seal-stage" style="margin-top:8px"><x-admin.seal-design :seal="$drawing['seal']" /></div>
          <div class="layout-caption">{{ $drawing['seal']['caption'] }}</div>
        @endif
      @endif
    </div>
    <div>
      <div class="eyebrow">{{ __('Label item') }}</div>
      <h1 class="dt">{{ $item->t('name') }}</h1>
      <p class="sub">@if ($batches->isNotEmpty()){{ trans_choice(':count batch|:count batches', $batches->count(), ['count' => $batches->count()]) }} · {{ trans_choice(':count seller|:count sellers', $sellers, ['count' => $sellers]) }}@else{{ __('No batches of this item on sale right now.') }}@endif</p>
      <table class="spec-table">
        <caption>{{ __('What the label is') }}</caption>
        @foreach ($specs as $spec)
          <tr><td>{{ $spec['label'] }}</td><td>
            @if ($spec['code'] === 'label_color_code' && ($hex = \App\Support\LabelDrawing::hex($spec['value'])))<i class="swatch" style="background:{{ $hex }}"></i>@endif
            {{ $spec['value'] }}</td></tr>
        @endforeach
      </table>
    </div>
  </div>

  @if ($batches->isNotEmpty())
    <section class="batches" aria-labelledby="batches-title">
      <h2 id="batches-title">{{ __('Batches on sale') }}</h2>
      <p class="hint">{{ __('Each batch is a lot from one seller: compare how it is wound and packed, the stock and the price, then send a request for the batch you want.') }}</p>
      <div class="batch-list">
        @foreach ($batches as $b)
          @php $layout = $presenter->layout($b); $bspecs = $presenter->batchSpecs($b)->reject(fn ($s) => in_array($s['code'], ['labels_across', 'gap'], true)); @endphp
          <article id="batch-{{ $b->id }}" @class(['batch-row', 'is-out' => ! $b->in_stock]) x-data="{ open: false }" wire:key="batch-{{ $b->id }}">
            <div class="br-pic">
              @if ($layout)
                <div class="br-liner"><x-admin.label-layout :shape="$layout['shape']" :w="$layout['w']" :h="$layout['h']" :across="$layout['across']" :gap="$layout['gap']" :liner-color="$layout['liner']" :face="$layout['face'] ?? null" :dims="false" /></div>
                @if ($layout['roll'])<div class="br-roll"><x-admin.label-roll :roll="$layout['roll']" :label-h="$layout['h']" /></div>@endif
              @endif
            </div>
            <div class="br-main">
              <div class="br-seller">
                @if ($b->seller->logoUrl())<img class="seller-logo" src="{{ $b->seller->logoUrl() }}" alt="">@endif
                <b>{{ $b->seller->name }}</b>@if ($b->seller->cityName())<span> · {{ $b->seller->cityName() }}</span>@endif
                <span class="badge ok">✓ {{ __('Verified') }}</span>
                @if ($b->seller->vat_payer)<span class="badge vat">{{ __('VAT payer') }}</span>@endif
              </div>
              <ul class="br-specs">
                @if ($layout && $layout['across'] > 1)<li>{{ trans_choice(':count across|:count across', $layout['across'], ['count' => $layout['across']]) }}@if ($layout['gap'] > 0) · {{ __('gap :mm mm', ['mm' => rtrim(rtrim(number_format($layout['gap'], 1, '.', ''), '0'), '.')]) }}@endif</li>@endif
                @foreach ($bspecs->take(5) as $s)<li><span>{{ $s['label'] }}:</span> {{ $s['value'] }}</li>@endforeach
              </ul>
              <a class="br-more" href="{{ lroute('listings.show', $b->slug) }}" wire:navigate>{{ __('Batch details') }} →</a>
            </div>
            <div class="br-buy">
              <div class="br-qty">@if ($b->in_stock)<b class="mono">{{ number_format($b->quantity, 0, '.', ' ') }}</b> {{ __($b->unit) }}@if ($sold = \App\Support\SellTerms::buyerText($b->sell_by))<small class="br-sold">{{ $sold }}</small>@endif @else<span class="st st-expired">{{ __('Out of stock') }}</span>@endif</div>
              @if ($b->price !== null && ! $b->price_on_request)
                <div class="br-price"><b class="mono">{{ \App\Support\Packing::money((float) $b->price, $b->currency) }}</b> <small>{{ $b->currency }} / {{ __('unit.'.$b->unit) }}</small></div>
              @endif
              @if ($b->in_stock)
                <button type="button" class="btn btn-primary btn-sm" x-on:click="open = ! open" x-bind:aria-expanded="open">{{ __('Send request') }}</button>
              @endif
            </div>
            @if ($b->in_stock)
              <div class="br-form" x-show="open" x-cloak x-transition.opacity>
                <h3>{{ __('Request to :seller', ['seller' => $b->seller->name]) }}</h3>
                <livewire:storefront.quote-request-form :listing="$b" :key="'qf-'.$b->id" />
              </div>
            @endif
          </article>
        @endforeach
      </div>
    </section>
  @endif
</div>
</x-layouts.storefront>
