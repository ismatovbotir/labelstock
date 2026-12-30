@php $tgApp = \App\Support\TelegramCabinet::active(); /* the cabinet opened from the Telegram web app */ @endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1{{ $tgApp ? ', viewport-fit=cover' : '' }}">
@if ($tgApp)
<meta name="robots" content="noindex,nofollow">
<script src="https://telegram.org/js/telegram-web-app.js"></script>
<script>
  // Telegram mode: full height, Telegram's light/dark scheme, the ink header like the admin sidebar.
  (function () {
    var tg = window.Telegram && window.Telegram.WebApp; if (!tg || !tg.initData) return;
    tg.ready(); tg.expand();
    try { tg.setHeaderColor('#15181B'); tg.setBackgroundColor('#F5F4EF'); } catch (e) {}
  })();
</script>
@endif
<title>{{ isset($title) ? $title.' · ' : '' }}LabelStock {{ __('admin') }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700;800&amp;family=IBM+Plex+Mono:wght@400;500;600&amp;family=IBM+Plex+Sans:wght@400;500;600;700&amp;display=swap">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
@livewireStyles
<script src="{{ asset('js/shape-editor.js') }}?v={{ filemtime(public_path('js/shape-editor.js')) }}"></script>
</head>
<body @class(['tg-cab' => $tgApp])>
@php
    $isSuper = $adminUser?->isSuperAdmin();
    $roleClass = $isSuper ? '' : 'seller';
@endphp
<div class="admin" x-data="{ nav: false }" x-bind:class="{ 'nav-open': nav }" x-on:keydown.escape.window="nav = false">
  <div class="side-backdrop" x-show="nav" x-cloak x-transition.opacity x-on:click="nav = false"></div>
  <aside class="side" id="admin-menu">
    <div class="side-top">
      <a class="logo" href="{{ url('/') }}"><x-logo-mark /><span>Label<b>Stock</b></span></a>
      <div class="panel-tag">{{ __('Admin panel') }}</div>
      <button type="button" class="side-close" x-on:click="nav = false" aria-label="{{ __('Close') }}">✕</button>
    </div>

    @if ($demoSwitcher)
      <div class="role-box">
        <div class="lbl">{{ __('Viewing as · demo') }}</div>
        <div class="role-switch">
          <form method="POST" action="{{ route('admin.switch-role', 'super_admin') }}">@csrf
            <button type="submit" @class(['on' => $isSuper])>{{ __('Super admin') }}</button>
          </form>
          <form method="POST" action="{{ route('admin.switch-role', 'seller') }}">@csrf
            <button type="submit" @class(['on seller' => ! $isSuper])>{{ __('Seller') }}</button>
          </form>
        </div>
      </div>
    @endif

    @php $onboarding = ! $isSuper && ! $adminUser?->seller?->hasCompleteProfile(); @endphp
    <nav @class(['menu', 'locked' => $onboarding])>
      @if (! $isSuper && $adminUser?->seller?->hasCompleteProfile() && ! $adminUser->seller->isVerified())
        <a href="{{ route('admin.welcome') }}" wire:navigate @class(['keep', 'active' => request()->routeIs('admin.welcome')])>
          <x-admin.icon name="plus" /> {{ __('Getting started') }}
        </a>
      @endif
      <a href="{{ route('admin.dashboard') }}" wire:navigate @class(['active' => request()->routeIs('admin.dashboard')])>
        <x-admin.icon name="dashboard" /> {{ __('Dashboard') }}
      </a>

      @if ($isSuper)
        <div class="group">{{ __('Categories') }}</div>
        @foreach ($sidebarCategories as $cat)
          <a href="{{ route('admin.categories.show', $cat) }}" wire:navigate
             @class(['active' => request()->route('category')?->is($cat), 'sub' => $cat->parent_id])>
            <x-cat-icon :slug="$cat->slug" :parent="$cat->parent?->slug" />
            {{ $cat->t('name') }}
            <span class="count dim">{{ $cat->listings_count }}</span>
          </a>
        @endforeach
        <a href="{{ route('admin.categories') }}" wire:navigate @class(['active' => request()->routeIs('admin.categories')])>
          <x-admin.icon name="sliders" /> {{ __('Manage categories') }}
        </a>
        <a href="{{ route('admin.parameters') }}" wire:navigate @class(['active' => request()->routeIs('admin.parameters')])>
          <x-admin.icon name="params" /> {{ __('Parameters') }}
        </a>
        <a href="{{ route('admin.items') }}" wire:navigate @class(['active' => request()->routeIs('admin.items')])>
          <x-admin.icon name="roll" /> {{ __('Items') }}
        </a>
        <a href="{{ route('admin.spare-parts') }}" wire:navigate @class(['active' => request()->routeIs('admin.spare-parts')])>
          <x-admin.icon name="params" /> {{ __('Spare parts') }}
        </a>
        <a href="{{ route('admin.category-links') }}" wire:navigate @class(['active' => request()->routeIs('admin.category-links')])>
          <x-admin.icon name="sliders" /> {{ __('Related categories') }}
        </a>

        <div class="group">{{ __('Tools') }}</div>
        <a href="{{ route('admin.shapes') }}" wire:navigate @class(['active' => request()->routeIs('admin.shapes')])>
          <x-admin.icon name="shape" /> {{ __('Label shapes') }}
        </a>
        <a href="{{ route('admin.gallery') }}" wire:navigate @class(['active' => request()->routeIs('admin.gallery')])>
          <x-admin.icon name="image" /> {{ __('Image gallery') }}
        </a>
        <a href="{{ route('admin.news') }}" wire:navigate @class(['active' => request()->routeIs('admin.news')])>
          <x-admin.icon name="news" /> {{ __('News') }}
        </a>
        <a href="{{ route('admin.banners') }}" wire:navigate @class(['active' => request()->routeIs('admin.banners')])>
          <x-admin.icon name="banner" /> {{ __('Banners') }}
        </a>
        <a href="{{ route('admin.seo') }}" wire:navigate @class(['active' => request()->routeIs('admin.seo')])>
          <x-admin.icon name="search" /> {{ __('SEO') }}
        </a>
        <a href="{{ route('admin.statistics') }}" wire:navigate @class(['active' => request()->routeIs('admin.statistics')])>
          <x-admin.icon name="chart" /> {{ __('Statistics') }}
        </a>
        <a href="{{ route('admin.monitoring') }}" wire:navigate @class(['active' => request()->routeIs('admin.monitoring')])>
          <x-admin.icon name="dashboard" /> {{ __('Monitoring') }}
        </a>
        <a href="{{ route('admin.bot-ai') }}" wire:navigate @class(['active' => request()->routeIs('admin.bot-ai')])>
          <x-admin.icon name="quote" /> {{ __('Bot AI') }}
        </a>
        <a href="{{ route('admin.telegram') }}" wire:navigate @class(['active' => request()->routeIs('admin.telegram')])>
          <x-admin.icon name="send" /> {{ __('Telegram bot') }}
        </a>

        <div class="group">{{ __('Marketplace') }}</div>
        <a href="{{ route('admin.moderation') }}" wire:navigate @class(['active' => request()->routeIs('admin.moderation')])>
          <x-admin.icon name="shield" /> {{ __('Moderation') }}
          @if ($pendingCount) <span class="count">{{ $pendingCount }}</span> @endif
        </a>
        <a href="{{ route('admin.sellers') }}" wire:navigate @class(['active' => request()->routeIs('admin.sellers')])>
          <x-admin.icon name="store" /> {{ __('Sellers') }}
        </a>
        <a href="#" aria-disabled="true"><x-admin.icon name="money" /> {{ __('Payments') }} <span class="soon">{{ __('Soon') }}</span></a>
      @else
        <div class="group">{{ __('Categories') }}</div>
        @foreach ($sidebarCategories as $cat)
          <a href="{{ route('admin.categories.show', $cat) }}" wire:navigate
             @class(['active' => request()->route('category')?->is($cat), 'sub' => $cat->parent_id])>
            <x-cat-icon :slug="$cat->slug" :parent="$cat->parent?->slug" />
            {{ $cat->t('name') }}
            <span class="count dim">{{ $cat->listings_count }}</span>
          </a>
        @endforeach

        <div class="group">{{ __('My stock') }}</div>
        <a href="{{ route('admin.listings.create') }}" wire:navigate @class(['active' => request()->routeIs('admin.listings.create')])>
          <x-admin.icon name="plus" /> {{ __('Add listing') }}
        </a>
        <a href="{{ route('admin.listings') }}" wire:navigate @class(['active' => request()->routeIs('admin.listings', 'admin.listings.edit')])>
          <x-admin.icon name="list" /> {{ __('My listings') }} <span class="count dim">{{ $myListingsCount }}</span>
        </a>
        <a href="{{ route('admin.company') }}" wire:navigate @class(['keep', 'active' => request()->routeIs('admin.company')])>
          <x-admin.icon name="store" /> {{ __('Company') }}
        </a>
        <div class="group">{{ __('Sales') }}</div>
        <a href="{{ route('admin.quotes') }}" @class(['active' => request()->routeIs('admin.quotes')]) wire:navigate><x-admin.icon name="quote" /> {{ __('Quote requests') }} @if ($newQuotesCount)<span class="count">{{ $newQuotesCount }}</span>@endif</a>
      @endif
    </nav>

    <div class="side-foot">
      <div class="who">
        <span class="av {{ $roleClass }}">{{ \Illuminate\Support\Str::of($adminUser?->name)->explode(' ')->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}</span>
        <span><span class="nm">{{ $adminUser?->name }}</span><br>
          <span class="rl">{{ $isSuper ? __('Super admin') : ($adminUser?->seller?->name ?? __('Seller')) }}</span></span>
      </div>
      <div class="links"><a href="{{ url('/') }}">{{ __('Back to site') }}</a>
        <form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf <button type="submit" class="link-btn">{{ __('Sign out') }}</button></form></div>
    </div>
  </aside>

  <main class="main">
    @if ($tgApp)
      {{-- Telegram mode: a compact ink bar; the sections are in the bottom tab bar. --}}
      <div class="tgc-top">
        <x-logo-mark />
        <div class="tgc-title"><b>{{ $title ?? __('Dashboard') }}</b><small>{{ $adminUser?->seller?->name }}</small></div>
        <a class="tgc-catalog" href="{{ route('tg.home') }}" aria-label="{{ __('Catalog') }}">🛒</a>
        <x-admin.help />
      </div>
      @if (request()->routeIs('admin.listings', 'admin.categories.show'))
        <nav class="tgc-cats" aria-label="{{ __('Categories') }}">
          <a href="{{ route('admin.listings') }}" wire:navigate @class(['on' => request()->routeIs('admin.listings')])>{{ __('All') }} <span>{{ $myListingsCount }}</span></a>
          @foreach ($sidebarCategories as $cat)
            <a href="{{ route('admin.categories.show', $cat) }}" wire:navigate @class(['on' => request()->route('category')?->is($cat)])>{{ $cat->t('name') }}@if ($cat->listings_count) <span>{{ $cat->listings_count }}</span>@endif</a>
          @endforeach
        </nav>
      @endif
    @else
    <div class="admin-topbar">
      <button type="button" class="admin-burger" x-on:click="nav = true" x-bind:aria-expanded="nav" aria-controls="admin-menu" aria-label="{{ __('Menu') }}"><i></i><i></i><i></i></button>
      <h1>{{ $title ?? __('Dashboard') }}</h1>
      <span class="lang" style="margin-left:auto">
        @foreach (config('labelstock.locales') as $code => $langName)
          <form method="POST" action="{{ route('locale', $code) }}">@csrf
            <button type="submit" title="{{ $langName }}" @class(['on' => app()->getLocale() === $code])>{{ $code === 'zh' ? '中文' : strtoupper($code) }}</button>
          </form>
        @endforeach
      </span>
      @unless ($isSuper)<x-admin.help />@endunless
      <span class="role-chip {{ $roleClass }}">{{ $isSuper ? __('Super admin') : __('Seller') }}</span>
    </div>
    @endif
    <div class="content">
      @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
      @endif
      {{ $slot }}
    </div>
  </main>
</div>
@if ($tgApp)
  {{-- The cabinet's sections, as in the sidebar. --}}
  <nav class="tgbar" aria-label="{{ __('My Stock') }}">
    <a href="{{ route('admin.dashboard') }}" wire:navigate @class(['on' => request()->routeIs('admin.dashboard', 'admin.welcome')])><x-admin.icon name="dashboard" /><span>{{ __('Dashboard') }}</span></a>
    <a href="{{ route('admin.listings') }}" wire:navigate @class(['on' => request()->routeIs('admin.listings', 'admin.listings.edit', 'admin.categories.show')])><x-admin.icon name="list" /><span>{{ __('Batches') }}</span></a>
    <a href="{{ route('admin.listings.create') }}" wire:navigate @class(['add', 'on' => request()->routeIs('admin.listings.create')])><x-admin.icon name="plus" /><span>{{ __('Add') }}</span></a>
    <a href="{{ route('admin.quotes') }}" wire:navigate @class(['on' => request()->routeIs('admin.quotes')])><x-admin.icon name="quote" /><span>{{ __('Requests') }}</span>@if ($newQuotesCount)<i>{{ $newQuotesCount }}</i>@endif</a>
    <a href="{{ route('admin.company') }}" wire:navigate @class(['on' => request()->routeIs('admin.company')])><x-admin.icon name="store" /><span>{{ __('Company') }}</span></a>
  </nav>
  <script>
    // Telegram's back button on pages below a tab (edit form, a category).
    (function () {
      function sync() {
        var tg = window.Telegram && window.Telegram.WebApp; if (!tg || !tg.initData) return;
        var root = !!document.querySelector('.tgbar a.on') && !/\/(edit|categories\/)/.test(location.pathname);
        tg.BackButton.offClick(window.__tgcBack || function () {});
        window.__tgcBack = function () { history.length > 1 ? history.back() : location.assign(@json(route('admin.dashboard'))); };
        if (root) { tg.BackButton.hide(); } else { tg.BackButton.onClick(window.__tgcBack); tg.BackButton.show(); }
      }
      document.addEventListener('livewire:navigated', sync); sync();
    })();
  </script>
@endif
@livewireScripts
</body>
</html>
