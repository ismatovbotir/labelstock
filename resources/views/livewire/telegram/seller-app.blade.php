{{-- Seller's side of the LabelStock web app: batches, requests, add items (SellerApp). --}}
<main class="tg-main tg-mystock">
  <div class="tg-sticky">
    <div class="tg-who"><b>{{ $seller->name }}</b>
      @unless ($seller->isVerified())<small>{{ __('Your company is being checked. Items go live once it is verified and each item is approved.') }}</small>@endunless</div>
    <nav class="tg-tabs" aria-label="{{ __('My Stock') }}">
      <button type="button" @class(['on' => $tab === 'batches']) wire:click="$set('tab', 'batches')">{{ __('Batches') }} <span>{{ $batches->count() }}</span></button>
      <button type="button" @class(['on' => $tab === 'requests']) wire:click="$set('tab', 'requests')">{{ __('Requests') }}@if ($openQuotes) <span class="hot">{{ $openQuotes }}</span>@endif</button>
      <button type="button" @class(['on' => $tab === 'add']) wire:click="$set('tab', 'add')">+ {{ __('Add') }}</button>
    </nav>
  </div>

  @if ($notice)<div class="tg-notice" wire:key="notice-{{ md5($notice) }}">{{ $notice }}</div>@endif

  @if ($tab === 'batches')
    <ul class="tg-list">
      @forelse ($batches as $b)
        @php
          $left = $b->active_until && $b->status->value === 'approved' ? (int) now()->startOfDay()->diffInDays($b->active_until->copy()->startOfDay(), false) : null;
        @endphp
        <li class="tg-row" wire:key="b-{{ $b->id }}">
          <div class="tg-row-main">
            <b>{{ $b->t('name') }}</b>
            <small class="mono">{{ number_format((float) $b->quantity, 0, '.', ' ') }} {{ __($b->unit) }}@if ($b->price) · {{ number_format((float) $b->price, 0, '.', ' ') }} {{ $b->currency }}@endif</small>
            <span class="tg-meta">
              <span class="st st-{{ $b->status->value }}">{{ $b->status->label() }}</span>
              @if ($left !== null)
                <span @class(['tg-left', 'soon' => $left <= 3])>⏳ {{ __('Live until :date', ['date' => $b->active_until->format('d.m.Y')]) }} · {{ trans_choice(':count day left|:count days left', max(0, $left), ['count' => max(0, $left)]) }}</span>
              @elseif ($b->status->value === 'expired')
                <span class="tg-left soon">⌛ {{ __('Ended, hidden from buyers') }}</span>
              @endif
              @if ($b->status->value === 'rejected' && $b->rejection_reason)<small class="err">{{ __('Reason') }}: {{ $b->rejection_reason }}</small>@endif
            </span>
          </div>
          <div class="tg-row-acts">
            @if ($b->canBeProlonged())
              <button type="button" class="tg-btn" wire:click="prolong({{ $b->id }})" wire:loading.attr="disabled">🔄 {{ __('Prolong') }}</button>
            @endif
            <button type="button" @class(['tg-btn', 'ghost', 'off' => ! $b->in_stock]) wire:click="toggleStock({{ $b->id }})">{{ $b->in_stock ? __('Available') : __('Out of stock') }}</button>
          </div>
        </li>
      @empty
        <li class="tg-empty">{{ __('No batches yet.') }} <button type="button" class="tg-btn" wire:click="$set('tab', 'add')">+ {{ __('Add') }}</button></li>
      @endforelse
    </ul>
    <p class="tg-hint">{{ __('Quantity, prices, box labels and the full form are in the seller cabinet on the website.') }}</p>

  @elseif ($tab === 'requests')
    <ul class="tg-list">
      @forelse ($quotes as $q)
        <li class="tg-row tg-quote" wire:key="q-{{ $q->id }}">
          <div class="tg-row-main">
            <b>{{ $q->buyer_name }}@if ($q->buyer_company) · {{ $q->buyer_company }}@endif</b>
            <a class="tg-call" href="tel:{{ preg_replace('/[^0-9+]/', '', $q->buyer_phone) }}">📞 {{ $q->buyer_phone }}</a>
            @if ($q->buyer_telegram_username)<a class="tg-call" href="https://t.me/{{ $q->buyer_telegram_username }}">💬 @{{ $q->buyer_telegram_username }}</a>@endif
            <small>{{ $q->amountText() }} · {{ $q->listing?->t('name') }}</small>
            <small class="mono">{{ $q->created_at->format('d.m.Y H:i') }} · {{ $q->sourceLabel() }}</small>
            @if ($q->message)<small>💬 {{ $q->message }}</small>@endif
          </div>
          <div class="tg-status">
            @foreach ($statuses as $s)
              <button type="button" @class(['on' => $q->status === $s]) wire:click="setStatus({{ $q->id }}, '{{ $s->value }}')">{{ $s->icon() }} {{ $s->label() }}</button>
            @endforeach
          </div>
        </li>
      @empty
        <li class="tg-empty">{{ __('No requests yet. They appear here and in Telegram.') }}</li>
      @endforelse
    </ul>
    @if ($feedback->isNotEmpty())
      <h3 class="tg-h">💬 {{ __('Feedback from box labels') }}</h3>
      <ul class="tg-list">
        @foreach ($feedback as $f)
          <li class="tg-row" wire:key="f-{{ $f->id }}"><div class="tg-row-main">
            <b>{{ $f->stars() }} {{ $f->listing?->t('name') }}</b>
            <span>{{ $f->message }}</span>
            <a class="tg-call" href="tel:{{ preg_replace('/[^0-9+]/', '', $f->phone) }}">📞 {{ $f->phone }}</a>
            <small class="mono">@if ($f->box){{ __('Box') }} {{ $f->box }} · @endif{{ $f->created_at->format('d.m.Y') }}</small>
          </div></li>
        @endforeach
      </ul>
    @endif

  @else
    <form class="tg-add" wire:submit="save">
      <p class="tg-hint">{{ __('Labels and thermal paper: fill in the item, press “Add to the list”, then send. Each item is reviewed before buyers see it.') }}</p>
      @include('livewire.storefront.partials.offer-lines')
      @error('lines')<span class="err">{{ $message }}</span>@enderror
      <button class="btn btn-primary btn-block" type="submit">{{ __('Send for review') }}</button>
    </form>
  @endif
</main>
