<main class="container auth-page">
  <div class="auth-intro">
    <h1>{{ __('Sell on LabelStock') }}</h1>
    <p>{{ __('Printed too many, stocked too many or bought a size you no longer use? List your surplus labels for free and reach buyers across Uzbekistan. Other categories: 3 months free.') }}</p>
    <ol class="auth-steps">
      <li>{{ __('Create an account, then add your company by its INN.') }}</li>
      <li>{{ __('The LabelStock admin checks your company and VAT status, usually within one working day.') }}</li>
      <li>{{ __('Your approved listings go live and quote requests come to you, also in Telegram.') }}</li>
    </ol>
  </div>

  <form class="auth-card ym-hide-content" wire:submit="register" novalidate>
    <h2>{{ __('Language') }}</h2>
    <div class="lang-pick" role="radiogroup" aria-label="{{ __('Language') }}">
      @foreach (config('labelstock.locales') as $code => $langName)
        <label @class(['on' => $language === $code])><input type="radio" wire:model.live="language" value="{{ $code }}"> {{ $langName }}</label>
      @endforeach
    </div>
    <small class="hint">{{ __('Your cabinet and Telegram messages will be in this language.') }}</small>

    <h2>{{ __('Your login') }}</h2>
    <label class="field"><span>{{ __('Email') }} <em>*</em></span>
      <input class="input" wire:model="email" type="email" autocomplete="email" autofocus>
      @error('email') <span class="err">{{ $message }}</span> @enderror</label>
    <div class="row2">
      <label class="field"><span>{{ __('Password') }} <em>*</em></span>
        <input class="input" wire:model="password" type="password" autocomplete="new-password">
        @error('password') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('Repeat password') }} <em>*</em></span>
        <input class="input" wire:model="password_confirmation" type="password" autocomplete="new-password"></label>
    </div>
    <small class="hint">{{ __('At least 8 characters, with letters and numbers.') }}</small>
    <input type="text" wire:model="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">

    <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">{{ __('Create account') }}</button>
    <small class="hint">{{ __('Next you add your company by its INN: the details are filled in from the business register.') }}</small>
    <p class="auth-alt">{{ __('Already registered?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a></p>
  </form>
</main>
