{{-- Label colour: a select of common colours (with a swatch), or "Other colour…": the picker (#hex) and/or a Pantone number. --}}
@props(['model'])
@php
  $common = [
      '#E53935' => __('Red'), '#F57C00' => __('Orange'), '#FDD835' => __('Yellow'), '#43A047' => __('Green'),
      '#1E88E5' => __('Blue'), '#1A237E' => __('Dark blue'), '#8E24AA' => __('Purple'), '#EC407A' => __('Pink'),
      '#6D4C41' => __('Brown'), '#9E9E9E' => __('Grey'), '#111111' => __('Black'), '#C0C0C0' => __('Silver'),
      '#C9A227' => __('Gold'), '#D4FF00' => __('Fluorescent'),
  ];
@endphp
<div class="color-code" x-data="{ v: $wire.get('{{ $model }}') ?? '', other: false, common: @js(array_keys($common)),
      get hex() { const m = String(this.v ?? '').match(/#[0-9a-f]{6}/i); return m ? m[0].toUpperCase() : null },
      get choice() { if (!this.v && !this.other) return ''; return !this.other && this.common.includes(String(this.v).toUpperCase()) ? String(this.v).toUpperCase() : 'other' },
      choose(c) { if (c === 'other') { this.other = true; if (this.common.includes(String(this.v ?? '').toUpperCase())) this.v = '' } else { this.other = false; this.v = c } },
      init() { this.$watch('v', val => $wire.set('{{ $model }}', val)) },
      pick(h) { const rest = String(this.v ?? '').replace(/\s*#[0-9a-f]{6}/ig, '').trim(); this.v = (rest ? rest + ' ' : '') + h.toUpperCase() } }">
  <div class="cc-select">
    <i class="cc-dot" :style="hex ? 'background:' + hex : ''" :class="{ 'no-hex': !hex }"></i>
    <select class="select input" :value="choice" @change="choose($event.target.value)" aria-label="{{ __('Colour') }}">
      <option value="">—</option>
      @foreach ($common as $hex => $name)
        <option value="{{ $hex }}">{{ $name }}</option>
      @endforeach
      <option value="other">{{ __('Other colour…') }}</option>
    </select>
  </div>
  <div class="cc-other" x-show="choice === 'other'" x-cloak>
    <label class="swatch" :style="hex ? 'background:' + hex : ''" :class="{ 'no-hex': !hex }" title="{{ __('Other colour: open the picker') }}">
      <input type="color" :value="hex || '#e8531b'" @input="pick($event.target.value)" aria-label="{{ __('Other colour: open the picker') }}">
    </label>
    <input class="input" x-model.debounce.400ms="v" maxlength="40" placeholder="{{ __('Pantone 186 C or #C8102E') }}" aria-label="{{ __('Colour code') }}">
  </div>
  <small class="hint" x-show="choice === 'other'" x-cloak>{{ __('Pick the colour or type the Pantone number (both are fine).') }}</small>
</div>
