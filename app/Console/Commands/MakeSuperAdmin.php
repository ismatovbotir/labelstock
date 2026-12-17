<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Creates the super admin on a fresh server (production seeds no logins). The password is asked, never passed as an
 * argument, so it stays out of the shell history. An existing login with that email is promoted instead.
 */
class MakeSuperAdmin extends Command
{
    protected $signature = 'labelstock:make-admin {email} {--name=Super Admin}';

    protected $description = 'Create a super admin login (asks for the password)';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        if (Validator::make(['email' => $email], ['email' => 'required|email'])->fails()) {
            $this->error('Not a valid email.');

            return self::FAILURE;
        }

        $user = User::firstWhere('email', $email);
        if ($user) {
            if ($user->seller_id !== null) {
                $this->error('This email belongs to a seller login; use another email for the super admin.');

                return self::FAILURE;
            }
            $user->forceFill(['role' => Role::SuperAdmin])->save();
            $this->info("{$email} is now a super admin.");

            return self::SUCCESS;
        }

        $password = (string) $this->secret('Password (at least 10 characters)');
        if (mb_strlen($password) < 10 || $password !== (string) $this->secret('Repeat the password')) {
            $this->error('The password is too short or the two entries differ.');

            return self::FAILURE;
        }

        $user = new User(['name' => (string) $this->option('name'), 'email' => $email, 'password' => Hash::make($password)]);
        $user->forceFill(['role' => Role::SuperAdmin, 'email_verified_at' => now()])->save();
        $this->info("Super admin {$email} created. Sign in at /login.");

        return self::SUCCESS;
    }
}
