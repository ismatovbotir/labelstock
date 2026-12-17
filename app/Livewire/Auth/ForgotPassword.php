<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** "Forgot password": emails a reset link. Says the same whether or not the email is known. */
#[Layout('components.layouts.storefront')]
class ForgotPassword extends Component
{
    public string $email = '';

    public bool $sent = false;

    public function send(): void
    {
        $this->validate(['email' => 'required|email|max:150']);

        $key = 'forgot-password:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', __('Too many attempts. Try again in :minutes minutes.', ['minutes' => ceil(RateLimiter::availableIn($key) / 60)]));

            return;
        }
        RateLimiter::hit($key, 3600);

        // Unknown emails and the broker's own 60 s throttle are not revealed.
        Password::sendResetLink(['email' => mb_strtolower(trim($this->email))]);
        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.auth.forgot-password')->title(__('Forgot password'));
    }
}
