<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\StockWord;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Marks the word "Stock" in HTML pages bold orange (see StockWord). Livewire updates go through its render hook. */
class HighlightStockWord
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $type = (string) $response->headers->get('Content-Type');
        if ($response->isSuccessful() && str_starts_with($type, 'text/html') && method_exists($response, 'getContent')
            && ! $response instanceof \Symfony\Component\HttpFoundation\StreamedResponse
            && ! $response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse) {
            $original = $response->original ?? null; // setContent() replaces it; tests and views read it
            $content = (string) $response->getContent();
            $body = stripos($content, '<body');
            $response->setContent($body === false ? StockWord::highlight($content)
                : substr($content, 0, $body).StockWord::highlight(substr($content, $body)));
            if ($original !== null) {
                $response->original = $original;
            }
        }

        return $response;
    }
}
