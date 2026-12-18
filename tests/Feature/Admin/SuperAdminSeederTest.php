<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** The first super admin comes from .env (ADMIN_EMAIL / ADMIN_PASSWORD), also in production. */
class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_admin_from_env_once_and_keeps_a_changed_password(): void
    {
        config(['labelstock.admin' => ['email' => ' Boss@LabelStock.uz ', 'password' => 'secret-pass-1', 'name' => 'Boss']]);
        $this->seed(SuperAdminSeeder::class);
        $admin = User::where('email', 'boss@labelstock.uz')->sole();
        $this->assertSame(Role::SuperAdmin, $admin->role);
        $this->assertTrue(Hash::check('secret-pass-1', $admin->password));

        $admin->forceFill(['password' => Hash::make('changed-later')])->save();
        $this->seed(SuperAdminSeeder::class);                                   // run again: nothing overwritten
        $this->assertSame(1, User::where('email', 'boss@labelstock.uz')->count());
        $this->assertTrue(Hash::check('changed-later', $admin->fresh()->password));
    }

    public function test_nothing_without_credentials_or_with_a_short_password(): void
    {
        config(['labelstock.admin' => ['email' => null, 'password' => null, 'name' => 'x']]);
        $this->seed(SuperAdminSeeder::class);
        config(['labelstock.admin' => ['email' => 'a@b.uz', 'password' => 'short', 'name' => 'x']]);
        $this->seed(SuperAdminSeeder::class);
        $this->assertSame(0, User::count());
    }

    public function test_an_existing_login_with_that_email_becomes_super_admin(): void
    {
        $user = User::factory()->create(['email' => 'boss@labelstock.uz']);
        config(['labelstock.admin' => ['email' => 'boss@labelstock.uz', 'password' => 'secret-pass-1', 'name' => 'Boss']]);
        $this->seed(SuperAdminSeeder::class);
        $this->assertSame(Role::SuperAdmin, $user->fresh()->role);
    }
}
