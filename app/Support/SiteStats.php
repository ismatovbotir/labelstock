<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ListingStatus;
use App\Enums\QuoteStatus;
use App\Models\Category;
use App\Models\Item;
use App\Models\Listing;
use App\Models\News;
use App\Models\PageView;
use App\Models\QuoteRequest;
use App\Models\Seller;
use App\Models\SiteSearch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Visits and interest for a period (2026-12-30): the super admin's Statistics page and the Claude Desktop MCP server
 * read the same numbers. Ready results are kept 5 minutes.
 */
final class SiteStats
{
    public const PERIODS = [7, 30, 90, 365];

    private const TOP = 10;

    /** @return array<string, mixed> the last $days days, today included */
    public static function forDays(int $days): array
    {
        $days = max(1, min(365, $days));

        return Cache::remember('site-stats.'.$days.'.'.today()->toDateString().'.'.app()->getLocale(), 300, fn () => self::build($days));
    }

    private static function build(int $days): array
    {
        $from = today()->subDays($days - 1);
        $before = $from->copy()->subDays($days);

        return [
            'from' => $from->toDateString(),
            'to' => today()->toDateString(),
            'totals' => self::totals($from, now()),
            // The same length of time just before (up to the same hour), for comparison.
            'previous' => self::totals($before, now()->subDays($days)),
            // When counting began, so an empty "before" isn't read as growth.
            'counting_since' => ($first = PageView::min('created_at')) ? Carbon::parse($first)->toDateString() : null,
            'days' => self::daily($from, $days),
            'listings' => self::listings($from),
            'items' => self::subjects($from, 'item', Item::class, fn (Item $i) => ['name' => $i->t('name'), 'url' => lroute('items.show', $i->slug)]),
            'articles' => self::subjects($from, 'article', News::class, fn (News $n) => ['name' => $n->t('title'), 'url' => lroute('news.show', $n->slug)]),
            'categories' => self::categories($from),
            'searches' => self::searches($from, false),
            'searches_without_results' => self::searches($from, true),
            'pages' => self::split($from, 'page'),
            'sources' => self::split($from, 'source'),
            'languages' => self::split($from, 'locale'),
            'devices' => self::split($from, 'device'),
            'channels' => self::split($from, 'channel'),
        ];
    }

    /** @return array{visitors: int, views: int, listing_views: int, searches: int, requests: int} */
    private static function totals(Carbon $from, Carbon $to): array
    {
        $row = PageView::whereBetween('created_at', [$from, $to])->toBase()
            ->selectRaw("count(*) as views, count(distinct visitor) as visitors, sum(case when page in ('listing', 'item') then 1 else 0 end) as listing_views")->first();

        return [
            'visitors' => (int) $row->visitors,
            'views' => (int) $row->views,
            'listing_views' => (int) $row->listing_views,
            'searches' => SiteSearch::whereBetween('created_at', [$from, $to])->count(),
            'requests' => QuoteRequest::whereBetween('created_at', [$from, $to])->count(),
        ];
    }

    /** @return list<array{date: string, visitors: int, views: int}> every day, empty ones too */
    private static function daily(Carbon $from, int $days): array
    {
        $rows = PageView::where('created_at', '>=', $from)->toBase()
            ->selectRaw('date(created_at) as d, count(*) as views, count(distinct visitor) as visitors')->groupByRaw('date(created_at)')->get()->keyBy('d');

        return array_map(function (int $i) use ($from, $rows): array {
            $d = $from->copy()->addDays($i)->toDateString();

            return ['date' => $d, 'visitors' => (int) ($rows[$d]->visitors ?? 0), 'views' => (int) ($rows[$d]->views ?? 0)];
        }, range(0, $days - 1));
    }

    /** Most viewed batches, with the requests they got: many views and no request = look at the price or the details. */
    private static function listings(Carbon $from): array
    {
        $top = self::top($from, 'listing');
        $models = Listing::with('seller:id,name')->findMany($top->keys())->keyBy('id');
        $requests = QuoteRequest::where('created_at', '>=', $from)->whereIn('listing_id', $top->keys())->toBase()
            ->groupBy('listing_id')->selectRaw('listing_id, count(*) as n')->pluck('n', 'listing_id');

        return $top->filter(fn ($r, $id) => $models->has($id))->map(fn ($r, $id) => [
            'name' => $models[$id]->t('name'), 'seller' => (string) $models[$id]->seller?->name, 'url' => lroute('listings.show', $models[$id]->slug),
            'visitors' => (int) $r->visitors, 'views' => (int) $r->views, 'requests' => (int) ($requests[$id] ?? 0),
        ])->values()->all();
    }

