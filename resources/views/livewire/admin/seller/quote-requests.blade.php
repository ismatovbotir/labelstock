<div style="display:grid;gap:18px">
  <div class="tcard">
    <div class="tcard-head"><div><h2>Telegram</h2><p>{{ __('Get new quote requests in Telegram the moment buyers send them.') }}</p></div></div>
    <div class="pad btn-row">
      @if (! $botConfigured)
        <div class="err">{{ __('The Telegram bot is not set up yet (TELEGRAM_BOT_TOKEN, TELEGRAM_BOT_USERNAME).') }}</div>
      @elseif ($user->hasTelegram())
        <div class="flash">✓ {{ __('Connected. Requests arrive in your Telegram.') }}</div>
        <button class="btn btn-ghost btn-sm" wire:click="disconnectTelegram" wire:confirm="{{ __('Stop getting quote requests in Telegram?') }}">{{ __('Disconnect') }}</button>
      @elseif ($telegramLink)
        <span style="font-size:13.5px">{{ __('Open the link, then press Start in Telegram. The link works for :minutes minutes.', ['minutes' => $linkMinutes]) }}</span>
        <a class="btn btn-primary" href="{{ $telegramLink }}" target="_blank" rel="noopener">{{ __('Open Telegram') }} ↗</a>
        <button class="btn btn-ghost btn-sm" wire:click="$refresh">{{ __('I pressed Start: check') }}</button>
      @else
        <span style="font-size:13.5px">{{ __('Each staff login connects its own Telegram.') }}</span>
        <button class="btn btn-primary" wire:click="connectTelegram">{{ __('Connect Telegram') }}</button>
      @endif
    </div>
  </div>
  <div class="tcard">
    <div class="tcard-head">
      <div><h2>{{ __('Quote requests') }}</h2><p>{{ __('Buyers who want your stock. Call them back, then mark the request answered.') }}</p></div>
      <select class="select" style="width:auto" wire:model.live="status">
        <option value="">{{ __('All statuses') }}</option>
        @foreach ($statuses as $s) <option value="{{ $s->value }}">{{ $s->label() }}</option> @endforeach
      </select>
    </div>
    @if ($quotes->isEmpty())
      <div class="empty">{{ __('No quote requests yet.') }}</div>
    @else
      <table class="adm">
        <thead><tr><th>{{ __('Buyer') }}</th><th>{{ __('Listing') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        <tbody>
        @foreach ($quotes as $q)
          <tr wire:key="q-{{ $q->id }}">
            <td>
              <div style="font-weight:600">{{ $q->buyer_name }}@if ($q->buyer_company) · {{ $q->buyer_company }}@endif</div>
              <div class="mono" style="font-size:12px"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $q->buyer_phone) }}">{{ $q->buyer_phone }}</a>@if ($q->buyer_email) · {{ $q->buyer_email }}@endif</div>
              @if ($q->message)<div style="font-size:12.5px;color:var(--ink-2);margin-top:4px;white-space:pre-line">{{ $q->message }}</div>@endif
              <div class="mono" style="font-size:11px;color:var(--muted);margin-top:3px">{{ $q->created_at->format('d.m.Y H:i') }} · {{ strtoupper($q->locale) }} · {{ $q->sourceLabel() }}</div>
            </td>
            <td style="min-width:220px">{{ $q->listing?->t('name') }}</td>
            <td class="num">{{ $q->amountText() }}</td>
            <td><span @class(['badge', 'badge-warn' => $q->status->value === 'new', 'badge-info' => $q->status->value === 'in_progress', 'badge-ok' => $q->status->value === 'agreed', 'badge-line' => $q->status->value === 'cancelled'])>{{ $q->status->icon() }} {{ $q->status->label() }}</span>
              @if ($q->status->isOpen() && $q->followed_up_at)<div class="mono" style="font-size:10.5px;color:#b0451a;margin-top:4px">{{ __('Asked for an update :date', ['date' => $q->followed_up_at->format('d.m')]) }}</div>@endif</td>
            <td><div class="acts">
              @foreach ($q->status->next() as $next)
                <button @class(['act', 'act-ok' => $next->value === 'agreed', 'act-no' => $next->value === 'cancelled', 'act-view' => $next->value === 'in_progress']) wire:click="setStatus({{ $q->id }}, '{{ $next->value }}')">{{ $next->icon() }} {{ $next->label() }}</button>
              @endforeach
            </div></td>
          </tr>
        @endforeach
        </tbody>
      </table>
      <div class="pad">{{ $quotes->links() }}</div>
    @endif
  </div>

  {{-- Feedback from box labels: buyers scan the QR code on a box and write to the seller. --}}
  <div class="tcard">
    <div class="tcard-head"><div><h2>💬 {{ __('Feedback from box labels') }}</h2>
      <p>{{ __('Buyers who scan the QR code on your box labels can leave feedback and their mobile number. Only you see it.') }}</p></div></div>
    @forelse ($feedback as $f)
      <div class="pad fb-row" wire:key="fb-{{ $f->id }}">
        <div class="fb-top">
          <b>{{ $f->listing?->t('name') }}</b>
          <span class="mono">№ {{ $f->listing ? \App\Support\BoxLabels::batchNumber($f->listing) : '—' }}@if ($f->box) · {{ __('Box') }} {{ $f->box }}@endif · {{ $f->created_at->format('d.m.Y H:i') }}</span>
        </div>
        @if ($f->stars())<div class="fb-stars-ro" aria-label="{{ $f->rating }} / 5">{{ $f->stars() }}</div>@endif
        <p>{{ $f->message }}</p>
        <a class="mono" href="tel:{{ preg_replace('/[^0-9+]/', '', $f->phone) }}">📞 {{ $f->phone }}</a>
      </div>
    @empty
      <div class="pad"><span class="hint">{{ __('No feedback yet. Print box labels for your batches: each one has a QR code.') }}</span></div>
    @endforelse
  </div>
</div>
