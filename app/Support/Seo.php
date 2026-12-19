<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Category;
use App\Models\Listing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Builds the SEO data of a storefront page (title, description, canonical, robots, Open Graph, JSON-LD).
 * The layout renders it through `partials.seo`. Only real data goes in: no invented prices or ratings.
 */
final class Seo
{
    public const BRAND = 'LabelStock';

    private const OG_LOCALES = ['uz' => 'uz_UZ', 'en' => 'en_US', 'ru' => 'ru_RU', 'zh' => 'zh_CN'];

    /** @return array<string, mixed> */
    public static function home(): array
    {
        $title = SeoSettings::pageText('home', 'title') ?? __('Surplus adhesive labels in Uzbekistan').' | '.self::BRAND;

        return self::page(
            title: $title,
            description: SeoSettings::pageText('home', 'description') ?? __('Producers and resellers across Uzbekistan list their extra rolls here. Filter by size, core and material, see the exact layout, and ask the seller for a price.'),
            canonical: lroute('home'),
            jsonLd: [
                [
                    '@context' => 'https://schema.org', '@type' => 'Organization',
                    'name' => self::BRAND, 'url' => lroute('home'),
                    'description' => __('A marketplace for surplus adhesive labels and auto-ID equipment in Uzbekistan. Ask for a quote; the seller contacts you directly.'),
                ],
                [
                    '@context' => 'https://schema.org', '@type' => 'WebSite',
                    'name' => self::BRAND, 'url' => lroute('home'), 'inLanguage' => app()->getLocale(),
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => ['@type' => 'EntryPoint', 'urlTemplate' => lroute('catalog').'?q={search_term_string}'],
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
                [
                    '@context' => 'https://schema.org', '@type' => 'FAQPage',
                    'mainEntity' => array_map(fn ($f) => [
                        '@type' => 'Question', 'name' => $f['q'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                    ], HomeFaq::items()),
                ],
            ],
        );
    }

    /**
     * @param  bool  $variant  filters, search, sort or a later page: canonical stays clean, page is noindex,follow
     * @return array<string, mixed>
     */
    public static function catalog(?Category $category, string $name, LengthAwarePaginator $listings, bool $variant, ?string $q = null): array
    {
        $canonical = $category ? lroute('catalog.category', $category) : lroute('catalog');
        $suffix = ' | '.self::BRAND;
        $title = self::fit($category
            ? __($category->isStock() ? ':category: surplus and stock' : ':category: for sale', ['category' => $name])
            : $name, $suffix);
        $description = $category
            ? __(':category from verified sellers in Uzbekistan. Filter by the exact spec you need and ask the seller for a price.', ['category' => $name])
            : __('All surplus label batches, ribbons, printers and scanners from verified sellers in Uzbekistan. Filter by exact spec and ask for a price.');

        // The admin's own texts (category SEO, or the catalog page's) win over the automatic ones.
        if ($category) {
            $title = SeoSettings::localOnly($category, 'seo_title') ?? $title;
            $description = SeoSettings::localOnly($category, 'seo_description') ?? $description;
        } else {
            $title = SeoSettings::pageText('catalog', 'title') ?? $title;
            $description = SeoSettings::pageText('catalog', 'description') ?? $description;
        }

        $crumbs = [[__('Home'), lroute('home')]];
        if ($category) {
            if ($category->parent) {
                $crumbs[] = [$category->parent->t('name'), lroute('catalog.category', $category->parent)];
            }
            $crumbs[] = [$category->t('name'), $canonical];
        } else {
            $crumbs[] = [__('Catalog'), $canonical];
        }

        $jsonLd = [self::breadcrumbs($crumbs)];
        if (! $variant) {
            $position = 0;
            $jsonLd[] = [
                '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $name,
                'numberOfItems' => $listings->count(),
                'itemListElement' => $listings->getCollection()->map(fn (Listing $l) => [
                    '@type' => 'ListItem', 'position' => ++$position,
                    'url' => $l->relationLoaded('groupBatches') ? lroute('items.show', $l->item->slug) : lroute('listings.show', $l->slug),
                    'name' => $l->relationLoaded('groupBatches') ? $l->item->t('name') : $l->t('name'),
                ])->values()->all(),
            ];
        }

        return self::page($title, $description, $canonical, robots: $variant ? 'noindex,follow' : null, jsonLd: $jsonLd);
    }

    /** @return array<string, mixed> */
    public static function listing(Listing $listing, Collection $specs): array
    {
        $name = $listing->t('name');
        $unit = __($listing->unit);
        $qty = number_format($listing->quantity, 0, '.', ' ');
        $url = lroute('listings.show', $listing->slug);
        $seller = $listing->seller;
        $category = $listing->category;

        $title = self::fit($name.' — '.($listing->in_stock ? $qty.' '.$unit : __('Out of stock')), ' | '.self::BRAND);

        $parts = [$name.'.'];
        $parts[] = $listing->in_stock
            ? __(':qty :unit available.', ['qty' => $qty, 'unit' => $unit])
            : __('Out of stock for now.');
        $parts[] = $seller->name.($seller->location() ? ', '.$seller->location() : '').'.';
        $specLine = $specs->reject(fn ($s) => in_array($s['code'], ['labels_across', 'gap'], true))->take(4)->map(fn ($s) => $s['label'].': '.$s['value'])->implode('; ');
        if ($specLine !== '') {
            $parts[] = $specLine.'.';
        }
        $description = implode(' ', $parts);

        $images = $listing->images->map(fn ($i) => self::absolute($i->url()))->values()->all();

        $hasPrice = ! $listing->price_on_request && $listing->price !== null && (float) $listing->price > 0;
        $offer = array_filter([
            '@type' => 'Offer',
            'url' => $url,
            'availability' => 'https://schema.org/'.($listing->in_stock ? 'InStock' : 'OutOfStock'),
            'price' => $hasPrice ? (string) (float) $listing->price : null,
            'priceCurrency' => $hasPrice ? ($listing->currency ?: 'UZS') : null,
            'itemCondition' => $category->isStock() ? 'https://schema.org/NewCondition' : null,
            'inventoryLevel' => $listing->in_stock ? ['@type' => 'QuantitativeValue', 'value' => (float) $listing->quantity, 'unitText' => $listing->unit] : null,
            'seller' => ['@type' => 'Organization', 'name' => $seller->name],
        ], fn ($v) => $v !== null);

        $product = array_filter([
            '@context' => 'https://schema.org', '@type' => 'Product',
            'name' => $name,
            'description' => $listing->description ?: $description,
            'url' => $url,
            'category' => $category->t('name'),
            'image' => $images ?: null,
            'additionalProperty' => $specs->map(fn ($s) => ['@type' => 'PropertyValue', 'name' => $s['label'], 'value' => $s['value']])->values()->all() ?: null,
            'offers' => $offer,
        ], fn ($v) => $v !== null);

        $crumbs = [[__('Home'), lroute('home')]];
        if ($category->parent) {
            $crumbs[] = [$category->parent->t('name'), lroute('catalog.category', $category->parent)];
        }
        $crumbs[] = [$category->t('name'), lroute('catalog.category', $category)];
        $crumbs[] = [$name, $url];

        return self::page($title, $description, $url, type: 'product', image: $images[0] ?? null, jsonLd: [$product, self::breadcrumbs($crumbs)]);
    }

    /** A simple content page (about, contacts, news list): title, description, breadcrumbs. */
    /** A global label item with every seller's live batches (Product + AggregateOffer). */
    public static function item(\App\Models\Item $item, Collection $specs, Collection $batches): array
    {
        $name = $item->t('name');
        $url = lroute('items.show', $item->slug);
        $category = $item->category;
        $sellers = $batches->pluck('seller_id')->unique()->count();
        $priced = $batches->filter(fn ($b) => $b->price !== null && (float) $b->price > 0);

        $title = self::fit($name.' — '.trans_choice(':count batch|:count batches', $batches->count(), ['count' => $batches->count()]), ' | '.self::BRAND);
        $parts = [$name.'.'];
        if ($batches->isNotEmpty()) {
            $parts[] = __(':batches from :sellers sellers on LabelStock.', ['batches' => trans_choice(':count batch|:count batches', $batches->count(), ['count' => $batches->count()]), 'sellers' => $sellers]);
        }
        $specLine = $specs->take(5)->map(fn ($s) => $s['label'].': '.$s['value'])->implode('; ');
        if ($specLine !== '') {
            $parts[] = $specLine.'.';
        }
        $description = implode(' ', $parts);

        $product = array_filter([
            '@context' => 'https://schema.org', '@type' => 'Product',
            'name' => $name, 'url' => $url, 'description' => $description, 'category' => $category->t('name'),
            'additionalProperty' => $specs->map(fn ($s) => ['@type' => 'PropertyValue', 'name' => $s['label'], 'value' => $s['value']])->values()->all() ?: null,
            'offers' => $priced->isNotEmpty() && $priced->pluck('currency')->unique()->count() === 1 ? [
                '@type' => 'AggregateOffer',
                'lowPrice' => (string) (float) $priced->min('price'), 'highPrice' => (string) (float) $priced->max('price'),
                'priceCurrency' => $priced->first()->currency ?: 'UZS', 'offerCount' => $batches->count(),
                'availability' => 'https://schema.org/'.($batches->contains('in_stock', true) ? 'InStock' : 'OutOfStock'),
            ] : null,
        ], fn ($v) => $v !== null);

        $crumbs = [[__('Home'), lroute('home')]];
        if ($category->parent) {
            $crumbs[] = [$category->parent->t('name'), lroute('catalog.category', $category->parent)];
        }
        $crumbs[] = [$category->t('name'), lroute('catalog.category', $category)];
        $crumbs[] = [$name, $url];

        // Without live batches the page has nothing to sell: keep it out of search results.
        return self::page($title, $description, $url, robots: $batches->isEmpty() ? 'noindex,follow' : null, type: 'product', jsonLd: [$product, self::breadcrumbs($crumbs)]);
    }

    public static function content(string $name, string $description, string $url, array $jsonLd = [], ?string $page = null): array
    {
        $crumbs = self::breadcrumbs([[__('Home'), lroute('home')], [$name, $url]]);
        $title = ($page ? SeoSettings::pageText($page, 'title') : null) ?? self::fit($name, ' | '.self::BRAND);
        $description = ($page ? SeoSettings::pageText($page, 'description') : null) ?? $description;

        return self::page($title, $description, $url, jsonLd: [...$jsonLd, $crumbs]);
    }

    /** A private page (a QR landing, an offer): never indexed, no structured data. */
    public static function private(string $name, string $description, string $url): array
    {
        return self::page(self::fit($name, ' | '.self::BRAND), $description, $url, robots: 'noindex,nofollow');
    }

    /** A news post: NewsArticle with real dates, image only when there is one. */
    public static function news(\App\Models\News $news): array
    {
        $url = lroute('news.show', $news->slug);
        $image = $news->imageUrl() ? self::absolute($news->imageUrl()) : null;
        $article = array_filter([
            '@context' => 'https://schema.org', '@type' => 'NewsArticle',
            'headline' => Str::limit((string) $news->t('title'), 110, ''),
            'description' => $news->summary(),
            'datePublished' => $news->published_at?->toAtomString(),
            'dateModified' => $news->updated_at?->toAtomString(),
            'inLanguage' => app()->getLocale(),
            'mainEntityOfPage' => $url,
            'image' => $image,
            'publisher' => ['@type' => 'Organization', 'name' => self::BRAND, 'url' => lroute('home')],
        ]);
        $crumbs = self::breadcrumbs([[__('Home'), lroute('home')], [__('News'), lroute('news.index')], [(string) $news->t('title'), $url]]);

        return self::page(self::fit((string) $news->t('title'), ' | '.self::BRAND), $news->summary(), $url, type: 'article', image: $image, jsonLd: [$article, $crumbs]);
    }

    /** @return array<string, mixed> */
    private static function page(string $title, string $description, string $canonical, ?string $robots = null, string $type = 'website', ?string $image = null, array $jsonLd = []): array
    {
        $locale = app()->getLocale();

        return [
            'title' => $title,
            'description' => Str::limit(trim(preg_replace('/\s+/u', ' ', $description)), 159, '…'),
            'canonical' => $canonical,
            'robots' => $robots ?? 'index,follow',
            'type' => $type,
            'image' => $image ?? SeoSettings::ogImage(),
            'locale' => self::OG_LOCALES[$locale] ?? 'uz_UZ',
            'localeAlternates' => collect(self::OG_LOCALES)->except($locale)->values()->all(),
            'jsonLd' => $jsonLd,
        ];
    }

    /** @param  list<array{0: string, 1: string}>  $crumbs */
    private static function breadcrumbs(array $crumbs): array
    {
        return [
            '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1],
            ])->all(),
        ];
    }

    /** Title of at most 60 characters: the brand suffix goes first when space runs out. */
    private static function fit(string $text, string $suffix): string
    {
        if (mb_strlen($text.$suffix) <= 60) {
            return $text.$suffix;
        }

        return mb_strlen($text) <= 60 ? $text : rtrim(mb_substr($text, 0, 59)).'…';
    }

    private static function absolute(string $url): string
    {
        return str_starts_with($url, 'http') ? $url : url($url);
    }
}
