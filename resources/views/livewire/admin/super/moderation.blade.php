<div class="tcard">
  <div class="tcard-head">
    <div><h2>{{ __('Listings') }}</h2><p>{{ __('Approve to publish on the storefront, or send back with a reason.') }}</p></div>
    <select class="select" style="width:auto" wire:model.live="status">
      @foreach ($statuses as $s) <option value="{{ $s->value }}">{{ $s->label() }}</option> @endforeach
    </select>
  </div>
  @if ($notice) <div class="pad"><div class="flash">{{ $notice }}</div></div> @endif
  @if ($listings->isEmpty())
    <div class="empty">{{ __('No listings with this status.') }}</div>
  @else
    <table class="adm">
      <thead><tr><th>{{ __('Listing') }}</th><th>{{ __('Seller') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Price') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
      <tbody>
      @foreach ($listings as $l)
        <tr wire:key="mod-{{ $l->id }}">
          <td>
            <div style="font-weight:600">{{ $l->t('name') }}</div>
            @if ($l->item)
              <div style="font-size:12px;margin:2px 0">{{ __('Item') }}: {{ $l->item->t('name') }}
                @unless ($l->item->isApproved())<span class="st st-pending">{{ __('New item') }}</span>@endunless</div>
            @endif
            <div class="mono" style="font-size:11px;color:var(--muted)">{{ $l->category->t('name') }} ·
              {{ $l->values->map(fn ($v) => $v->attribute->t('name').': '.($v->value_text ?: $v->option?->t('value') ?? $v->shape?->label() ?? $v->value_text ?? rtrim(rtrim((string) $v->value_number, '0'), '.')))->implode(' · ') }}</div>
            @if ($l->rejection_reason) <div class="err">{{ __('Reason') }}: {{ $l->rejection_reason }}</div> @endif
          </td>
          <td>{{ $l->seller->name }}
            @if (! $l->seller->hasActiveSubscription() && $l->category->requiresSubscription()) <div><span class="st st-expired">{{ __('Unpaid') }}</span></div> @endif</td>
          <td class="num">{{ number_format($l->quantity) }} {{ __($l->unit) }}</td>
          <td class="num">{{ $l->price_on_request ? __('On request') : number_format((float) $l->price, 0, '.', ' ').' '.$l->currency }}</td>
          <td><x-admin.status :status="$l->status" /></td>
          <td>
            @if ($l->status->value === 'pending')
              @if ($rejectingId === $l->id)
                <form wire:submit="reject" class="acts" style="flex-direction:column;align-items:stretch;min-width:220px">
                  <input class="input" wire:model="reason" placeholder="{{ __('Reason for the seller') }}" autofocus>
                  @error('reason') <span class="err">{{ $message }}</span> @enderror
                  <div class="acts"><button class="act act-no" type="button" wire:click="$set('rejectingId', null)">{{ __('Cancel') }}</button><button class="act act-ok" type="submit">{{ __('Send back') }}</button></div>
                </form>
              @else
                <div class="acts">
                  <button class="act act-ok" wire:click="approve({{ $l->id }})">{{ __('Approve') }}</button>
                  <button class="act act-no" wire:click="startReject({{ $l->id }})">{{ __('Reject') }}</button>
                </div>
              @endif
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
    <div class="pad">{{ $listings->links('admin.partials.pager') }}</div>
  @endif
</div>
