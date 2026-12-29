{{-- One category attribute as a form field. Needs $a (Attribute); uses the ListingFields trait's computed values. --}}
@php $single = $this->chosenShape?->hasSingleSize(); $round = $this->chosenShape?->isRound(); @endphp
@php $tag = $a->type->value === 'multiselect' || $a->code === 'label_color_code' ? 'div' : 'label'; @endphp
<{{ $tag }} @class(['field', 'full' => in_array($a->type->value, ['shape', 'size', 'multiselect'], true)]) wire:key="val-{{ $a->category_id }}-{{ $a->id }}">
  <span>{{ \App\Support\SupplyForm::fieldName($a, $this->isFanfold()) }} @if ($a->is_required)<em>*</em>@endif @if ($a->in_name)<span style="color:var(--accent)" title="{{ __('Used in the listing name') }}">★</span>@endif</span>
  @switch($a->type->value)
    @case('select')
      <select class="select" wire:model.live="values.{{ $a->id }}">
        {{-- A required field with a default (label colour = White) can't be left empty. --}}
        @unless ($a->is_required && $a->default_value !== null)<option value="">—</option>@endunless
        @foreach ($a->options as $o) <option value="{{ $o->id }}">{{ $o->t('value') }}</option> @endforeach
      </select>
      @php $otherOpt = \App\Support\Brands::otherOption($a); @endphp
      @if ($otherOpt && (int) ($values[$a->id] ?? 0) === $otherOpt->id)
        <input class="input other-name" wire:model.blur="otherTexts.{{ $a->id }}" maxlength="80" placeholder="{{ __('Type the name') }}" aria-label="{{ __('Type the name') }}">
      @endif
      @if ($a->code === \App\Support\Brands::codeFor($this->category) && blank($values[$a->id] ?? null) && ($own = auth()->user()?->seller?->brand))
        <small>{{ __('Left empty, buyers see your brand: :brand', ['brand' => $own]) }}</small>
      @endif
      @if ($a->code === 'black_mark' && \App\Support\DependentFields::derived($this->fields, 'mark_pitch'))<small>{{ __('The mark step is the label height; it is filled in for you.') }}</small>@endif
      @if ($a->code === \App\Support\RibbonKnowledge::CODE && ($rk = \App\Support\RibbonKnowledge::forOption($a->options->firstWhere('id', (int) ($this->values[$a->id] ?? 0)))))
        <small class="ribbon-know">{{ __('Prints on') }}: <b>{{ implode(', ', $rk['media']) }}</b>. {{ $rk['use'] }}. {{ __('Buyers see this automatically.') }}</small>
      @endif
      @break
    @case('multiselect')
      {{-- Several options at once: chips that toggle. --}}
      <div class="multi-pick" role="group" aria-label="{{ $a->t('name') }}">
        @foreach ($a->options as $o)
          <label wire:key="mo-{{ $a->id }}-{{ $o->id }}">
            <input type="checkbox" value="{{ $o->id }}" wire:model.live="values.{{ $a->id }}"> {{ $o->t('value') }}</label>
        @endforeach
      </div>
      @error("values.{$a->id}.*") <span class="err">{{ $message }}</span> @enderror
      @break
    @case('shape')
      {{-- Picture picker: each shape drawn on its tile (a native select can't show images). --}}
      @php $picked = (int) ($values[$a->id] ?? 0); @endphp
      <div class="shape-picker" role="radiogroup" aria-label="{{ $a->t('name') }}">
        @foreach ($this->shapes as $s)
          <label @class(['shape-opt', 'on' => $picked === $s->id]) wire:key="shape-opt-{{ $a->id }}-{{ $s->id }}" title="{{ $s->label() }}">
            <input type="radio" name="shape-{{ $a->id }}" value="{{ $s->id }}" wire:model.live="values.{{ $a->id }}">
            <span class="thumb" aria-hidden="true"><x-admin.label-layout :shape="$s" :w="$s->hasSingleSize() ? 30 : ($s->width_mm ?: 46)" :h="$s->hasSingleSize() ? 30 : ($s->height_mm ?: 30)" :liner="false" :dims="false" /></span>
            <span class="nm">{{ $s->label() }}</span>
          </label>
        @endforeach
      </div>
      @break
    @case('size')
      <div class="size-input">
        <div class="size-part"><small>{{ $round ? __('Diameter') : ($single ? __('Side') : __('Width')) }}</small>
          <div class="input-unit"><input class="input" type="number" step="0.1" min="1" placeholder="{{ $round ? __('Diameter') : ($single ? __('Side') : __('Width')) }}" wire:model.live.debounce.400ms="values.{{ $a->id }}.w"><b>mm</b></div></div>
        @unless ($single)
          <span>×</span>
          <div class="size-part"><small>{{ __('Height') }}</small>
            <div class="input-unit"><input class="input" type="number" step="0.1" min="1" placeholder="{{ __('Height') }}" wire:model.live.debounce.400ms="values.{{ $a->id }}.h"><b>mm</b></div></div>
        @endunless
      </div>
      @error("values.{$a->id}.w") <span class="err">{{ $message }}</span> @enderror
      @error("values.{$a->id}.h") <span class="err">{{ $message }}</span> @enderror
      @break
    @case('number')
      @php $hint = $this->numberPlaceholder($a); $choices = \App\Support\NumberChoices::for($this->fields, $a, $values); @endphp
      @if ($choices)
      <x-number-choice :model="'values.'.$a->id" :choices="$choices" :value="$values[$a->id] ?? null" :unit="$a->unit ? __($a->unit) : null" :aria-label="$a->t('name')" />
      @else
      <div class="input-unit"><input class="input" type="number" step="any" min="0" @if ($hint !== null) placeholder="{{ $hint }}" @endif wire:model.live.debounce.400ms="values.{{ $a->id }}">@if ($a->unit)<b>{{ __($a->unit) }}</b>@endif</div>
      @endif
      @if ($a->code === 'gap')<small>{{ __('0 = no gap (labels touch)') }}</small>@endif
      @if ($a->code === 'labels_across')<small>{{ __('How many labels side by side across the liner (1 = one column).') }}</small>@endif
      @break
    @default
      @if ($a->code === 'label_color_code')
        <x-color-code :model="'values.'.$a->id" />
      @elseif ($a->code === 'description')
        <textarea class="input" rows="3" wire:model.blur="values.{{ $a->id }}" maxlength="255" placeholder="{{ __('What it is, what it fits, what is included…') }}"></textarea>
      @else
        <input class="input" wire:model.live.debounce.400ms="values.{{ $a->id }}" maxlength="120">
      @endif
  @endswitch
  @error("values.{$a->id}") <span class="err">{{ $message }}</span> @enderror
</{{ $tag }}>
