<main class="container auth-page auth-narrow">
  <form class="auth-card ym-hide-content" wire:submit="resetPassword" novalidate>
    <h1>{{ __('New password') }}</h1>
    <label class="field"><span>{{ __('Email') }}</span>
      <input class="input" wire:model="email" type="email" autocomplete="email">
      @error('email') <span class="err">{{ $message }}</span> @enderror</label>
    <label class="field"><span>{{ __('New password') }}</span>
      <input class="input" wire:model="password" type="password" autocomplete="new-password" autofocus>
      <small class="hint">{{ __('At least 8 characters, with letters and numbers.') }}</small>
      @error('password') <span class="err">{{ $message }}</span> @enderror</label>
    <label class="field"><span>{{ __('Repeat the password') }}</span>
      <input class="input" wire:model="password_confirmation" type="password" autocomplete="new-password"></label>
    <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">{{ __('Save the new password') }}</button>
  </form>
</main>
