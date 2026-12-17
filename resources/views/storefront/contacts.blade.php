<x-layouts.storefront :seo="$seo">
<main class="container page">
  <nav class="crumb"><a href="{{ lroute('home') }}" wire:navigate>{{ __('Home') }}</a><span>/</span>{{ __('Contacts') }}</nav>
  <header class="page-head">
    <h1>{{ __('Contacts') }}</h1>
    <p class="lede">{{ __('Questions about listing your stock, verification or the catalog? Write or call us. For a specific batch, use “Request a quote” on its page: the seller answers directly.') }}</p>
  </header>

  <div class="contact-cards">
    @isset($contacts['phone'])
      <a class="contact-card" href="tel:{{ preg_replace('/[^\d+]/', '', $contacts['phone']) }}"><span>{{ __('Phone') }}</span><b>{{ $contacts['phone'] }}</b></a>
    @endisset
    @isset($contacts['email'])
      <a class="contact-card" href="mailto:{{ $contacts['email'] }}"><span>{{ __('Email') }}</span><b>{{ $contacts['email'] }}</b></a>
    @endisset
    @isset($contacts['telegram'])
      <a class="contact-card" href="https://t.me/{{ ltrim($contacts['telegram'], '@') }}" target="_blank" rel="noopener"><span>Telegram</span><b>{{ '@'.ltrim($contacts['telegram'], '@') }}</b></a>
    @endisset
    @if ($bot)
      <a class="contact-card" href="https://t.me/{{ $bot }}" target="_blank" rel="noopener"><span>{{ __('LabelStock bot') }}</span><b>{{ '@'.$bot }}</b><small>{{ __('The catalog in Telegram') }}</small></a>
    @endif
    @isset($contacts['address'])
      <div class="contact-card"><span>{{ __('Address') }}</span><b>{{ $contacts['address'] }}</b>@isset($contacts['hours'])<small>{{ $contacts['hours'] }}</small>@endisset</div>
    @endisset
  </div>
  @if (! $contacts && ! $bot)
    <p class="empty">{{ __('Contact details will appear here soon.') }}</p>
  @endif
</main>
</x-layouts.storefront>
