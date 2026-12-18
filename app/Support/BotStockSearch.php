<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Listing;

/**
 * The AI's catalog lookup (tool "search_stock"): live, in-stock batches whose name has every word of the query
 * ("58x40 thermal 76"), in the asker's language, cheapest first. Only what buyers can see anyway.
 */
final class BotStockSearch
{
    public const LIMIT = 6;

    /** @return array{count: int, results: list<array<string, mixed>>, catalog: string} */
    public static function run(string $query, string $locale): array
    {
        $terms = collect(preg_split('/\s+/u', self::normalize($query)) ?: [])
            ->map(fn ($t) => trim($t, " ,.;:!?\"'"))->filter(fn ($t) => mb_strlen($t) >= 2)->unique()->take(6);

        $base = Listing::visibleOnStorefront()->where('in_stock', true);
        foreach ($terms as $term) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $base->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('name_i18n', 'like', $like));
        }

        $count = (clone $base)->count();
        $results = $base->with('seller')->orderBy('price')->limit(self::LIMIT)->get()->map(fn (Listing $l) => [
            'name' => $l->t('name', $locale),
            'stock' => number_format((float) $l->quantity, 0, '.', ' ').' '.trans($l->unit, [], $locale),
            'price_per_unit' => $l->price ? number_format((float) $l->price, 0, '.', ' ').' '.$l->currency : null,
            'seller' => $l->seller?->name,
            'verified_seller' => (bool) $l->seller?->isVerified(),
            'link' => lroute('listings.show', $l->slug, $locale),
        ])->values()->all();

        return [
            'count' => $count,
            'results' => $results,
            'catalog' => lroute('catalog', [], $locale).($terms->isNotEmpty() ? '?q='.rawurlencode($terms->implode(' ')) : ''),
        ];
    }

    /** "58x40", "58 х 40", "58*40" → "58×40", as listing names write sizes. */
    private static function normalize(string $q): string
    {
        $q = mb_strtolower(mb_substr($q, 0, 120));

        return (string) preg_replace('/(\d)\s*[xх*×]\s*(\d)/u', '$1×$2', $q);
    }
}