    private static function subjects(Carbon $from, string $page, string $model, callable $describe): array
    {
        $top = self::top($from, $page);
        $models = $model::findMany($top->keys())->keyBy('id');

        return $top->filter(fn ($r, $id) => $models->has($id))
            ->map(fn ($r, $id) => $describe($models[$id]) + ['visitors' => (int) $r->visitors, 'views' => (int) $r->views])->values()->all();
    }

    private static function top(Carbon $from, string $page): \Illuminate\Support\Collection
    {
        return PageView::where('created_at', '>=', $from)->where('page', $page)->whereNotNull('subject_id')->toBase()
            ->groupBy('subject_id')->selectRaw('subject_id, count(*) as views, count(distinct visitor) as visitors')
            ->orderByDesc('visitors')->orderByDesc('views')->limit(self::TOP)->get()->keyBy('subject_id');
    }

    /** Interest per category: its page plus its batches and items. */
    private static function categories(Carbon $from): array
    {
        $rows = PageView::where('created_at', '>=', $from)->whereNotNull('category_id')->toBase()
            ->groupBy('category_id')->selectRaw('category_id, count(*) as views, count(distinct visitor) as visitors')->orderByDesc('visitors')->limit(self::TOP)->get();
        $names = Category::findMany($rows->pluck('category_id'))->keyBy('id');
        $requests = QuoteRequest::where('quote_requests.created_at', '>=', $from)->join('listings', 'listings.id', '=', 'quote_requests.listing_id')->toBase()
            ->groupBy('listings.category_id')->selectRaw('listings.category_id as c, count(*) as n')->pluck('n', 'c');

        return $rows->filter(fn ($r) => $names->has($r->category_id))->map(fn ($r) => [
            'name' => $names[$r->category_id]->t('name'), 'visitors' => (int) $r->visitors, 'views' => (int) $r->views,
            'requests' => (int) ($requests[$r->category_id] ?? 0),
        ])->values()->all();
    }

    private static function searches(Carbon $from, bool $empty): array
    {
        return SiteSearch::where('created_at', '>=', $from)->when($empty, fn ($q) => $q->where('results', 0))->toBase()
            ->groupBy('term')->selectRaw('term, count(*) as times, max(results) as results')->orderByDesc('times')->orderBy('term')->limit(15)->get()
            ->map(fn ($r) => ['term' => $r->term, 'times' => (int) $r->times, 'results' => $r->results === null ? null : (int) $r->results])->all();
    }

    /** @return array<string, int> value => views */
    private static function split(Carbon $from, string $column): array
    {
        return PageView::where('created_at', '>=', $from)->whereNotNull($column)->toBase()
            ->groupBy($column)->selectRaw("$column as k, count(*) as n")->orderByDesc('n')->limit(12)->pluck('n', 'k')->map(fn ($n) => (int) $n)->all();
    }

    /** The marketplace as it stands now (no buyer contacts). @return array<string, mixed> */
    public static function marketplace(): array
    {
        $byStatus = fn ($query) => $query->toBase()->groupBy('status')->selectRaw('status, count(*) as n')->pluck('n', 'status')->map(fn ($n) => (int) $n);

        return [
            'listings' => ['visible_to_buyers' => Listing::visibleOnStorefront()->count(), 'in_stock' => Listing::visibleOnStorefront()->where('in_stock', true)->count()],
            'listings_by_status' => $byStatus(Listing::query())->all() + array_fill_keys(array_column(ListingStatus::cases(), 'value'), 0),
            'sellers' => ['total' => Seller::count(), 'verified' => Seller::verified()->count(), 'waiting_for_verification' => Seller::where('status', 'pending')->count()],
            'requests_by_status' => $byStatus(QuoteRequest::query())->all() + array_fill_keys(array_column(QuoteStatus::cases(), 'value'), 0),
            'articles_public' => News::published()->count(),
        ];
    }
}
