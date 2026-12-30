<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Category;
use App\Models\Item;
use App\Models\Listing;
use App\Models\News;
use App\Support\Visits;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Counts an opened page for Statistics, after the answer has gone out. A failure here never reaches the visitor. */
class RecordVisit
{
    private const PAGES = ['home' => 'home', 'catalog' => 'catalog', 'catalog.category' => 'category', 'listings.show' => 'listing',
        'items.show' => 'item', 'news.index' => 'news', 'news.show' => 'article', 'about' => 'about', 'contacts' => 'contacts',
        'sell' => 'sell', 'tg.home' => 'catalog', 'tg.shop' => 'catalog', 'tg.listing' => 'listing'];

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $name = preg_replace('/^l\./', '', (string) $request->route()?->getName());
        $page = self::PAGES[$name] ?? null;
        if ($page === null || ! $request->isMethod('GET') || $response->getStatusCode() !== 200 || Visits::isBot($request->userAgent())
            || str_contains($request->header('Sec-Purpose', $request->header('Purpose', '')), 'prefetch')) {
            return;
        }

        rescue(function () use ($request, $name, $page): void {
            $user = $request->user();
            if ($user?->isSuperAdmin()) {
                return;
            }
            $subject = match ($page) {
                'listing' => Listing::where('slug', $request->route('slug'))->first(['id', 'category_id', 'seller_id']),
                'item' => Item::where('slug', $request->route('slug'))->first(['id', 'category_id']),
                'article' => News::where('slug', $request->route('slug'))->first(['id']),
                'category' => ($c = $request->route('category')) instanceof Category ? $c : Category::where('slug', $c)->first(['id']),
                default => null,
            };
            if ($page === 'listing' && $user?->seller_id && $user->seller_id === $subject?->seller_id) {
                return; // a seller looking at their own batch isn't interest
            }
            Visits::record([
                'page' => $page, 'locale' => app()->getLocale(), 'channel' => str_starts_with($name, 'tg.') ? 'telegram' : 'web',
                'subject_id' => $subject?->getKey(),
                'category_id' => $page === 'category' ? $subject?->getKey() : ($page === 'article' ? null : $subject?->category_id),
                'ip' => $request->ip(), 'agent' => $request->userAgent(), 'referrer' => $request->header('Referer'),
                // A box label's QR code opens the batch page with ?feedback=1.
                'source' => $request->query->has('feedback') ? 'qr' : (is_string($utm = $request->query('utm_source')) ? $utm : null),
            ]);
        });
    }
}
