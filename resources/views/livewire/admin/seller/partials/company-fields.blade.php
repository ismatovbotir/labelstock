{{-- Company profile fields, shared by the first set-up and later edits. --}}
      <label class="field"><span>{{ __('Mobile phone') }} <em>*</em></span>
        <input class="input mono" wire:model="mobile_phone" type="tel" placeholder="+998 90 123 45 67">
        @error('mobile_phone') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('Office phone') }}</span>
        <input class="input mono" wire:model="phone" type="tel" placeholder="+998 71 123 45 67">
        @error('phone') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('City') }} <em>*</em></span>
        <input class="input" wire:model="city" maxlength="80">
        @error('city') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('Address') }} <em>*</em></span>
        <input class="input" wire:model="address" maxlength="255" placeholder="{{ __('Street, building, district') }}">
        @error('address') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field full"><span>{{ __('About the company') }} <em>*</em></span>
        <textarea class="input" rows="4" wire:model="about" maxlength="2000" placeholder="{{ __('What you produce or resell, since when, delivery, payment terms…') }}" style="height:auto;padding:9px 11px"></textarea>
        @error('about') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('Website') }}</span>
        <input class="input" wire:model="website" type="url" placeholder="https://">
        @error('website') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('Your brand') }}</span>
        <input class="input" wire:model="brand" maxlength="80" placeholder="{{ __('optional') }}">
        <small class="hint">{{ __('Shown as the producer of your labels, thermal paper and ribbons when you pick none.') }}</small>
        @error('brand') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('Telegram') }}</span>
        <input class="input mono" wire:model="telegram" placeholder="@company">
        @error('telegram') <span class="err">{{ $message }}</span> @enderror</label>
