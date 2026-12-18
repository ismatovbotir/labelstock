<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * The first super admin from .env (ADMIN_EMAIL, ADMIN_PASSWORD, ADMIN_NAME), in every environment. Safe to run again: an
 * existing login with that email becomes super admin and keeps its password (a password changed after sign-in is never
 * overwritten). Nothing happens while the email or the password is empty.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower(trim((string) config('labelstock.admin.email')));
        $password = (string) config('labelstock.admin.password');
        if ($email === '' || $password === '') {
            $this->command?->warn('No super admin seeded: set ADMIN_EMAIL and ADMIN_PASSWORD in .env (or run labelstock:make-admin).');

            return;
        }
        if (strlen($password) < 8) {
            $this->command?->error('ADMIN_PASSWORD must be at least 8 characters; no super admin seeded.');

            return;
        }

        $user = User::where('email', $email)->first();
        if ($user) {
            if ($user->role !== Role::SuperAdmin) {
                $user->forceFill(['role' => Role::SuperAdmin])->save();
            }
            $this->command?->info("Super admin {$email} already exists (password kept).");

            return;
        }

        $user = new User(['name' => (string) config('labelstock.admin.name'), 'email' => $email, 'password' => Hash::make($password)]);
        $user->forceFill(['role' => Role::SuperAdmin, 'email_verified_at' => now()])->save();
        $this->command?->info("Super admin {$email} created.");
    }
}
