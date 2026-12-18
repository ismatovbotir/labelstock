{{-- Quick sell box labels (2026-12-18): one 58 × 40 mm label per box of every roll-goods item; the offer link is the key.
     $token, $items (OfferBoxLabelsController::listings). --}}
@if ($items->isNotEmpty())
  <form method="GET" action="{{ route('offer.box-labels', $token) }}" target="_blank" class="offer-boxlbl">
    <p class="hint">{{ __('58 × 40 mm, one label per box: batch, box number, what a box holds and a QR code to the batch.') }}</p>
    <ul>
      @foreach ($items as $l)
        <li wire:key="obl-{{ $l->id }}">
          <span class="nm">{{ $l->t('name') }}<small class="mono">№ {{ \App\Support\BoxLabels::batchNumber($l) }}</small></span>
          <label><input class="input mono" type="number" name="boxes[{{ $l->id }}]" min="0" max="{{ \App\Support\BoxLabels::MAX }}"
                        value="{{ \App\Support\BoxLabels::boxCount($l) ?? 1 }}" aria-label="{{ __('Number of boxes') }}"><span>{{ __('boxes') }}</span></label>
        </li>
      @endforeach
    </ul>
    <div class="offer-boxlbl-btns">
      <button type="submit" name="mode" value="print" class="btn btn-primary">🖨 {{ __('Print box labels') }}</button>
      <button type="submit" name="mode" value="download" class="btn btn-ghost">⬇ {{ __('Download PDF') }}</button>
    </div>
  </form>
@endif
