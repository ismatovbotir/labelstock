<main class="container auth-page auth-narrow">
  <form class="auth-card" wire:submit="login" novalidate>
    <h1>{{ __('Sign in') }}</h1>
    @if (session('status'))<div class="notice ok">{{ session('status') }}</div>@endif
    <label class="field"><span>{{ __('Email') }}</span>
      <input class="input" wire:model="email" type="email" autocomplete="email" autofocus>
      @error('email') <span class="err">{{ $message }}</span> @enderror</label>
    <label class="field"><span>{{ __('Password') }}</span>
      <input class="input" wire:model="password" type="password" autocomplete="current-password">
      @error('password') <span class="err">{{ $message }}</span> @enderror
      <a class="forgot" href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a></label>
    <label class="check"><input type="checkbox" wire:model="remember"> {{ __('Remember me') }}</label>
    <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">{{ __('Sign in') }}</button>
    <p class="auth-alt">{{ __('New seller?') }} <a href="{{ route('register') }}">{{ __('Register your company') }}</a></p>
  </form>
</main>
