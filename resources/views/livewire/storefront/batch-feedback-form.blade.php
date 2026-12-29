{{-- Feedback from a box label's QR code: stars (optional), text, mobile number. Private to the seller. --}}
<div>
  @if ($sent)
    <div class="sent"><b>{{ __('Thank you!') }}</b>{{ __('Your feedback went to the seller. They may call you back.') }}</div>
  @else
    <form class="quote-form fb-form ym-hide-content" wire:submit="submit">
      <div class="field"><span>{{ __('How is this batch?') }}</span>
        <div class="fb-stars" role="radiogroup" aria-label="{{ __('Rating') }}">
          @for ($i = 1; $i <= 5; $i++)
            <button type="button" role="radio" aria-checked="{{ $rating === $i ? 'true' : 'false' }}" aria-label="{{ $i }} / 5"
                    @class(['on' => $rating && $i <= $rating]) wire:click="rate({{ $i }})">★</button>
          @endfor
        </div>
      </div>
      <label class="field"><span>{{ __('Your feedback') }} <em>*</em></span>
        <textarea class="textarea" wire:model="message" maxlength="2000" placeholder="{{ __('Quality, quantity in the box, printing, anything the seller should know…') }}"></textarea>
        @error('message')<div class="err">{{ $message }}</div>@enderror
      </label>
      <label class="field"><span>{{ __('Mobile phone') }} <em>*</em></span>
        <input class="input" type="tel" wire:model="phone" placeholder="+998 90 123 45 67" autocomplete="tel">
        @error('phone')<div class="err">{{ $message }}</div>@enderror
      </label>
      <label class="hp" aria-hidden="true">Website <input tabindex="-1" autocomplete="off" wire:model="website"></label>
      <button class="btn btn-primary btn-block" type="submit">
        <span wire:loading.remove wire:target="submit">{{ __('Send feedback') }}</span>
        <span wire:loading wire:target="submit">{{ __('Sending…') }}</span>
      </button>
      <p class="bb-note">{{ __('Only the seller sees your feedback and number; it is not published.') }}</p>
    </form>
  @endif
</div>
