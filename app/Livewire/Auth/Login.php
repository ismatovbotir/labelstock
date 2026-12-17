<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Sign-in for sellers and super admins (email + password). */
#[Layout('components.layouts.storefront')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login(): void
    {
        $this->validate(['email' => 'required|email', 'password' => 'required|string']);

        $key = 'login:'.Str::lower($this->email).'|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', __('Too many attempts. Try again in :minutes minutes.', ['minutes' => ceil(RateLimiter::availableIn($key) / 60)]));

            return;
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($key, 300);
            $this->addError('email', __('Wrong email or password.'));

            return;
        }

        RateLimiter::clear($key);
        session()->regenerate();
        $this->redirectIntended(route('admin.dashboard'));
    }

    public function render(): View
    {
        return view('livewire.auth.login')->title(__('Sign in'));
    }
}
