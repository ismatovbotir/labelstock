<title>{{ $seo['title'] }}</title>
<meta name="description" content="{{ $seo['description'] }}">
<meta name="robots" content="{{ $seo['robots'] }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
@if (! str_starts_with($seo['robots'], 'noindex'))
@foreach (\App\Support\Locales::alternates(request(), withQuery: false) as $code => $href)
<link rel="alternate" hreflang="{{ $code }}" href="{{ $href }}">
@endforeach
@if ($xDefault = \App\Support\Locales::alternates(request(), withQuery: false)[\App\Support\Locales::default()] ?? null)<link rel="alternate" hreflang="x-default" href="{{ $xDefault }}">@endif
@endif
<meta property="og:site_name" content="LabelStock">
<meta property="og:type" content="{{ $seo['type'] }}">
<meta property="og:title" content="{{ $seo['title'] }}">
<meta property="og:description" content="{{ $seo['description'] }}">
<meta property="og:url" content="{{ $seo['canonical'] }}">
<meta property="og:locale" content="{{ $seo['locale'] }}">
@foreach ($seo['localeAlternates'] as $alt)<meta property="og:locale:alternate" content="{{ $alt }}">
@endforeach
@if ($seo['image'])<meta property="og:image" content="{{ $seo['image'] }}">@endif
<meta name="twitter:card" content="{{ $seo['image'] ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $seo['title'] }}">
<meta name="twitter:description" content="{{ $seo['description'] }}">
@if ($seo['image'])<meta name="twitter:image" content="{{ $seo['image'] }}">@endif
@foreach ($seo['jsonLd'] as $block)
<script type="application/ld+json">{!! json_encode($block, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endforeach
