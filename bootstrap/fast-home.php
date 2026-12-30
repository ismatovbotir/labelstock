<?php

/**
 * The home page without starting Laravel (2026-12-30): public/index.php calls this first. On shared hosting the framework
 * alone takes about half a second; the ready page (written by App\Support\HomePageCache) goes out in a few milliseconds.
 * Plain PHP on purpose: no autoloader, no config, no database.
 *
 * Returns null whenever the visitor needs Laravel: signed in (cookie ls_in), a query string, an old browser that
 * needs a form token in the page, no copy, or a copy older than 15 minutes (cron isn't running).
 *
 * @return array{headers: list<string>, html: string}|null
 */
return function (array $server, array $cookies, string $dir): ?array {
    if (($server['REQUEST_METHOD'] ?? '') !== 'GET' || isset($cookies['ls_in'])
        || ! preg_match('#^/([a-z]{2})?$#', (string) ($server['REQUEST_URI'] ?? ''), $m)) {
        return null;
    }
    $agent = (string) ($server['HTTP_USER_AGENT'] ?? '');
    // Browsers that send Sec-Fetch-Site don't need the token (Laravel checks the origin); search bots never post forms.
    if (! isset($server['HTTP_SEC_FETCH_SITE']) && ! preg_match('/bot\b|spider|lighthouse|pagespeed/i', $agent)) {
        return null;
    }
    $copy = @file_get_contents($dir.'/'.($m[1] ?? 'index').'.html');
    if ($copy === false || ($end = strpos($copy, "\n")) === false) {
        return null;
    }
    $meta = json_decode(substr($copy, 0, $end), true);
    if (! is_array($meta) || ($meta['built'] ?? 0) < time() - 900) {
        return null;
    }

    // The visit: counted later by App\Support\Visits::import(). Capped in case cron has stopped.
    $log = $dir.'/visits.log';
    $prefetch = strpos(($server['HTTP_SEC_PURPOSE'] ?? '').($server['HTTP_PURPOSE'] ?? ''), 'prefetch') !== false;
    if (! $prefetch && (int) @filesize($log) < 5000000) {
        $cut = fn ($v, $n) => substr((string) $v, 0, $n);
        @file_put_contents($log, json_encode(['t' => time(), 'l' => $meta['locale'], 'ip' => $server['REMOTE_ADDR'] ?? '', 'ua' => $cut($agent, 400),
            'r' => $cut($server['HTTP_REFERER'] ?? '', 300), 'b' => $meta['banners']], JSON_INVALID_UTF8_SUBSTITUTE)."\n", FILE_APPEND | LOCK_EX);
    }

    $https = ! empty($server['HTTPS']) && $server['HTTPS'] !== 'off';

    return ['headers' => [
        'Content-Type: text/html; charset=UTF-8',
        'Cache-Control: no-cache, private',
        'X-Page-Cache: static',
        // The chosen language, for pages without a language in their address (App\Http\Middleware\SetLocale takes it over).
        'Set-Cookie: ls_lang='.$meta['locale'].'; Path=/; Max-Age=7200; HttpOnly; SameSite=Lax'.($https ? '; Secure' : ''),
    ], 'html' => substr($copy, $end + 1)];
};
