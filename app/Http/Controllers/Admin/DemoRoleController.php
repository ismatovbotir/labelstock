<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Demo-only: switch between the demo super admin and the demo seller. */
class DemoRoleController extends Controller
{
    public function __invoke(Request $request, Role $role): RedirectResponse
    {
        abort_unless(config('labelstock.demo_role_switcher'), 404);

        $user = User::query()
            ->where('role', $role)
            ->when($role === Role::Seller, fn ($q) => $q->whereNotNull('seller_id'))
            ->orderBy('id')
            ->firstOrFail();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }
}
