{{-- A buyer's requests from the web app (MyRequests). The seller's phone is not shown: the seller calls the buyer. --}}
<main class="tg-main">
  <h2 class="tg-h">📋 {{ __('My requests') }}</h2>
  <ul class="tg-list">
    @forelse ($quotes as $q)
      <li class="tg-row" wire:key="q-{{ $q->id }}"><div class="tg-row-main">
        @if ($q->listing && $q->listing->slug)
          <a href="{{ route('tg.listing', $q->listing->slug) }}" wire:navigate><b>{{ $q->listing->t('name') }}</b></a>
        @else
          <b>{{ $q->listing?->t('name') ?? '—' }}</b>
        @endif
        <small>{{ $q->amountText() }} · {{ $q->listing?->seller?->name }}</small>
        <span class="tg-meta"><span class="st st-q-{{ $q->status->value }}">{{ $q->status->icon() }} {{ $q->status->label() }}</span>
          <small class="mono">{{ $q->created_at->format('d.m.Y H:i') }}</small></span>
      </div></li>
    @empty
      <li class="tg-empty">{{ __('No requests yet. Open the catalog, pick a batch and press “Send a request”.') }}
        <a class="tg-btn" href="{{ route('tg.home') }}" wire:navigate>🛒 {{ __('Catalog') }}</a></li>
    @endforelse
  </ul>
</main>
