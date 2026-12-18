{{-- One text field in every site language. uz is the default (required when $required). --}}
@props(['model', 'label', 'required' => false, 'placeholder' => '', 'live' => false, 'rows' => null, 'hint' => null])
@php $locales = config('labelstock.locales'); @endphp
<div class="field full i18n">
  <span>{{ $label }} @if ($required)<em>*</em>@endif</span>
  <div class="i18n-grid">
    @foreach ($locales as $code => $langName)
      <label class="i18n-row" wire:key="{{ $model }}-{{ $code }}">
        <b title="{{ $langName }}">{{ strtoupper($code) }}</b>
        @if ($rows)
        <textarea class="input" rows="{{ $rows }}" @if ($live) wire:model.live.debounce.400ms="{{ $model }}.{{ $code }}" @else wire:model="{{ $model }}.{{ $code }}" @endif
               placeholder="{{ $loop->first ? $placeholder : '' }}" lang="{{ $code }}"></textarea>
        @else
        <input class="input" @if ($live && ($loop->first || $live === 'all')) wire:model.live.debounce.300ms="{{ $model }}.{{ $code }}" @else wire:model="{{ $model }}.{{ $code }}" @endif
               placeholder="{{ $loop->first ? $placeholder : '' }}" lang="{{ $code }}">
        @endif
      </label>
      @error("{$model}.{$code}") <span class="err">{{ $message }}</span> @enderror
    @endforeach
  </div>
  @if ($hint)<small class="hint">{{ $hint }}</small>@endif
</div>
