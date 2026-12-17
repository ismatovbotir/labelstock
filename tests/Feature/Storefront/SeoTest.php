<?php

namespace Tests\Feature\Storefront;

use App\Models\LabelShape;
use App\Models\Listing;
use App\Models\Seller;
use App\Services\ListingService;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Admin\AdminTestCase;

/** Titles, canonical, robots, JSON-LD, robots.txt and sitemap.xml of the buyer-facing pages. */
class SeoTest extends AdminTestCase
{
    private function batch(string $suffix, ?int $price = null, ?Seller $seller = null, int $quantity = 100): Listing
    {
        $a = fn (string $code) => $this->labels->attributes->firstWhere('code', $code);
        $values = [
            $a('size')->id => ['w' => 58, 'h' => 40],
            $a('shape')->id => LabelShape::where('slug', 'rectangle')->value('id'),
            $a('material')->id => $a('material')->options[0]->id,
            $a('core')->id => $a('core')->options[2]->id,
        ];
        $service = app(ListingService::class);
        $listing = $service->save($seller ?? $this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => $suffix, 'quantity' => $quantity, 'unit' => 'rolls',
            'price_on_request' => $price === null, 'price' => $price,
        ], $values);
        $service->approve($listing);

        return $listing->fresh();
    }

    /** @return list<array<string, mixed>> */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $this->assertNotEmpty($m[1], 'no JSON-LD found');

        return array_map(function ($raw) {
            $data = json_decode($raw, true);
            $this->assertIsArray($data, 'invalid JSON-LD');

            return $data;
        }, $m[1]);
    }

    private function ofType(array $blocks, string $type): array
    {
        return collect($blocks)->firstWhere('@type', $type) ?? $this->fail("no $type block");
    }

    public function test_listing_has_product_offer_with_price_and_in_stock(): void
    {
        $listing = $this->batch('Seo', 38000);
        $html = $this->get(route('listings.show', $listing->slug))->assertOk()->getContent();

        $product = $this->ofType($this->jsonLd($html), 'Product');
        $this->assertSame($listing->t('name'), $product['name']);
        $this->assertSame('https://schema.org/InStock', $product['offers']['availability']);
        $this->assertSame('38000', $product['offers']['price']);
        $this->assertSame($listing->currency, $product['offers']['priceCurrency']);
        $this->assertSame($listing->seller->name, $product['offers']['seller']['name']);
        $this->assertArrayNotHasKey('aggregateRating', $product);
        $crumbs = $this->ofType($this->jsonLd($html), 'BreadcrumbList');
        $this->assertSame(route('listings.show', $listing->slug), collect($crumbs['itemListElement'])->last()['item']);

        $this->assertStringContainsString('<link rel="canonical" href="'.route('listings.show', $listing->slug).'">', $html);
        $this->assertStringContainsString('content="index,follow"', $html);
        $this->assertStringContainsString('property="og:type" content="product"', $html);
        preg_match('#<title>(.*?)</title>#', html_entity_decode($html), $t);
        $this->assertLessThanOrEqual(60, mb_strlen($t[1]));
        preg_match('#name="description" content="(.*?)"#', html_entity_decode($html), $d);
        $this->assertLessThanOrEqual(160, mb_strlen($d[1]));
    }

    public function test_price_on_request_has_no_price_and_out_of_stock_is_marked(): void
    {
        $listing = $this->batch('NoPrice', null);
        $offer = $this->ofType($this->jsonLd($this->get(route('listings.show', $listing->slug))->getContent()), 'Product')['offers'];
        $this->assertArrayNotHasKey('price', $offer);
        $this->assertArrayNotHasKey('priceCurrency', $offer);

        $listing->forceFill(['in_stock' => false])->save();
        $offer = $this->ofType($this->jsonLd($this->get(route('listings.show', $listing->slug))->getContent()), 'Product')['offers'];
        $this->assertSame('https://schema.org/OutOfStock', $offer['availability']);
    }

    public function test_hidden_listing_is_404_and_not_in_sitemap(): void
    {
        $live = $this->batch('Live', 100);
        $hidden = $this->batch('Hidden', 100, Seller::factory()->create(['status' => 'pending']));

        $this->get(route('listings.show', $hidden->slug))->assertNotFound();
        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString(route('listings.show', $live->slug), $xml);
        $this->assertStringNotContainsString($hidden->slug, $xml);
        $this->assertStringContainsString(route('catalog.category', $this->labels), $xml);
        $this->assertStringContainsString('<lastmod>', $xml);
    }

    public function test_robots_txt_disallows_private_areas_and_points_to_sitemap(): void
    {
        $txt = $this->get('/robots.txt')->assertOk()->getContent();
        foreach (['/admin', '/livewire', '/telegram', '/locale', '/login'] as $path) {
            $this->assertStringContainsString('Disallow: '.$path, $txt);
        }
        $this->assertStringNotContainsString('Disallow: /register', $txt);
        $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $txt);
    }

    public function test_category_page_is_indexable_with_item_list_and_filtered_variants_are_noindex(): void
    {
        $listing = $this->batch('Cat', 100);
        $clean = route('catalog.category', $this->labels);

        $html = $this->get($clean)->assertOk()->getContent();
        $this->assertStringContainsString('content="index,follow"', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.$clean.'">', $html);
        $list = $this->ofType($this->jsonLd($html), 'ItemList');
        $this->assertSame(route('listings.show', $listing->slug), $list['itemListElement'][0]['url']);
        $this->ofType($this->jsonLd($html), 'BreadcrumbList');

        $core = $this->labels->attributes->firstWhere('code', 'core');
        foreach ([['q' => 'Cat'], ['f' => ['core' => [$core->options[2]->id]]], ['sort' => 'price_asc']] as $query) {
            $html = $this->get($clean.'?'.http_build_query($query))->assertOk()->getContent();
            $this->assertStringContainsString('content="noindex,follow"', $html);
            $this->assertStringContainsString('<link rel="canonical" href="'.$clean.'">', $html);
        }

        $html = $this->get('/catalog?q=58')->getContent();
        $this->assertStringContainsString('content="noindex,follow"', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('catalog').'">', $html);
    }

    public function test_home_has_organization_and_website_search_action_and_auth_pages_are_noindex(): void
    {
        $blocks = $this->jsonLd($this->get('/')->assertOk()->getContent());
        $this->assertSame('LabelStock', $this->ofType($blocks, 'Organization')['name']);
        $site = $this->ofType($blocks, 'WebSite');
        $this->assertSame(route('catalog').'?q={search_term_string}', $site['potentialAction']['target']['urlTemplate']);

        $this->get('/login')->assertOk()->assertSee('content="noindex,follow"', false);
        $this->get('/register')->assertOk()->assertSee('content="noindex,follow"', false);
    }

    public function test_og_locale_follows_site_language(): void
    {
        $this->get('/ru')->assertSee('<html lang="ru">', false)->assertSee('property="og:locale" content="ru_RU"', false);
    }
}
