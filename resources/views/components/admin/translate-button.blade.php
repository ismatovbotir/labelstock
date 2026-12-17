{{-- "Fill missing translations with Claude" + result message. --}}
@props(['notice' => null])
<div class="full translate-bar">
  <button type="button" class="btn btn-ghost btn-sm" wire:click="translate" wire:loading.attr="disabled" wire:target="translate">
    <span wire:loading.remove wire:target="translate">✦ {{ __('Fill missing translations (Claude)') }}</span>
    <span wire:loading wire:target="translate">{{ __('Translating…') }}</span>
  </button>
  @error('translate') <span class="err">{{ $message }}</span> @enderror
  @if ($notice) <small>{{ $notice }}</small> @endif
</div>
