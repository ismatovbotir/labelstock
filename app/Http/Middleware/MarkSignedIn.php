<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the plain cookie `ls_in` while someone is signed in, so bootstrap/fast-home.php gives them the live home page (their
 * own menu) and not the guests' copy. It only chooses the page: it gives no access to anything.
 */
class MarkSignedIn
{
    public const COOKIE = 'ls_in';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $in = auth()->check();
        if ($in !== $request->cookies->has(self::COOKIE)) {
            $response->headers->setCookie($in
                ? cookie()->forever(self::COOKIE, '1')
                : cookie()->forget(self::COOKIE));
        }

        return $response;
    }
}
