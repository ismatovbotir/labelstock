{{-- "Box labels": print 58 × 40 mm labels for the boxes of this roll-goods batch (App\Support\BoxLabels). No JS needed. --}}
@if (\App\Support\BoxLabels::applies($l))
  @php $count = \App\Support\BoxLabels::boxCount($l); @endphp
  {{-- One open at a time; a click outside or Escape closes it. --}}
  <details class="boxlbl" wire:key="boxlbl-{{ $l->id }}" x-data
           x-on:toggle="if ($el.open) document.querySelectorAll('details.boxlbl[open]').forEach(d => d !== $el && (d.open = false))"
           x-on:click.outside="$el.open = false">
    <summary class="act act-no">🏷 {{ __('Box labels') }}</summary>
    @if (\App\Support\TelegramCabinet::active())
    {{-- In the Telegram web app: the PDF is made on the server and sent to the chat. --}}
    <form method="POST" action="{{ route('admin.listings.box-labels.telegram', $l) }}" class="boxlbl-pop">@csrf
      <div class="boxlbl-head"><b>🏷 {{ __('Box labels') }}</b>
        <button type="button" class="boxlbl-x" aria-label="{{ __('Close') }}" onclick="this.closest('details').open = false">×</button></div>
      <small>{{ __('58 × 40 mm, one label per box: batch, box number, what a box holds and a QR code to the batch.') }}</small>
      <small>{{ trans_choice(':count label|:count labels', min(\App\Support\BoxLabels::MAX, $count ?? 1)) }}@unless ($count) · {{ __('No packing given: one box.') }}@endunless</small>
      <div class="boxlbl-btns"><button type="submit" class="btn btn-primary">📨 {{ __('Send PDF to my Telegram') }}</button></div>
    </form>
    @else
    <form method="GET" action="{{ route('admin.listings.box-labels', $l) }}" target="_blank" class="boxlbl-pop"
          x-on:keydown.escape="$el.closest('details').open = false">
      <div class="boxlbl-head"><b>🏷 {{ __('Box labels') }}</b>
        <button type="button" class="boxlbl-x" aria-label="{{ __('Close') }}" title="{{ __('Close') }}"
                onclick="this.closest('details').open = false">×</button></div>
      <small>{{ __('58 × 40 mm, one label per box: batch, box number, what a box holds and a QR code to the batch.') }}</small>
      <label><span>{{ __('Number of boxes') }}</span>
        <input class="input mono" type="number" name="boxes" min="1" max="{{ \App\Support\BoxLabels::MAX }}" value="{{ $count ?? 1 }}" required></label>
      <label><span>{{ __('Start from box №') }}</span>
        <input class="input mono" type="number" name="from" min="1" value="1"></label>
      <div class="boxlbl-btns">
        <button type="submit" name="mode" value="print" class="btn btn-primary">🖨 {{ __('Print') }}</button>
        <button type="submit" name="mode" value="download" class="btn">⬇ {{ __('Download PDF') }}</button>
      </div>
    </form>
    @endif
  </details>
@endif
