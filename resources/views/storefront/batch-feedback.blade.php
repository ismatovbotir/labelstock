{{-- QR landing for a batch that is not live (in review, ended, sold): its name and the feedback form. noindex. --}}
<x-layouts.storefront :seo="$seo">
<main class="container page fb-page">
  <header class="page-head">
    <div class="eyebrow">{{ __('Batch') }} № {{ $number }}@if ($box) · {{ __('Box') }} {{ $box }}@endif</div>
    <h1>{{ $listing->t('name') }}</h1>
    <p class="lede">{{ $listing->seller->name }}</p>
  </header>
  <section class="tcard pad fb-card">
    <h2>{{ __('Leave feedback about this batch') }}</h2>
    <livewire:storefront.batch-feedback-form :listing="$listing" :box="$box" />
  </section>
</main>
</x-layouts.storefront>
