<?php

namespace Tests\Feature\Storefront;

use App\Livewire\Storefront\Catalog;
use App\Services\ListingService;
use Livewire\Livewire;
use Tests\Feature\Admin\AdminTestCase;

/** Language in storefront URLs: uz without prefix, /en /ru /zh; hreflang and sitemap list every version. */
class LocalizedUrlsTest extends AdminTestCase
{
    private function live()
    {
        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => 'L', 'quantity' => 10, 'unit' => 'rolls',
            'price_on_request' => true,
        ], $this->labelValues());
        $service->approve($listing);

        return $listing->fresh();
    }

    public function test_each_language_has_its_own_url(): void
    {
        $this->get('/ru')->assertOk()->assertSee('<html lang="ru">', false);
        $this->get('/zh/c/'.$this->labels->slug)->assertOk()->assertSee('<html lang="zh">', false);
        $this->get('/')->assertOk()->assertSee('<html lang="uz">', false);
        $this->get('/de')->assertNotFound();
        $this->get('/uz/catalog')->assertNotFound(); // Uzbek has no prefix
    }

    public function test_url_language_wins_over_the_session_and_links_stay_in_it(): void
    {
        $listing = $this->live();

        $this->withSession(['locale' => 'en'])->get('/ru/listings/'.$listing->slug)->assertOk()
            ->assertSee('<html lang="ru">', false)
            ->assertSee('href="'.url('/ru/c/'.$this->labels->slug).'"', false)
            ->assertSessionHas('locale', 'ru');
    }

    public function test_indexable_pages_have_hreflang_and_canonical_in_their_language(): void
    {
        $this->get('/en/c/'.$this->labels->slug)->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/en/c/'.$this->labels->slug).'">', false)
            ->assertSee('hreflang="ru" href="'.url('/ru/c/'.$this->labels->slug).'"', false)
            ->assertSee('hreflang="uz" href="'.url('/c/'.$this->labels->slug).'"', false)
            ->assertSee('hreflang="x-default" href="'.url('/c/'.$this->labels->slug).'"', false);

        // Filtered pages are noindex: no hreflang.
        $this->get('/en/c/'.$this->labels->slug.'?q=x')->assertDontSee('rel="alternate" hreflang="ru"', false);
    }

    public function test_language_switcher_keeps_the_page_and_filters(): void
    {
        $this->get('/c/'.$this->labels->slug.'?stock=1')
            ->assertSee('href="'.url('/zh/c/'.$this->labels->slug).'?stock=1"', false);
    }

    public function test_sitemap_lists_every_language(): void
    {
        $listing = $this->live();

        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('<loc>'.url('/ru/listings/'.$listing->slug).'</loc>', false)
            ->assertSee('<loc>'.url('/listings/'.$listing->slug).'</loc>', false)
            ->assertSee('xhtml:link rel="alternate" hreflang="zh"', false);
    }

    public function test_livewire_updates_keep_the_url_language(): void
    {
        app()->setLocale('ru');
        Livewire::withUrlParams(['locale' => 'ru'])->test(Catalog::class, ['category' => $this->labels])
            ->set('stock', true)->assertSee('ru', false);
        $this->assertSame('ru', app()->getLocale());
    }
}
