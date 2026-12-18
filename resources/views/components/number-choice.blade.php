{{--
  A number picked from standard values (thermal paper density), with "Other…" opening a number box.
  The Livewire property ($model) keeps a plain number either way. App\Support\NumberChoices.
--}}
@props(['model', 'choices', 'value' => null, 'unit' => null])
@php
  $sel = \App\Support\NumberChoices::key($value);
  $keys = array_map(fn ($c) => \App\Support\NumberChoices::key($c), $choices);
  $custom = $sel !== '' && ! in_array($sel, $keys, true);
@endphp
{{-- Keyed by the list: another purpose gives a fresh picker (a value not on the new list opens the number box). --}}
<div class="number-choice" wire:key="nc-{{ $model }}-{{ implode('-', $keys) }}" x-data="{ custom: @js($custom) }">
  <select class="select" x-show="! custom" aria-label="{{ $attributes->get('aria-label') }}"
          x-on:change="if ($event.target.value === 'other') { custom = true; $nextTick(() => $refs.n.focus()) } else { $wire.set(@js($model), $event.target.value) }">
    <option value="" @selected($sel === '')>—</option>
    @foreach ($keys as $k)<option value="{{ $k }}" @selected($sel === $k)>{{ $k }}@if ($unit) {{ $unit }}@endif</option>@endforeach
    <option value="other">{{ __('Other…') }}</option>
  </select>
  <div class="input-unit" x-show="custom" x-cloak>
    <input x-ref="n" class="input mono" type="number" step="any" min="0" inputmode="decimal" wire:model.live.debounce.400ms="{{ $model }}">@if ($unit)<b>{{ $unit }}</b>@endif
  </div>
  <button type="button" class="nc-back" x-show="custom" x-cloak x-on:click="custom = false">{{ __('Standard values') }}</button>
</div>
