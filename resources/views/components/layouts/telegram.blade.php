@props(['shop' => null, 'title' => 'LabelStock', 'back' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex,nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title }}</title>
<script src="https://telegram.org/js/telegram-web-app.js"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700;800&amp;family=IBM+Plex+Mono:wght@400;500;600&amp;family=IBM+Plex+Sans:wght@400;500;600;700&amp;display=swap">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
<link rel="stylesheet" href="{{ asset('css/storefront.css') }}?v={{ filemtime(public_path('css/storefront.css')) }}">
<link rel="stylesheet" href="{{ asset('css/telegram.css') }}?v={{ filemtime(public_path('css/telegram.css')) }}">
<script>
  // Telegram web app setup: full height, Telegram's colours, the user's language, back button.
  (function () {
    var tg = window.Telegram && window.Telegram.WebApp;
    if (!tg || !tg.initData) return;
    tg.ready(); tg.expand();
    try { tg.setHeaderColor('#15181B'); } catch (e) {} // the ink bar, as in the seller's cabinet
    document.documentElement.dataset.scheme = tg.colorScheme;
    tg.onEvent('themeChanged', function () { document.documentElement.dataset.scheme = tg.colorScheme; });
    var lang = ((tg.initDataUnsafe.user || {}).language_code || '').slice(0, 2);
    var supported = @json(array_keys(config('labelstock.locales')));
    @if (! session('tg_lang_set'))
      if (supported.indexOf(lang) !== -1 && lang !== document.documentElement.lang) {
        var u = new URL(location.href); u.searchParams.set('lang', lang); location.replace(u); return;
      }
    @endif
    // Who opened the app, once per opening (sessionStorage lives as long as this web app window): the LabelStock bot gives
    // sellers and registered buyers their own pages; every app (a seller's shop too) counts its users.
    var opened = 'ls-tg-opened-{{ $shop?->ulid ?? 'main' }}';
    if (!sessionStorage.getItem(opened)) {
      sessionStorage.setItem(opened, '1');
      fetch(@json(route('tg.session')), { method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        body: JSON.stringify({ initData: tg.initData, shop: @json($shop?->ulid) }) })
        .then(function (r) { return r.json(); })
        .then(function (d) { if (d.changed && d.role !== 'guest') location.reload(); })
        .catch(function () {});
    }
  })();
</script>
@livewireStyles
</head>
@php $tgBarRole = ! $shop && \App\Support\TelegramIdentity::known() ? \App\Support\TelegramIdentity::role() : 'guest'; @endphp
<body @class(['tg', 'has-tgbar' => $tgBarRole !== 'guest'])>
  <header class="tg-head">
    @if ($back)
      <a class="tg-back" href="{{ $back }}" wire:navigate aria-label="{{ __('Back') }}">←</a>
    @endif
    @if ($shop)
      {{-- The seller's own logo; without one, the LabelStock mark. --}}
      @if ($shop->logoUrl())<img class="tg-logo" src="{{ $shop->logoUrl() }}" alt="{{ $shop->name }}">@else<x-logo-mark />@endif
      <div class="tg-brand"><b>{{ $shop->name }}</b><small>{{ __('on LabelStock') }}</small></div>
    @else
      <x-logo-mark /><div class="tg-brand"><b>Label<span>Stock</span></b><small>{{ __('Surplus labels & equipment') }}</small></div>
    @endif
  </header>

  {{ $slot }}

  @if ($tgBarRole !== 'guest')
    {{-- Same tab bar as the seller's cabinet in Telegram: a seller gets their Stock, a registered buyer their requests. --}}
    <nav class="tgbar" aria-label="LabelStock">
      <a href="{{ route('tg.home') }}" wire:navigate @class(['on' => request()->routeIs('tg.home', 'tg.listing')])><x-admin.icon name="search" /><span>{{ __('Catalog') }}</span></a>
      @if ($tgBarRole === 'buyer')
        <a href="{{ route('tg.requests') }}" wire:navigate @class(['on' => request()->routeIs('tg.requests')])><x-admin.icon name="quote" /><span>{{ __('My requests') }}</span></a>
      @else
        <a href="{{ route('tg.seller') }}"><x-admin.icon name="dashboard" /><span>{{ __('My Stock') }}</span></a>
        <a class="add" href="{{ route('tg.seller', ['to' => 'add']) }}"><x-admin.icon name="plus" /><span>{{ __('Add') }}</span></a>
        <a href="{{ route('tg.seller', ['to' => 'requests']) }}"><x-admin.icon name="quote" /><span>{{ __('Requests') }}</span></a>
      @endif
    </nav>
  @endif

  <script>
    // Telegram's own back button mirrors the in-page one.
    document.addEventListener('livewire:navigated', function () {
      var tg = window.Telegram && window.Telegram.WebApp; if (!tg || !tg.initData) return;
      var back = document.querySelector('.tg-back');
      tg.BackButton.offClick(window.__tgBack || function () {});
      if (back) { window.__tgBack = function () { back.click(); }; tg.BackButton.onClick(window.__tgBack); tg.BackButton.show(); }
      else { tg.BackButton.hide(); }
    });
  </script>
  @livewireScripts
</body>
</html>
