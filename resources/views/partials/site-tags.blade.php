{{-- Search console verification and analytics, from .env (config services.seo). Values that don't look right are left out. --}}
@php
  $site = \App\Support\SeoSettings::keys();
  // Pages whose address is itself a key (offer link, password reset): no analytics, and the address isn't passed on as a referrer.
  $private = request()->routeIs('offer.*', 'password.reset');
@endphp
@if ($site['google_verification'] !== '')<meta name="google-site-verification" content="{{ $site['google_verification'] }}">
@endif
@if ($site['yandex_verification'] !== '')<meta name="yandex-verification" content="{{ $site['yandex_verification'] }}">
@endif
@if ($private)
<meta name="referrer" content="no-referrer">
@else
@if ($site['google_analytics'] !== '')
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $site['google_analytics'] }}"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','{{ $site['google_analytics'] }}');</script>
@endif
@if ($site['google_tag_manager'] !== '')
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());dataLayer.push({'gtm.start':new Date().getTime(),event:'gtm.js'});</script>
<script async src="https://www.googletagmanager.com/gtm.js?id={{ $site['google_tag_manager'] }}"></script>
@endif
@if ($site['yandex_metrica'] !== '')
<script>(function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};m[i].l=1*new Date();k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})(window,document,'script','https://mc.yandex.ru/metrika/tag.js','ym');ym({{ $site['yandex_metrica'] }},'init',{clickmap:true,trackLinks:true,accurateTrackBounce:true,webvisor:true});</script>
@endif
@endif
