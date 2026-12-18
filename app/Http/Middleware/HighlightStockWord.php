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
    /** Set by an inner layer (cached home page) whose HTML is already marked: skip it, and drop the header. */
    public const DONE = 'X-Stock-Word-Done';

    public static function apply(string $content): string
    {
        $body = stripos($content, '<body');

        return $body === false ? StockWord::highlight($content)
            : substr($content, 0, $body).StockWord::highlight(substr($content, $body));
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($response->headers->has(self::DONE)) {
            $response->headers->remove(self::DONE);

            return $response;
        }
        $type = (string) $response->headers->get('Content-Type');
        if ($response->isSuccessful() && str_starts_with($type, 'text/html') && method_exists($response, 'getContent')
            && ! $response instanceof \Symfony\Component\HttpFoundation\StreamedResponse
            && ! $response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse) {
            $original = $response->original ?? null; // setContent() replaces it; tests and views read it
            $response->setContent(self::apply((string) $response->getContent()));
            if ($original !== null) {
                $response->original = $original;
            }
        }

        return $response;
    }
}
