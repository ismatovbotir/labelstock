<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A new seller sees only the Company page until the company (by INN) and its profile are saved. */
class EnsureSellerProfileComplete
{
    /** Pages a seller with an unfinished profile may open. */
    public const OPEN_ROUTES = ['admin.company', 'admin.switch-role'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->hasSellerRole() && ! $user->seller?->hasCompleteProfile() && ! $request->routeIs(...self::OPEN_ROUTES)) {
            return redirect()->route('admin.company')->with('notice', __('Add your company first. The rest of the cabinet opens after that.'));
        }

        return $next($request);
    }
}
