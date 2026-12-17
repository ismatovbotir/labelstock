<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Services\SellerRegistration;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Seller sign-up, step 1: language, email and password only. The company (by INN, from hippo.uz)
 * is added next on the Company page, which is the only page open until it is saved.
 */
#[Layout('components.layouts.storefront')]
class Register extends Component
{
    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    /** Spam trap: humans never see or fill this. */
    public string $website = '';

    /** Language of the seller's cabinet and Telegram messages. */
    public string $language = '';

    public function mount(): void
    {
        $this->language = app()->getLocale();
    }

    public function updatedLanguage(): void
    {
        if (! array_key_exists($this->language, config('labelstock.locales'))) {
            $this->language = app()->getLocale();

            return;
        }
        session(['locale' => $this->language]);
        app()->setLocale($this->language);
    }

    public function register(SellerRegistration $registration): void
    {
        if ($this->website !== '') {
            return;
        }

        $key = 'register:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', __('Too many attempts. Try again in :minutes minutes.', ['minutes' => ceil(RateLimiter::availableIn($key) / 60)]));

            return;
        }

        $this->email = mb_strtolower(trim($this->email));
        $this->validate([
            'language' => ['required', Rule::in(array_keys(config('labelstock.locales')))],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [], ['email' => __('Email'), 'password' => __('Password')]);
        RateLimiter::hit($key, 3600);

        $user = $registration->registerLogin($this->email, $this->password, $this->language);

        Auth::login($user);
        session()->regenerate();
        session(['locale' => $user->locale]);

        $this->redirectRoute('admin.company');
    }

    public function render(): View
    {
        return view('livewire.auth.register')->title(__('Sell on LabelStock'));
    }
}
