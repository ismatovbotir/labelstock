<div class="items-admin">
  <div class="params-bar">
    <label class="search search-sm">
      <x-admin.icon name="search" />
      <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Find an item…') }}">
    </label>
    <div class="pills">
      <button type="button" wire:click="$set('categorySlug', '')" @class(['pill', 'on' => $categorySlug === ''])>{{ __('All') }}</button>
      @foreach ($tops as $top)
        <button type="button" wire:click="$set('categorySlug', '{{ $top->slug }}')" @class(['pill', 'on' => $categorySlug === $top->slug])>
          <x-cat-icon :slug="$top->slug" /> {{ $top->t('name') }}</button>
      @endforeach
    </div>
    <div class="pills">
      <button type="button" wire:click="$set('status', '')" @class(['pill', 'on' => $status === ''])>{{ __('Any status') }}</button>
      <button type="button" wire:click="$set('status', 'pending')" @class(['pill', 'on' => $status === 'pending'])>{{ __('New') }}@if ($pending) <i class="mono">{{ $pending }}</i>@endif</button>
      <button type="button" wire:click="$set('status', 'approved')" @class(['pill', 'on' => $status === 'approved'])>{{ __('Approved') }}</button>
      <label @class(['pill', 'on' => $dupes])><input type="checkbox" wire:model.live="dupes" hidden> ⧉ {{ __('Same size, possible duplicates') }}</label>
    </div>
  </div>

  @if ($notice)<div class="flash" style="margin-bottom:14px">{{ $notice }}</div>@endif

  @if ($selectedItems->isNotEmpty())
    {{-- Merge panel: the ticked items side by side, differences marked; the kept item's values win. --}}
    @php
      $specs = $selectedItems->mapWithKeys(fn ($i) => [$i->id => $presenter->itemSpecs($i)->keyBy('code')]);
      $codes = $specs->flatMap(fn ($s) => $s->keys())->unique()->values();
    @endphp
    <section class="tcard merge-card">
      <div class="tcard-head">
        <div><h2>{{ __('Merge items') }}</h2>
          <p>{{ __('Pick the item to keep. The batches of the others move to it and take its values (their names change too); the others are deleted.') }}</p></div>
        <button type="button" class="btn btn-ghost btn-sm" wire:click="clearSelection">{{ __('Clear') }}</button>
      </div>
      <div class="merge-scroll">
        <table class="adm merge-table">
          <thead><tr><th></th>
            @foreach ($selectedItems as $i)
              <th wire:key="mh-{{ $i->id }}"><label class="keep"><input type="radio" wire:model.live="keepId" value="{{ $i->id }}">
                {{ $keepId === $i->id ? __('Keep') : __('Merge in') }}</label>
                <div class="mono muted" style="font-size:11px">#{{ $i->id }} · {{ trans_choice(':count batch|:count batches', $i->batches_count, ['count' => $i->batches_count]) }}</div></th>
            @endforeach
          </tr></thead>
          <tbody>
            @foreach ($codes as $code)
              @php $vals = $selectedItems->map(fn ($i) => $specs[$i->id][$code]['value'] ?? null); @endphp
              <tr @class(['diff' => $vals->unique()->count() > 1])>
                <th>{{ $specs->first(fn ($s) => isset($s[$code]))[$code]['label'] }}</th>
                @foreach ($selectedItems as $n => $i)<td @class(['kept' => $keepId === $i->id])>{{ $vals[$n] ?? '—' }}</td>@endforeach
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="pad btn-row">
        @if ($selectedItems->count() < 2)
          <span class="muted">{{ __('Tick one more item to merge.') }}</span>
        @elseif ($selectedItems->pluck('category_id')->unique()->count() > 1)
          <span class="err">{{ __('Only items of one category can be merged.') }}</span>
        @else
          <button type="button" class="btn btn-primary btn-sm" wire:click="merge"
            wire:confirm="{{ __('Merge :count items into the kept one? This can\'t be undone.', ['count' => $selectedItems->count()]) }}">
            {{ __('Merge :count items', ['count' => $selectedItems->count()]) }}</button>
          <span class="muted" style="font-size:12.5px">{{ __('Rows marked orange differ: the batches take the kept item\'s value.') }}</span>
        @endif
      </div>
    </section>
  @endif

  <div class="tcard">
    <div class="tcard-head"><div><h2>{{ __('Items') }}</h2>
      <p>{{ __('Each item is one label (size, shape, material, colour, adhesive, liner) shared by every seller\'s batches. Tick duplicates to merge them.') }}</p></div>
      <span class="muted mono" style="font-size:12px">{{ trans_choice(':count item|:count items', $items->total(), ['count' => $items->total()]) }}</span></div>
    <table class="adm items-table">
      <thead><tr><th></th><th>{{ __('Item') }}</th><th>{{ __('Batches') }}</th><th>{{ __('Sellers') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
      <tbody>
      @forelse ($items as $item)
        @php $drawing = $presenter->itemDrawing($item); @endphp
        <tr wire:key="item-{{ $item->id }}" @class(['picked' => in_array($item->id, $selected, true)])>
          <td class="pick"><input type="checkbox" wire:model.live="selected" value="{{ $item->id }}" aria-label="{{ __('Select') }}"></td>
          <td>
            <div class="item-row">
              <div class="item-thumb">@if ($drawing)
                <x-admin.label-layout :shape="$drawing['shape']" :w="$drawing['w']" :h="$drawing['h']" :across="1" :gap="0" :liner-color="$drawing['liner']" :face="$drawing['face'] ?? null" :dims="false" />
              @endif</div>
              <div>
                <b>{{ $item->t('name') }}</b>
                <div class="item-specs">
                  @foreach ($presenter->itemSpecs($item)->take(7) as $s)<span>{{ $s['value'] }}</span>@endforeach
                </div>
                <div class="mono muted" style="font-size:11px">#{{ $item->id }} ·
                  @if ($item->category->parent){{ $item->category->parent->t('name') }} › @endif{{ $item->category->t('name') }}
                  @if ($item->creator) · {{ __('added by :seller', ['seller' => $item->creator->name]) }}@endif</div>
              </div>
            </div>
          </td>
          <td class="num">{{ $item->batches_count }}@if ($item->live_count)<div class="mono" style="font-size:11px;color:var(--ok)">{{ __(':count live', ['count' => $item->live_count]) }}</div>@endif</td>
          <td class="num">{{ $item->sellers_count }}</td>
          <td><span @class(['st', 'st-approved' => $item->isApproved(), 'st-pending' => ! $item->isApproved()])>{{ $item->isApproved() ? __('Approved') : __('New') }}</span></td>
          <td class="actions">
            @if (! $item->isApproved())
              <button type="button" class="btn btn-ghost btn-sm" wire:click="approve({{ $item->id }})">{{ __('Approve') }}</button>
            @endif
            @if ($item->batches_count === 0)
              <button type="button" class="btn btn-ghost btn-sm" wire:click="delete({{ $item->id }})" wire:confirm="{{ __('Delete this item?') }}">{{ __('Delete') }}</button>
            @endif
            @if ($item->isApproved() && $item->live_count)
              <a class="btn btn-ghost btn-sm" href="{{ lroute('items.show', $item->slug) }}" target="_blank">{{ __('Open') }} ↗</a>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="muted pad">{{ __('Nothing found.') }}</td></tr>
      @endforelse
      </tbody>
    </table>
    @if ($items->hasPages())<div class="pad">{{ $items->links('admin.partials.pager') }}</div>@endif
  </div>
</div>
