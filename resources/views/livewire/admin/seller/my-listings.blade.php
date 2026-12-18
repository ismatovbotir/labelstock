<div class="tcard">
  <div class="tcard-head">
    <div><h2>{{ __('My listings') }}</h2><p>{{ __('Drafts and rejected listings can be edited and sent for review.') }}</p></div>
    <div class="btn-row">
      <select class="select" style="width:auto" wire:model.live="status">
        <option value="">{{ __('All statuses') }}</option>
        @foreach ($statuses as $s) <option value="{{ $s->value }}">{{ $s->label() }}</option> @endforeach
      </select>
      <a class="btn btn-primary btn-sm" href="{{ route('admin.listings.create') }}" wire:navigate>+ {{ __('Add listing') }}</a>
    </div>
  </div>
  @if ($notice) <div class="pad"><div class="flash">{{ $notice }}</div></div> @endif
  @if ($listings->isEmpty())
    <div class="empty">{{ __('No listings here yet.') }}</div>
  @else
    <table class="adm">
      <thead><tr><th>{{ __('Listing') }}</th><th>{{ __('Category') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Price') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
      <tbody>
      @foreach ($listings as $l)
        <tr wire:key="my-{{ $l->id }}">
          <td><div style="font-weight:600">{{ $l->t('name') }}</div>
            <div class="mono" style="font-size:11px;color:var(--muted)">/{{ $l->slug }}</div>
            @if ($l->status->value === 'rejected' && $l->rejection_reason)<div class="err">{{ __('Admin') }}: {{ $l->rejection_reason }}</div>@endif</td>
          <td>{{ $l->category->t('name') }}</td>
          <td class="num">{{ number_format($l->quantity) }} {{ __($l->unit) }}</td>
          <td class="num">{{ $l->price_on_request ? __('On request') : number_format((float) $l->price, 0, '.', ' ').' '.$l->currency }}</td>
          <td><x-admin.status :status="$l->status" /></td>
          <td><div class="acts">
            @if ($l->status->value === 'approved')
              <a class="act act-view" href="{{ route('listings.show', $l->slug) }}" target="_blank">{{ __('View') }} ↗</a>
            @endif
            @can('update', $l)
              <a class="act act-view" href="{{ route('admin.listings.edit', $l) }}" wire:navigate>{{ __('Edit') }}</a>
              <button class="act act-ok" wire:click="submit({{ $l->id }})">{{ __('Submit') }}</button>
            @endcan
            @include('livewire.admin.partials.box-labels-button')
          </div></td>
        </tr>
      @endforeach
      </tbody>
    </table>
    <div class="pad">{{ $listings->links('admin.partials.pager') }}</div>
  @endif
</div>
