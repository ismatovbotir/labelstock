<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@isset($seo)
@include('partials.seo', ['seo' => $seo])
@else
<title>{{ isset($title) ? $title.' · ' : '' }}LabelStock</title>
<meta name="robots" content="noindex,follow">
@endisset
@include('partials.site-tags')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700;800&amp;family=IBM+Plex+Mono:wght@400;500;600&amp;family=IBM+Plex+Sans:wght@400;500;600;700&amp;display=swap">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
<link rel="stylesheet" href="{{ asset('css/storefront.css') }}?v={{ filemtime(public_path('css/storefront.css')) }}">
{{ $head ?? '' }}
@livewireStyles
</head>
<body>
<div class="topbar">
  <div class="container">
    <div class="topbar-left hide-sm">{{ __('B2B surplus & overstock · labels · ribbons · printers · scanners') }}</div>
    <div class="topbar-right">
      @auth
        <a href="{{ route('admin.dashboard') }}">{{ __('My cabinet') }}</a><span class="sep">·</span>
      @else
        <a href="{{ route('register') }}">{{ __('Sell on LabelStock') }}</a><span class="sep">·</span>
      @endauth
      <span class="lang">
        @php $langLinks = \App\Support\Locales::alternates(request()); @endphp
        @foreach (config('labelstock.locales') as $code => $langName)
          @if ($langLinks)
            {{-- Storefront pages: each language has its own address. --}}
            <a href="{{ $langLinks[$code] }}" hreflang="{{ $code }}" lang="{{ $code }}" title="{{ $langName }}" @class(['on' => app()->getLocale() === $code])>{{ $code === 'zh' ? '中文' : strtoupper($code) }}</a>
          @else
            <form method="POST" action="{{ route('locale', $code) }}" style="display:inline">@csrf
              <button type="submit" title="{{ $langName }}" @class(['on' => app()->getLocale() === $code])>{{ $code === 'zh' ? '中文' : strtoupper($code) }}</button>
            </form>
          @endif
        @endforeach
      </span>
    </div>
  </div>
</div>

<header class="header">
  <div class="container">
    <a class="logo" href="{{ lroute('home') }}" wire:navigate><x-logo-mark /><span>Label<b>Stock</b></span></a>
    <form class="search" method="GET" action="{{ lroute('catalog') }}" role="search" x-data="{ shown: false }" x-bind:class="{ shown }"
          x-on:search-toggle.window="shown = ! shown; shown && $nextTick(() => $refs.q.focus())" x-on:keydown.window.slash="if (! ['INPUT','TEXTAREA','SELECT'].includes(document.activeElement.tagName)) { $event.preventDefault(); $refs.q.focus() }">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input x-ref="q" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search: 58×40, thermal, 76 mm core…') }}" aria-label="{{ __('Search') }}">
      <span class="kbd hide-sm">/</span>
    </form>
    <div class="header-actions">
      @guest<a class="btn btn-ghost btn-sm hide-sm" href="{{ route('login') }}">{{ __('Sign in') }}</a>@endguest
      <a class="btn btn-primary btn-sm hide-sm" href="{{ auth()->check() ? route('admin.dashboard') : route('register') }}">{{ __('List your stock') }}</a>
      {{-- Phones: search and the main menu open from these two buttons. --}}
      <button type="button" class="icon-btn mob-only" x-data x-on:click="$dispatch('search-toggle')" aria-label="{{ __('Search') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></button>
      <button type="button" class="icon-btn burger mob-only" x-data="{ open: false }" x-on:menu-state.window="open = $event.detail"
              x-on:click="$dispatch('menu-toggle')" x-bind:aria-expanded="open" x-bind:class="{ open }" aria-controls="main-nav" aria-label="{{ __('Menu') }}"><i></i><i></i><i></i></button>
    </div>
  </div>
</header>

@php $on = fn (string ...$names) => request()->routeIs(...$names, ...array_map(fn ($n) => 'l.'.$n, $names)); @endphp
<div class="nav-backdrop" x-data="{ open: false }" x-show="open" x-cloak x-transition.opacity x-on:menu-state.window="open = $event.detail"
     x-on:click="$dispatch('menu-toggle')"></div>
