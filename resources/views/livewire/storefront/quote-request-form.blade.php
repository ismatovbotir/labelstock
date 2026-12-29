<div>
  @if ($sent)
    <div class="sent"><b>{{ __('Request sent') }}</b>{{ __('The seller will contact you by phone soon.') }}</div>
  @else
    {{-- Inside Telegram: send the signed web app data and prefill the name. --}}
    <form class="quote-form ym-hide-content" wire:submit="submit" x-data x-init="
      const tg = window.Telegram && window.Telegram.WebApp;
      if (tg && tg.initData) {
        $wire.tgInitData = tg.initData;
        const u = tg.initDataUnsafe.user || {};
        if (! $wire.buyer_name) $wire.buyer_name = [u.first_name, u.last_name].filter(Boolean).join(' ');
      }">
      @if ($unit === 'batch')
        {{-- Whole batch only: nothing to choose. --}}
        <div class="field"><span>{{ __('Quantity') }}</span>
          <div class="input fixed-unit">{{ __('Whole batch') }}: <b>{{ number_format((int) $listing->quantity, 0, '.', ' ') }} {{ __($listing->unit) }}</b></div>
          @error('quantity')<div class="err">{{ $message }}</div>@enderror</div>
      @else
      <label class="field"><span>{{ __('Quantity') }} <em>*</em></span>
        <div class="qty-unit"><input class="input" type="number" min="1" @if ($max) max="{{ $max }}" @endif wire:model="quantity"><b>{{ __($unit) }}</b></div>
        @if ($unit !== $listing->unit)<small>{{ __('Sold in :unit only.', ['unit' => __($unit)]) }}@if ($max) {{ __('Up to :n.', ['n' => number_format($max, 0, '.', ' ')]) }}@endif</small>@endif
        @error('quantity')<div class="err">{{ $message }}</div>@enderror
      </label>
      @endif
      <label class="field"><span>{{ __('Your name') }} <em>*</em></span>
        <input class="input" wire:model="buyer_name" autocomplete="name">
        @error('buyer_name')<div class="err">{{ $message }}</div>@enderror
      </label>
      <div class="row2">
        <label class="field"><span>{{ __('Phone') }} <em>*</em></span>
          <input class="input" type="tel" wire:model="buyer_phone" placeholder="+998 90 123 45 67" autocomplete="tel">
          @error('buyer_phone')<div class="err">{{ $message }}</div>@enderror
        </label>
        <label class="field"><span>{{ __('Company') }}</span>
          <input class="input" wire:model="buyer_company" autocomplete="organization">
        </label>
      </div>
      <label class="field"><span>{{ __('Email') }}</span>
        <input class="input" type="email" wire:model="buyer_email" autocomplete="email">
        @error('buyer_email')<div class="err">{{ $message }}</div>@enderror
      </label>
      <label class="field"><span>{{ __('Message') }}</span>
        <textarea class="textarea" wire:model="message" placeholder="{{ __('Delivery city, deadline, questions…') }}"></textarea>
      </label>
      <label class="hp" aria-hidden="true">Website <input tabindex="-1" autocomplete="off" wire:model="website"></label>
      <button class="btn btn-primary btn-block" type="submit">
        <span wire:loading.remove wire:target="submit">{{ __('Send request') }}</span>
        <span wire:loading wire:target="submit">{{ __('Sending…') }}</span>
      </button>
      <p class="bb-note">{{ __('No online payment. The seller gets your request instantly and replies about the order and delivery.') }}</p>
    </form>
  @endif
</div>
