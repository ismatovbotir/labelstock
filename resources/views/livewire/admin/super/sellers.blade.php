<div>
@if ($checking)
  {{-- Verification panel: check the INN on the tax site, call the company, record the VAT status. --}}
  <form class="tcard verify-card" wire:submit="approve">
    <div class="tcard-head"><div><h2>{{ __('Verify :seller', ['seller' => $checking->name]) }}</h2>
      <p>{{ __('Check the INN on the tax site (my.soliq.uz), call the company, then record whether it pays VAT.') }}</p></div>
      <button type="button" class="btn btn-ghost btn-sm" wire:click="cancelCheck">{{ __('Cancel') }}</button></div>
    <div class="pad form-grid">
      <div class="field"><span>{{ __('Company') }}</span><div><b>{{ $checking->name }}</b> · {{ $checking->location() }}<br>
        <span class="mono" style="font-size:12px">{{ $checking->phone }} · {{ $checking->email }}</span></div></div>
      <label class="field"><span>{{ __('INN') }} <em>*</em></span>
        <input class="input mono" wire:model.blur="inn" wire:change="lookupRegister" inputmode="numeric" maxlength="20" placeholder="123456789">
        <small>{{ __('9 digits for a company, 14 (PINFL) for an individual entrepreneur.') }}</small>
        @error('inn') <span class="err">{{ $message }}</span> @enderror</label>
      @if ($register)
        <div class="field full register-box">
          <span>{{ __('Business register (hippo.uz)') }}</span>
          @if (isset($register['error']))<div class="err">{{ $register['error'] }}</div>
          @else
            <div><b>{{ $register['name'] }}</b>@if ($register['name'] !== $checking->name) <em class="mono" style="color:#b25e00">≠ {{ __('differs from the name the seller typed') }}</em>@endif</div>
            <div class="mono" style="font-size:12px">
              @if ($register['director']){{ __('Director') }}: {{ $register['director'] }} · @endif
              @if ($register['address']){{ $register['address'] }} · @endif
              {{ __('VAT status') }}: {{ $register['vatPayer'] === null ? '—' : ($register['vatPayer'] ? __('VAT payer') : __('Not a VAT payer')) }}
            </div>
          @endif
        </div>
      @endif
      <div class="field full"><span>{{ __('VAT status') }} <em>*</em></span>
        <div class="vat-choice">
          <label @class(['on' => $vat === 'yes'])><input type="radio" wire:model.live="vat" value="yes"> {{ __('VAT payer') }}</label>
          <label @class(['on' => $vat === 'no'])><input type="radio" wire:model.live="vat" value="no"> {{ __('Not a VAT payer') }}</label>
        </div>
        @error('vat') <span class="err">{{ $message }}</span> @enderror</div>
      <label class="field full"><span>{{ __('Note (internal)') }}</span>
        <input class="input" wire:model="note" maxlength="500" placeholder="{{ __('e.g. called the director, documents OK') }}"></label>
      <div class="btn-row full"><button class="btn btn-primary btn-sm" type="submit">{{ __('Verify and accept the seller') }}</button></div>
    </div>
  </form>
@endif

<div class="tcard">
  <div class="tcard-head">
    <div><h2>{{ __('Sellers') }}</h2>
      <p>{{ __('Labels are free to list. Other categories: 3 months free from the seller\'s first approved listing there, then :price so\'m per month; unpaid sellers keep those listings, but buyers can\'t see them.', ['price' => $price]) }}</p></div>
  </div>
  @if ($notice) <div class="pad"><div class="flash">{{ $notice }}</div></div> @endif
  <table class="adm">
    <thead><tr><th>{{ __('Company') }}</th><th>{{ __('Contact') }}</th><th>{{ __('Listings') }}</th><th>{{ __('Status') }}</th><th>{{ __('Subscription') }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($sellers as $s)
      @php $state = $s->subscriptionState(); @endphp
      <tr wire:key="seller-{{ $s->id }}">
        <td>@if ($s->logoUrl())<img class="seller-logo" src="{{ $s->logoUrl() }}" alt="">@endif<b>{{ $s->name }}</b><div class="mono" style="font-size:11px;color:var(--muted)">{{ $s->location() }} · {{ trans_choice(':count login|:count logins', $s->users_count) }}</div></td>
        <td class="mono" style="font-size:12px">{{ $s->email }}<br>{{ $s->phone }}</td>
        <td class="num">{{ $s->listings_count }}</td>
        <td><span @class(['st', 'st-approved' => $s->status === 'verified', 'st-pending' => $s->status === 'pending', 'st-rejected' => $s->status === 'blocked'])>{{ __(ucfirst($s->status)) }}</span>
          @if ($s->inn)<div class="mono" style="font-size:11px;margin-top:4px">{{ __('INN') }} {{ $s->inn }}</div>@endif
          @if ($s->vat_payer !== null)<div class="mono" style="font-size:11px;color:var(--muted)">{{ $s->vat_payer ? __('VAT payer') : __('Not a VAT payer') }}</div>@endif
          @if ($s->verified_at)<div class="mono" style="font-size:10.5px;color:var(--faint)" title="{{ $s->verification_note }}">{{ $s->verified_at->translatedFormat('j M Y') }}@if ($s->verifier) · {{ $s->verifier->name }}@endif</div>@endif</td>
        <td>
          <span @class(['st', 'st-draft' => $state === 'not_started', 'st-sold' => $state === 'trial', 'st-approved' => $state === 'active', 'st-expired' => $state === 'expired'])>
            {{ ['not_started' => __('Free period not started'), 'trial' => __('Free trial'), 'active' => __('Paid'), 'expired' => __('Unpaid')][$state] }}
          </span>
          <div class="mono" style="font-size:11px;color:var(--muted);margin-top:3px">
            @if ($state === 'not_started'){{ __('no paid-category listing yet') }}@else{{ $state === 'expired' ? __('ended') : __('until') }} {{ $s->paid_until?->translatedFormat('j M Y') ?? '—' }}@endif
            @if ($s->payments->isNotEmpty()) · {{ trans_choice(':count payment|:count payments', $s->payments->count()) }} @endif
          </div>
        </td>
        <td><div class="acts">
          <button class="act act-ok" wire:click="recordPayment({{ $s->id }})"
                  wire:confirm="{{ __('Record a payment of :price so\'m from :seller and extend by one month?', ['price' => $price, 'seller' => $s->name]) }}">{{ __('+1 month paid') }}</button>
          @if ($s->status === 'pending') <button class="act act-ok" wire:click="check({{ $s->id }})">{{ __('Verify') }}</button>
          @elseif ($s->status === 'verified') <button class="act act-view" wire:click="check({{ $s->id }})">{{ __('Re-check') }}</button> @endif
          @if ($s->status !== 'blocked') <button class="act act-no" wire:click="setStatus({{ $s->id }}, 'blocked')" wire:confirm="{{ __('Block this seller?') }}">{{ __('Block') }}</button>
          @else <button class="act act-view" wire:click="setStatus({{ $s->id }}, 'unblock')">{{ __('Unblock') }}</button> @endif
        </div></td>
      </tr>
    @empty
      <tr><td colspan="6" class="empty">{{ __('No sellers yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
</div>
