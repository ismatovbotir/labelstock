{{-- Company profile fields, shared by the first set-up and later edits. --}}
      <label class="field"><span>{{ __('First name') }} <em>*</em></span>
        <input class="input" wire:model="first_name" autocomplete="given-name" maxlength="60">
        @error('first_name') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('Surname') }} <em>*</em></span>
        <input class="input" wire:model="last_name" autocomplete="family-name" maxlength="60">
        @error('last_name') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('Mobile phone') }} <em>*</em></span>
        <input class="input mono" wire:model="mobile_phone" type="tel" placeholder="+998 90 123 45 67">
        @error('mobile_phone') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('Office phone') }}</span>
        <input class="input mono" wire:model="phone" type="tel" placeholder="+998 71 123 45 67">
        @error('phone') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('Country') }} <em>*</em></span>
        <select class="input" wire:model.live="country_id">
          @if (! $country_id)<option value="">—</option>@endif
          @foreach ($countries as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
        </select>
        @error('country_id') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('Region') }} <em>*</em></span>
        <select class="input" wire:model.live="region_id" @disabled(! $regions)>
          <option value="">{{ __('Choose…') }}</option>
          @foreach ($regions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
        </select>
        @error('region_id') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('City') }} <em>*</em></span>
        <select class="input" wire:model.live="city_id" @disabled(! $region_id)>
          <option value="">{{ __('Choose…') }}</option>
          @foreach ($cities as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
          @if ($region_id)<option value="other">{{ __('Other town…') }}</option>@endif
        </select>
        @error('city_id') <span class="err">{{ $message }}</span> @enderror</label>
      @if ($city_id === 'other')
        <label class="field"><span>{{ __('Town') }} <em>*</em></span>
          <input class="input" wire:model="city_other" maxlength="80" placeholder="{{ __('Type the town or district') }}">
          @error('city_other') <span class="err">{{ $message }}</span> @enderror</label>
      @endif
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
