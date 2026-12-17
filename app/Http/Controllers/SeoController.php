<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Listing;
use App\Support\Locales;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Response;

/** robots.txt and sitemap.xml: only what buyers may see (visible listings, active categories). */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /livewire',
            'Disallow: /telegram',
            'Disallow: /locale',
            'Disallow: /login',
            'Disallow: /offer/',
            'Disallow: /b/',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /logout',
            '',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addMinutes(30), function (): string {
            // Every page in every language, each listing its language versions (hreflang). noindex pages stay out.
            $pages = [['home', [], null], ['about', [], null], ['contacts', [], null], ['news.index', [], \App\Models\News::published()->max('published_at') ? \Illuminate\Support\Carbon::parse(\App\Models\News::published()->max('published_at')) : null]];
            foreach (\App\Models\News::published()->get(['slug', 'updated_at']) as $n) {
                $pages[] = ['news.show', [$n->slug], $n->updated_at];
            }
            foreach (Category::where('is_active', true)->orderBy('sort')->get() as $c) {
                $pages[] = ['catalog.category', [$c], $c->updated_at];
            }
            // Label items with something on sale.
            foreach (\App\Models\Item::where('status', \App\Models\Item::APPROVED)->whereHas('batches', fn ($q) => $q->visibleOnStorefront())->get(['slug', 'updated_at']) as $i) {
                $pages[] = ['items.show', [$i->slug], $i->updated_at];
            }
            Listing::visibleOnStorefront()->select(['id', 'slug', 'updated_at'])->orderBy('id')
                ->chunkById(500, function ($chunk) use (&$pages) {
                    foreach ($chunk as $l) {
                        $pages[] = ['listings.show', [$l->slug], $l->updated_at];
                    }
                });

            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
                .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
            foreach ($pages as [$name, $params, $lastmod]) {
                $versions = collect(Locales::all())->mapWithKeys(fn ($l) => [$l => Locales::route($name, $params, $l)]);
                $links = $versions->map(fn ($href, $l) => '<xhtml:link rel="alternate" hreflang="'.$l.'" href="'.e($href).'"/>')->implode('')
                    .'<xhtml:link rel="alternate" hreflang="x-default" href="'.e($versions[Locales::default()]).'"/>';
                foreach ($versions as $href) {
                    $out .= '  <url><loc>'.e($href).'</loc>'.($lastmod ? '<lastmod>'.$lastmod->toAtomString().'</lastmod>' : '').$links.'</url>'."\n";
                }
            }

            return $out.'</urlset>'."\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
