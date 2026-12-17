<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets super admins and sellers into /admin. While the demo role switcher is
 * enabled (local only) and nobody is signed in, signs in the demo super admin.
 */
class EnsureAdminPanelUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() && config('labelstock.demo_role_switcher')) {
            $demo = User::where('role', Role::SuperAdmin)->orderBy('id')->first();

            if ($demo) {
                Auth::login($demo);
                $request->session()->regenerate();
            }
        }

        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        abort_unless($user && ($user->isSuperAdmin() || $user->hasSellerRole()), 403);

        return $next($request);
    }
}
