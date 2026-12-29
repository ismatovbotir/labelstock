<main class="container auth-page auth-narrow">
  <form class="auth-card ym-hide-content" wire:submit="send" novalidate>
    <h1>{{ __('Forgot password') }}</h1>
    @if ($sent)
      <div class="notice ok">{{ __('If an account uses this email, we have sent a link to set a new password. It works for 60 minutes. Check the spam folder too.') }}</div>
      <p class="auth-alt"><a href="{{ route('login') }}">{{ __('Back to sign in') }}</a></p>
    @else
      <p class="hint">{{ __('Enter the email you sign in with. We will send a link to set a new password.') }}</p>
      <label class="field"><span>{{ __('Email') }}</span>
        <input class="input" wire:model="email" type="email" autocomplete="email" autofocus>
        @error('email') <span class="err">{{ $message }}</span> @enderror</label>
      <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">{{ __('Send the link') }}</button>
      <p class="auth-alt"><a href="{{ route('login') }}">{{ __('Back to sign in') }}</a></p>
    @endif
  </form>
</main>
