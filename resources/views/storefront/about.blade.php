<x-layouts.storefront :seo="$seo">
<main class="container page">
  <nav class="crumb"><a href="{{ lroute('home') }}" wire:navigate>{{ __('Home') }}</a><span>/</span>{{ __('About') }}</nav>
  <header class="page-head">
    <div class="eyebrow">{{ __('About LabelStock') }}</div>
    <h1>{{ __('A marketplace for labels that are already made') }}</h1>
    <p class="lede">{{ __("Labels are left over everywhere: a printer's order that was cut or came out bigger, a dealer's stock that stopped selling, a factory or shop that bought a size it no longer uses. LabelStock puts that stock in front of buyers across Uzbekistan.") }}</p>
  </header>

  <div class="about-stats">
    <div><b>{{ number_format($listings, 0, '.', ' ') }}</b><span>{{ __('live listings') }}</span></div>
    <div><b>{{ $sellers }}</b><span>{{ __('verified sellers') }}</span></div>
    <div><b>{{ $categories }}</b><span>{{ __('categories') }}</span></div>
  </div>

  <div class="about-grid">
    <section>
      <h2>{{ __('For buyers') }}</h2>
      <ul class="ticks">
        <li>{{ __('Filter labels by size, core, material, liner and shape; each batch shows a to-scale drawing of the roll.') }}</li>
        <li>{{ __('Every seller is a company whose INN and VAT status the LabelStock team has checked.') }}</li>
        <li>{{ __('Request a quote in one form: the seller calls or writes to you directly. LabelStock takes no fee from buyers.') }}</li>
      </ul>
    </section>
    <section>
      <h2>{{ __('For sellers') }}</h2>
      <ul class="ticks">
        <li>{{ __('Producers, dealers and companies that use labels all sell here: if you have rolls you no longer need, you can list them.') }}</li>
        <li>{{ __('Listing labels is free. Ribbons, printers, terminals, scanners and accessories: 3 months free from the first approved listing, then a monthly subscription.') }}</li>
        <li>{{ __('You fill in structured specs instead of writing descriptions; the listing name is built for you.') }}</li>
        <li>{{ __('Quote requests arrive in Telegram, and the bot reminds you to follow them up.') }}</li>
        <li>{{ __('A verified company can connect its own Telegram bot and get its own wholesale shop with only its products.') }}</li>
        <li>{{ __('Box labels: print a 58 × 40 mm label with the batch and box number and a QR code for every box in your Stock.') }}</li>
      </ul>
      <a class="btn btn-primary" href="{{ route('register') }}">{{ __('List your stock') }}</a>
    </section>
  </div>
</main>
</x-layouts.storefront>
