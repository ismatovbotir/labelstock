<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\ResetPassword;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Admin\AdminTestCase;

class PasswordResetTest extends AdminTestCase
{
    public function test_link_is_emailed_and_sets_a_new_password(): void
    {
        Notification::fake();
        $this->get(route('login'))->assertSee(route('password.request'));

        Livewire::test(ForgotPassword::class)->set('email', $this->seller->email)->call('send')->assertSet('sent', true);

        $token = null;
        Notification::assertSentTo($this->seller, ResetPasswordNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => $this->seller->email]))->assertOk();
        Livewire::withQueryParams(['email' => $this->seller->email])->test(ResetPassword::class, ['token' => $token])
            ->set('password', 'newpass123')->set('password_confirmation', 'newpass123')
            ->call('resetPassword')->assertHasNoErrors()->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('newpass123', $this->seller->fresh()->password));
    }

    public function test_unknown_email_looks_the_same(): void
    {
        Notification::fake();

        Livewire::test(ForgotPassword::class)->set('email', 'nobody@example.com')->call('send')->assertSet('sent', true)->assertHasNoErrors();
        Notification::assertNothingSent();
    }

    public function test_bad_token_is_refused(): void
    {
        Livewire::test(ResetPassword::class, ['token' => 'wrong'])->set('email', $this->seller->email)
            ->set('password', 'newpass123')->set('password_confirmation', 'newpass123')
            ->call('resetPassword')->assertHasErrors('email');
    }
}