<nav class="nav" id="main-nav" aria-label="{{ __('Main menu') }}" x-data="{ open: false }" x-bind:class="{ open }"
     x-init="document.documentElement.classList.remove('menu-open')"
     x-on:menu-toggle.window="open = ! open; document.documentElement.classList.toggle('menu-open', open); $dispatch('menu-state', open)"
     x-on:keydown.escape.window="if (open) { open = false; document.documentElement.classList.remove('menu-open'); $dispatch('menu-state', false) }">
  <div class="container">
    <div class="nav-title mob-only"><x-logo-mark /> {{ __('Menu') }}
      <button type="button" class="icon-btn" x-on:click="$dispatch('menu-toggle')" aria-label="{{ __('Close') }}">✕</button></div>
    <a href="{{ lroute('home') }}" wire:navigate @class(['active' => $on('home')])>{{ __('Home') }}</a>
    <div class="nav-drop" x-data="{ open: false, hover: matchMedia('(hover: hover) and (min-width: 761px)').matches }" x-on:mouseenter="hover && (open = true)" x-on:mouseleave="hover && (open = false)" x-on:keydown.escape="open = false" x-on:click.outside="open = false">
      <button type="button" @class(['active' => $on('catalog', 'catalog.category', 'listings.show')]) x-on:click="open = hover ? true : ! open" x-bind:aria-expanded="open" aria-haspopup="true">
        {{ __('Catalog') }} <svg viewBox="0 0 12 12" aria-hidden="true"><path d="M2.5 4.5 6 8l3.5-3.5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
      </button>
      <div class="nav-menu" x-show="open" x-cloak x-transition.opacity.duration.120ms>
        <a class="all" href="{{ lroute('catalog') }}" wire:navigate>{{ __('All listings') }} <span>{{ number_format($liveCount, 0, '.', ' ') }}</span></a>
        @foreach ($navCategories as $item)
          @php $cat = $item['category']; @endphp
          <a href="{{ lroute('catalog.category', $cat) }}" wire:navigate @class(['primary' => $cat->is_primary])><i class="mi"><x-cat-icon :slug="$cat->slug" /></i><b>{{ $cat->t('name') }}</b> <span>{{ $item['count'] }}</span></a>
          @foreach ($cat->children->where('is_active', true) as $child)
            <a class="child" href="{{ lroute('catalog.category', $child) }}" wire:navigate><i class="mi"><x-cat-icon :slug="$child->slug" :parent="$cat->slug" /></i><b>{{ $child->t('name') }}</b></a>
          @endforeach
        @endforeach
      </div>
    </div>
    <a href="{{ lroute('sell') }}" wire:navigate @class(['active' => $on('sell'), 'sell-link' => true])>{{ __('Sell labels') }}</a>
    <a href="{{ lroute('news.index') }}" wire:navigate @class(['active' => $on('news.index', 'news.show')])>{{ __('News') }}</a>
    <a href="{{ lroute('about') }}" wire:navigate @class(['active' => $on('about')])>{{ __('About') }}</a>
    <a href="{{ lroute('contacts') }}" wire:navigate @class(['active' => $on('contacts')])>{{ __('Contacts') }}</a>
    <div class="nav-cta mob-only">
      <a class="btn btn-primary" href="{{ auth()->check() ? route('admin.dashboard') : route('register') }}">{{ __('List your stock') }}</a>
      @guest<a class="btn btn-ghost" href="{{ route('login') }}">{{ __('Sign in') }}</a>@endguest
    </div>
    <span class="spacer"></span>
    <a class="nav-tag hide-sm" href="{{ lroute('catalog') }}" wire:navigate>{{ trans_choice(':count live listing|:count live listings', $liveCount, ['count' => number_format($liveCount, 0, '.', ' ')]) }} →</a>
  </div>
</nav>

{{ $slot }}

<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <a class="logo" href="{{ lroute('home') }}"><x-logo-mark /><span>Label<b>Stock</b></span></a>
        <p class="foot-lede">{{ __('A marketplace for surplus adhesive labels and auto-ID equipment in Uzbekistan. Ask for a quote; the seller contacts you directly.') }}</p>
      </div>
      <div>
        <h4>{{ __('Catalog') }}</h4>
        @foreach ($navCategories as $item)<a href="{{ lroute('catalog.category', $item['category']) }}">{{ $item['category']->t('name') }}</a>@endforeach
      </div>
      <div>
        <h4>LabelStock</h4>
        <a href="{{ lroute('about') }}">{{ __('About') }}</a>
        <a href="{{ lroute('news.index') }}">{{ __('News') }}</a>
        <a href="{{ lroute('contacts') }}">{{ __('Contacts') }}</a>
      </div>
      <div>
        <h4>{{ __('Sellers') }}</h4>
        <a href="{{ route('register') }}">{{ __('Register your company') }}</a>
        <a href="{{ route('login') }}">{{ __('Sign in') }}</a>
      </div>
    </div>
    <div class="footer-bottom"><span>© {{ date('Y') }} LABELSTOCK</span><span>{{ __('Request a quote. The seller contacts you directly.') }}</span></div>
  </div>
</footer>
@livewireScripts
</body>
</html>
