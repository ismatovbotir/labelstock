<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Banner;
use App\Models\PageView;
use App\Models\SiteSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Counts pages opened by people and their searches (2026-12-30) for Statistics. Bots and the super admin are left out.
 * A visitor is a hash of the day, IP and browser: no cookie, no IP stored, a new hash every day.
 * The home page served before Laravel starts (bootstrap/fast-home.php) writes its visits to a file; import() reads it.
 */
final class Visits
{
    private const BOTS = '/(?<!cu)bot\b|crawl|spider|slurp|preview|symfony|curl|wget|python|okhttp|go-http|headless|lighthouse|pagespeed|monitor|uptime|facebookexternalhit|whatsapp/i';

    public static function isBot(?string $agent): bool
    {
        return blank($agent) || preg_match(self::BOTS, $agent) === 1;
    }

    /** @param array{page: string, locale: string, ip?: ?string, agent?: ?string, referrer?: ?string, source?: ?string, channel?: string, subject_id?: ?int, category_id?: ?int, at?: Carbon} $v */
    public static function record(array $v): void
    {
        if (self::isBot($v['agent'] ?? null)) {
            return;
        }
        $at = $v['at'] ?? now();
        PageView::create([
            'visitor' => self::visitor($v['ip'] ?? null, $v['agent'], $at),
            'channel' => $v['channel'] ?? 'web',
            'page' => $v['page'],
            'subject_id' => $v['subject_id'] ?? null,
            'category_id' => $v['category_id'] ?? null,
            'locale' => $v['locale'],
            'source' => filled($v['source'] ?? null) ? mb_substr(mb_strtolower($v['source']), 0, 60) : self::source($v['referrer'] ?? null),
            'device' => preg_match('/mobi|android|iphone|ipad/i', $v['agent']) ? 'phone' : 'computer',
            'created_at' => $at,
        ]);
    }

    /**
     * A catalog search. The box searches while typing, so "58", "58x", "58x40" within a minute is one search: the last one.
     */
    public static function search(Request $request, string $term, ?int $results, string $channel = 'web'): void
    {
        $term = mb_substr(mb_strtolower(trim(preg_replace('/\s+/u', ' ', $term))), 0, 100);
        if (mb_strlen($term) < 2 || self::isBot($request->userAgent()) || $request->user()?->isSuperAdmin()) {
            return;
        }
        $visitor = self::visitor($request->ip(), $request->userAgent(), now());
        $last = SiteSearch::where('visitor', $visitor)->latest('id')->first();
        if ($last && $last->term === $term && $last->updated_at->gt(now()->subMinutes(30))) {
            return; // the same search with another page, sort or filter
        }
        $values = ['term' => $term, 'results' => $results, 'locale' => app()->getLocale(), 'channel' => $channel];
        if ($last && $last->updated_at->gt(now()->subMinute()) && (str_starts_with($term, $last->term) || str_starts_with($last->term, $term))) {
            $last->update($values);

            return;
        }
        SiteSearch::create($values + ['visitor' => $visitor]);
    }

    /** Visits of the ready-made home page, written by bootstrap/fast-home.php. Every minute from the scheduler. */
    public static function import(): int
    {
        $log = HomePageCache::dir().'/visits.log';
        $work = $log.'.import';
        // A leftover from an interrupted run is finished first.
        if (! is_file($work) && ! (is_file($log) && @rename($log, $work))) {
            return 0;
        }
        $n = 0;
        $banners = [];
        foreach (file($work, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $v = json_decode($line, true);
            if (! is_array($v) || ! isset($v['t'], $v['l'])) {
                continue;
            }
            foreach ((array) ($v['b'] ?? []) as $id) {
                $banners[(int) $id] = ($banners[(int) $id] ?? 0) + 1;
            }
            self::record(['page' => 'home', 'locale' => (string) $v['l'], 'ip' => $v['ip'] ?? null, 'agent' => $v['ua'] ?? null,
                'referrer' => $v['r'] ?? null, 'at' => Carbon::createFromTimestamp((int) $v['t'], config('app.timezone'))]);
            $n++;
        }
        foreach ($banners as $id => $views) {
            Banner::whereKey($id)->toBase()->increment('views', $views);
        }
        @unlink($work);

        return $n;
    }

    private static function visitor(?string $ip, ?string $agent, Carbon $at): string
    {
        return substr(hash_hmac('sha256', $at->toDateString().'|'.$ip.'|'.$agent, (string) config('app.key')), 0, 16);
    }

    /** google / yandex / telegram / another site's address / direct; null when they came from a page of this site. */
    private static function source(?string $referrer): ?string
    {
        $host = strtolower((string) parse_url((string) $referrer, PHP_URL_HOST));
        if ($host === '') {
            return 'direct';
        }
        $host = preg_replace('/^(www|m)\./', '', $host);
        if ($host === preg_replace('/^www\./', '', (string) parse_url((string) config('app.url'), PHP_URL_HOST))) {
            return null;
        }
        foreach (['google' => '/(^|\.)google\./', 'yandex' => '/(^|\.)(yandex\.|ya\.ru$)/', 'bing' => '/(^|\.)bing\.com$/',
            'telegram' => '/(^|\.)(t\.me|telegram\.org)$/', 'instagram' => '/(^|\.)instagram\.com$/', 'facebook' => '/(^|\.)facebook\.com$/'] as $name => $pattern) {
            if (preg_match($pattern, $host)) {
                return $name;
            }
        }

        return mb_substr($host, 0, 60);
    }
}
