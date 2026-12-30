<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Banner;
use App\Support\HomePageCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the home page to guests from its cached HTML (see HomePageCache). Signed-in users, query strings and
 * pages with flash messages are built as usual.
 */
class CacheHomePage
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->cacheable($request)) {
            return $next($request);
        }

        $key = HomePageCache::key(app()->getLocale());
        if (is_array($hit = Cache::get($key))) {
            if ($hit['banners']) {
                Banner::whereKey($hit['banners'])->increment('views'); // each view still counts
            }

            return response(str_replace(HomePageCache::TOKEN, csrf_token(), $hit['html']), 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'X-Page-Cache' => 'hit',
                HighlightStockWord::DONE => '1',
            ]);
        }

        $response = $next($request);
        if ($response->getStatusCode() === 200 && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $html = HighlightStockWord::apply((string) $response->getContent());
            $banners = method_exists($response->original ?? null, 'getData') ? ($response->original->getData()['banners'] ?? collect()) : collect();
            $copy = [
                'html' => str_replace(csrf_token(), HomePageCache::TOKEN, $html),
                'banners' => collect($banners)->map(fn ($b) => $b->getKey())->values()->all(),
            ];
            Cache::put($key, $copy, HomePageCache::TTL);
            HomePageCache::writeCopy(app()->getLocale(), $copy['html'], $copy['banners']);
            $original = $response->original ?? null;
            $response->setContent($html);
            if ($original !== null) {
                $response->original = $original;
            }
            $response->headers->set('X-Page-Cache', 'miss');
            $response->headers->set(HighlightStockWord::DONE, '1');
        }

        return $response;
    }

    private function cacheable(Request $request): bool
    {
        return $request->isMethod('GET') && $request->query->count() === 0 && ! $request->hasHeader('X-Livewire')
            && auth()->guest() && ! $request->session()->has('errors') && ! $request->session()->has('status')
            && ! config('app.debug_no_page_cache', false);
    }
}
