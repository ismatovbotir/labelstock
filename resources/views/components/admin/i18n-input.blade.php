{{-- One text field in every site language. uz is the default (required when $required). --}}
@props(['model', 'label', 'required' => false, 'placeholder' => '', 'live' => false])
@php $locales = config('labelstock.locales'); @endphp
<div class="field full i18n">
  <span>{{ $label }} @if ($required)<em>*</em>@endif</span>
  <div class="i18n-grid">
    @foreach ($locales as $code => $langName)
      <label class="i18n-row" wire:key="{{ $model }}-{{ $code }}">
        <b title="{{ $langName }}">{{ strtoupper($code) }}</b>
        <input class="input" @if ($live && $loop->first) wire:model.live.debounce.300ms="{{ $model }}.{{ $code }}" @else wire:model="{{ $model }}.{{ $code }}" @endif
               placeholder="{{ $loop->first ? $placeholder : '' }}" lang="{{ $code }}">
      </label>
      @error("{$model}.{$code}") <span class="err">{{ $message }}</span> @enderror
    @endforeach
  </div>
</div>
