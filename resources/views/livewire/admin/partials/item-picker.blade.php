{{-- Step 1 for labels: find the global item (shared by every seller) or create a new one. --}}
@php $picked = $this->pickedItem; @endphp
<div class="full item-picker" wire:key="item-picker">
  @if ($picked)
    <div class="ip-picked">
      <span class="ip-check" aria-hidden="true">✓</span>
      <div><small>{{ __('Item') }}</small><b>{{ $picked->t('name') }}</b>
        <small>{{ $picked->isApproved() ? __('Your batch will be added to this item.') : __('New item: reviewed together with your batch.') }}</small></div>
      @unless ($editingListing && $editingListing->status->value === 'approved')
        <button type="button" class="btn btn-ghost btn-sm" wire:click="unpickItem">{{ __('Choose another') }}</button>
      @endunless
    </div>
  @else
    @php $matches = $this->itemMatches(); $key = $this->itemKey(); @endphp
    <div class="ip-head"><b>{{ __('Find your item') }}</b>
      <small>{{ __('Fill the item fields below (size, shape, material, colour, adhesive, liner). Items already on LabelStock that match appear here: pick yours so every seller’s batches of the same label are shown together.') }}</small></div>
    @php
      $own = $matches->where('owned', true)->take(5);
      $others = $matches->where('owned', false);
    @endphp
    @foreach ([[__('Your items'), $own, false], [__('Other items on LabelStock'), $others, true]] as [$title, $list, $scroll])
      @continue ($list->isEmpty())
      <div class="ip-group"><small class="ip-title">{{ $title }} ({{ $list->count() }})</small>
        <ul @class(['ip-list', 'ip-scroll' => $scroll])>
          @foreach ($list as $m)
            <li wire:key="ipm-{{ $m->id }}" @class(['exact' => $key && $m->key === $key])>
              <div><b>{{ $m->t('name') }}</b>
                <small>@if ($key && $m->key === $key)<em>{{ __('Exact match') }}</em> · @endif{{ trans_choice(':count live batch|:count live batches', $m->live_batches_count, ['count' => $m->live_batches_count]) }}@unless ($m->isApproved()) · {{ __('your new item, in review') }}@endunless</small></div>
              <button type="button" class="btn btn-sm {{ $key && $m->key === $key ? 'btn-primary' : 'btn-ghost' }}" wire:click="pickItem({{ $m->id }})">{{ __('This is it') }}</button>
            </li>
          @endforeach
        </ul>
      </div>
    @endforeach
    @if ($key && ! $matches->contains('key', $key))
      <div class="ip-new">{{ __('No item with exactly these values yet. A new item will be created and reviewed together with your batch.') }}</div>
    @elseif (! $key && $matches->isEmpty())
      <div class="ip-new muted">{{ __('No matching items yet. Keep filling the fields.') }}</div>
    @endif
  @endif
</div>
