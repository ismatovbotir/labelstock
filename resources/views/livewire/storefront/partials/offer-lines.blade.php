{{-- Quick offer items (used by /sell and the offer page): fill the form, press Add; the item joins the list below. --}}
<div class="offer-lines">
  @php $line = $draft; @endphp
    @php
      $cat = $lineCategories->firstWhere('id', (int) ($line['category'] ?? 0));
      $units = \App\Support\Units::for($cat, $line['values'] ?? []);
      $ask = \App\Services\QuickOffer::packingQuestions($units);
      $unitPrice = \App\Services\QuickOffer::unitPrice($line);
      $qty = is_numeric($line['quantity'] ?? null) ? (int) $line['quantity'] : 0;
    @endphp
    <div class="offer-line offer-draft" wire:key="draft-form">
      <div class="ol-top">
        <label class="ol-cat"><span>{{ __('What are you selling?') }}</span>
          <select class="input" wire:model.live="draft.category">
            @foreach ($lineCategories as $c)
              <option value="{{ $c->id }}">{{ $c->parent_id ? '— ' : '' }}{{ $c->t('name') }}</option>
            @endforeach
          </select></label>
      </div>
      @error("draft.category")<span class="err">{{ $message }}</span>@enderror

      <div class="ol-fields">
        @php $fields = $lineFields[(int) ($line['category'] ?? 0)] ?? collect(); @endphp
        @foreach ($fields as $a)
          @continue (! \App\Support\DependentFields::active($fields, $a, $line['values'] ?? []))
          @php $key = "draft.values.{$a->id}"; $dependent = \App\Support\DependentFields::parentCode($a->code) !== null && ! \App\Support\DependentFields::hiddenByOption($a->code); @endphp
          <div @class(['ol-field', 'ol-wide' => in_array($a->code, ['label_color_code'], true) || $a->type->value === 'shape']) wire:key="df-{{ $line['category'] }}-{{ $a->id }}">
            <span>{{ $a->t('name') }}@if ($a->is_required || $dependent)<em>*</em>@endif</span>
            @if ($a->code === 'label_color_code')
              <x-color-code :model="$key" />
            @else
            @switch($a->type->value)
              @case('shape')
                {{-- Same picture tiles as the cabinet form. --}}
                @php $picked = (int) ($line['values'][$a->id] ?? 0); @endphp
                <div class="shape-picker" role="radiogroup" aria-label="{{ $a->t('name') }}">
                  @foreach ($lineShapes as $s)
                    <label @class(['shape-opt', 'on' => $picked === $s->id]) wire:key="ol-shape-{{ $a->id }}-{{ $s->id }}" title="{{ $s->label() }}">
                      <input type="radio" name="ol-shape-{{ $a->id }}" value="{{ $s->id }}" wire:model.live="{{ $key }}">
                      <span class="thumb" aria-hidden="true"><x-admin.label-layout :shape="$s" :w="$s->hasSingleSize() ? 30 : ($s->width_mm ?: 46)" :h="$s->hasSingleSize() ? 30 : ($s->height_mm ?: 30)" :liner="false" :dims="false" /></span>
                      <span class="nm">{{ $s->label() }}</span>
                    </label>
                  @endforeach
                </div>
                @break
              @case('size')
                @php $lineShape = $cat ? \App\Services\QuickOffer::lineShape($cat, $line) : null; @endphp
                <div class="size-in">
                  <input class="input mono" wire:model="{{ $key }}.w" inputmode="decimal" placeholder="{{ $lineShape?->hasSingleSize() ? 40 : 58 }}"
                    aria-label="{{ $lineShape?->isRound() ? __('Diameter') : ($lineShape?->hasSingleSize() ? __('Side') : __('Width')) }}">
                  @unless ($lineShape?->hasSingleSize())
                  <b>×</b>
                  <input class="input mono" wire:model="{{ $key }}.h" inputmode="decimal" placeholder="40" aria-label="{{ __('Height') }}">
                  @endunless
                </div>
                @if ($lineShape?->isRound())<small class="hint">{{ __('Diameter') }}, mm</small>@endif
                @break
              @case('select')
                <select class="input" wire:model.live="{{ $key }}">
                  <option value="">—</option>
                  @foreach ($a->options as $o)<option value="{{ $o->id }}">{{ $o->t('value') }}</option>@endforeach
                </select>
                @break
              @case('number')
                @if ($choices = \App\Support\NumberChoices::for($fields, $a, $line['values'] ?? []))
                  <x-number-choice :model="$key" :choices="$choices" :value="$line['values'][$a->id] ?? null" :unit="$a->unit ? __($a->unit) : null" :aria-label="$a->t('name')" />
                @else
                <div class="input-unit"><input class="input mono" wire:model="{{ $key }}" inputmode="decimal">@if ($a->unit)<b>{{ __($a->unit) }}</b>@endif</div>
                @endif
                @break
              @default
                <input class="input" wire:model="{{ $key }}" maxlength="120">
            @endswitch
            @endif
            @error($key)<span class="err">{{ $message }}</span>@enderror
            @error("$key.w")<span class="err">{{ $message }}</span>@enderror
          </div>
        @endforeach
      </div>

      <div class="ol-amount">
        <div class="ol-field ol-qty">
          <span>{{ __('Quantity') }}<em>*</em></span>
          <div class="qty-in">
            <input class="input mono" wire:model.live.debounce.500ms="draft.quantity" inputmode="numeric" placeholder="10" aria-label="{{ __('Quantity') }}">
            <select class="input" wire:model.live="draft.unit" wire:key="unit-{{ $line['category'] }}-{{ implode('-', $units) }}" aria-label="{{ __('Unit') }}">
              @foreach (\App\Support\Units::forQuantity($cat, $line['values'] ?? []) as $u)<option value="{{ $u }}">{{ __($u) }}</option>@endforeach
            </select>
          </div>
          @error("draft.quantity")<span class="err">{{ $message }}</span>@enderror
        </div>
        @if ($ask['per_roll'])
          <label class="ol-field"><span>{{ \App\Support\Units::wound($units) === 'stacks' ? __('In a stack') : __('In a roll') }}</span>
            <div class="input-unit"><input class="input mono" wire:model="draft.per_roll" inputmode="numeric" placeholder="1000"><b>{{ __($ask['per_roll']) }}</b></div>
            @error("draft.per_roll")<span class="err">{{ $message }}</span>@enderror</label>
        @endif
        @if ($ask['per_box'])
          <label class="ol-field"><span>{{ __('In a box') }}</span>
            <div class="input-unit"><input class="input mono" wire:model="draft.per_box" inputmode="numeric" placeholder="12"><b>{{ __($ask['per_box']) }}</b></div>
            @error("draft.per_box")<span class="err">{{ $message }}</span>@enderror</label>
        @endif
        <div class="ol-field ol-price">
          <span>{{ __('Price for the whole batch, UZS') }}<em>*</em></span>
          <input class="input mono" wire:model.live.debounce.500ms="draft.price" inputmode="decimal" placeholder="1 000 000" aria-label="{{ __('Price for the whole batch, UZS') }}">
          @if ($unitPrice && $qty > 0)
            <small class="hint mono">≈ {{ \App\Support\Packing::money($unitPrice, 'UZS') }} UZS {{ __('per :unit', ['unit' => __('unit.'.$line['unit'])]) }}</small>
          @endif
          @error("draft.price")<span class="err">{{ $message }}</span>@enderror
        </div>
      </div>

      <input class="input note" wire:model="draft.note" maxlength="60" placeholder="{{ __('Note: e.g. white, glossy, sealed boxes') }}" aria-label="{{ __('Note') }}">
      @error("draft.note")<span class="err">{{ $message }}</span>@enderror
      @error('draft')<span class="err">{{ $message }}</span>@enderror
      <div class="ol-add">
        <button type="button" class="btn btn-dark" wire:click="addLine" wire:loading.attr="disabled" wire:target="addLine">＋ {{ __('Add to the list') }}</button>
        <small class="hint">{{ __('The item goes to the list below and the form empties for the next one.') }}</small>
      </div>
    </div>

  {{-- Items added so far --}}
  <div class="offer-added" x-data x-on:offer-line-added.window="$nextTick(() => $el.querySelector('li:last-child')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }))">
    <h3>{{ __('Added items') }} <span class="cnt-badge">{{ count($lines) }}</span></h3>
    @forelse ($summaries as $i => $sum)
      @if ($loop->first)<ol>@endif
        <li wire:key="added-{{ $i }}-{{ md5(json_encode($lines[$i])) }}">
          <div class="oa-main">
            <b>{{ $sum['category'] }}</b> <span>{{ $sum['specs'] }}</span>
            <small>{{ $sum['amount'] }} · {{ $sum['price'] }}@if ($sum['note']) · {{ $sum['note'] }}@endif</small>
          </div>
          <div class="oa-acts">
            <button type="button" class="btn btn-ghost btn-sm" wire:click="editLine({{ $i }})">{{ __('Edit') }}</button>
            <button type="button" class="line-x" wire:click="removeLine({{ $i }})" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">✕</button>
          </div>
        </li>
      @if ($loop->last)</ol>@endif
    @empty
      <p class="hint">{{ __('Nothing added yet. Fill in the form above and press “Add to the list”.') }}</p>
    @endforelse
    @error('lines')<span class="err">{{ $message }}</span>@enderror
  </div>
</div>
