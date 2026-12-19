{{--
  One banner (App\Models\Banner). Template design: theme colours, kicker, title, text, button and a logo/picture
  (brand logo, seller logo or initials, promo picture or a drawn roll). Image design: the uploaded picture, with its
  phone version below 761 px. :hero = a home hero slide (big type, the slide paints the background). In the admin preview there is no link and pictures may be unsaved uploads (:image, :mobile).
--}}
@props(['banner', 'preview' => false, 'image' => null, 'mobile' => null, 'hero' => false])
@php
  $href = $preview ? null : $banner->href();
  $tag = $href ? 'a' : 'div';
  $p = $banner->palette();
  $title = $banner->t('title');
  $image ??= $banner->design === 'image' ? $banner->imageUrl() : $banner->logoUrl();
  $mobile ??= $banner->mobileUrl();
  $seller = $banner->kind === 'seller' ? $banner->seller : null;
  $brand = $banner->kind === 'brand' ? $banner->brand : null;
  $kicker = match (true) {
      $seller !== null => trim(($seller->isVerified() ? __('Verified company') : __('Company')).($seller->cityName() ? ' · '.$seller->cityName() : '')),
      $brand !== null => __('Brand'),
      default => null,
  };
  $initials = mb_strtoupper(collect(preg_split('/\s+/u', trim((string) ($seller?->name ?? $brand?->t('value') ?? $title))))
      ->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
@endphp
@if ($banner->design === 'image' && $image)
  <{{ $tag }} @if ($href) href="{{ $href }}" rel="sponsored noopener" @endif @class(['bnr bnr-image', 'bnr-hero' => $hero]) aria-label="{{ $title }}">
    <picture>
      @if ($mobile)<source media="(max-width: 760px)" srcset="{{ $mobile }}">@endif
      <img src="{{ $image }}" alt="{{ $title }}" loading="lazy" decoding="async">
    </picture>
  </{{ $tag }}>
@else
  <{{ $tag }} @if ($href) href="{{ $href }}" rel="sponsored noopener" @endif
    @class(['bnr', 'bnr-'.$banner->kind, 'bnr-theme-'.$banner->theme, 'bnr-hero' => $hero])
    style="--bn-bg: {{ $p['bg'] }}; --bn-fg: {{ $p['fg'] }}; --bn-ac: {{ $p['accent'] }};">
    <div class="bnr-copy">
      @if ($kicker)<span class="bnr-kick">{{ $kicker }}</span>@endif
      <h3 class="bnr-title">{{ $title }}</h3>
      @if (filled($banner->t('text')))<p class="bnr-text">{{ $banner->t('text') }}</p>@endif
      @if (filled($banner->t('button')))<span class="bnr-btn">{{ $banner->t('button') }} <i aria-hidden="true">→</i></span>@endif
    </div>
    <div class="bnr-media" aria-hidden="true">
      @if ($image)
        <span class="bnr-logo @if ($banner->kind === 'promo') bnr-pic @endif"><img src="{{ $image }}" alt="" loading="lazy" decoding="async"></span>
      @elseif ($banner->kind === 'promo')
        <span class="bnr-roll"></span>
      @else
        <span class="bnr-logo bnr-mono">{{ $initials ?: 'LS' }}</span>
      @endif
    </div>
  </{{ $tag }}>
@endif
