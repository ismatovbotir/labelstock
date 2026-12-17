<?php

namespace Tests\Feature\Storefront;

use App\Livewire\Storefront\Catalog;
use App\Models\Category;
use App\Models\LabelShape;
use App\Models\Listing;
use App\Models\Seller;
use App\Services\ListingService;
use Livewire\Livewire;
use Tests\Feature\Admin\AdminTestCase;

/** Home page and the filtered catalog: only visible listings, attribute filters, facet counts, search, sort. */
class CatalogTest extends AdminTestCase
{
    private function attr(string $code)
    {
        return $this->labels->attributes->firstWhere('code', $code);
    }

    /** A live label batch with the given size, core option index, material option index and price. */
    private function batch(string $suffix, int $w, int $h, int $core, int $material, ?int $price = null, ?Seller $seller = null): Listing
    {
        $values = [
            $this->attr('size')->id => ['w' => $w, 'h' => $h],
            $this->attr('shape')->id => LabelShape::where('slug', 'rectangle')->value('id'),
            $this->attr('material')->id => $this->attr('material')->options[$material]->id,
            $this->attr('core')->id => $this->attr('core')->options[$core]->id,
        ];
        $service = app(ListingService::class);
        $listing = $service->save($seller ?? $this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => $suffix, 'quantity' => 100, 'unit' => 'rolls',
            'price_on_request' => $price === null, 'price' => $price,
        ], $values);
        $service->approve($listing);

        return $listing->fresh();
    }

    public function test_home_page_shows_categories_and_fresh_stock(): void
    {
        $listing = $this->batch('Home', 58, 40, 2, 0, 38000);

        $this->get('/')->assertOk()
            ->assertSee($this->labels->t('name'))
            ->assertSee($listing->t('name'))
            ->assertSee(route('catalog.category', $this->labels));
    }

    public function test_catalog_lists_only_visible_listings(): void
    {
        $live = $this->batch('Live', 58, 40, 2, 0);
        $draft = app(ListingService::class)->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => 'Draft', 'quantity' => 5, 'unit' => 'rolls', 'price_on_request' => true,
        ], $this->labelValues());
        $pendingSeller = Seller::factory()->create(['status' => 'pending']);
        $hidden = $this->batch('Pending seller', 58, 40, 2, 0, null, $pendingSeller);

        $this->get(route('catalog.category', $this->labels))->assertOk()
            ->assertSee($live->t('name'))
            ->assertDontSee($draft->t('name'))
            ->assertDontSee($hidden->t('name'));
    }

    public function test_option_filters_narrow_results_and_facets_count_the_other_filters(): void
    {
        $a = $this->batch('A', 58, 40, 2, 0);
        $b = $this->batch('B', 58, 40, 0, 0);
        $c = $this->batch('C', 100, 150, 2, 1);
        $core76 = $this->attr('core')->options[2]->id;
        $paper = $this->attr('material')->options[0]->id;

        $page = Livewire::test(Catalog::class, ['category' => $this->labels])
            ->call('toggle', 'core', $core76)
            ->assertSee($a->t('name'))->assertSee($c->t('name'))->assertDontSee($b->t('name'))
            ->assertSet('f', ['core' => [$core76]]);

        // Material counts are computed with the core filter applied: A and C have core 76.
        $facets = $page->viewData('facets');
        $material = collect($facets)->firstWhere('code', 'material');
        $this->assertSame(1, $material['options']->firstWhere('id', $paper)['count']);
        // Core counts ignore their own filter, so the other core still shows.
        $core = collect($facets)->firstWhere('code', 'core');
        $this->assertSame(2, $core['options']->firstWhere('id', $core76)['count']);
        $this->assertSame(1, $core['options']->firstWhere('id', $this->attr('core')->options[0]->id)['count']);

        $page->call('toggle', 'material', $paper)
            ->assertSee($a->t('name'))->assertDontSee($c->t('name'))
            ->call('clearAll')->assertSee($b->t('name'));
    }

    public function test_size_range_filter_and_shareable_url(): void
    {
        $small = $this->batch('Small', 40, 30, 2, 0);
        $big = $this->batch('Big', 100, 150, 2, 0);

        Livewire::withQueryParams(['r' => ['size_w' => ['min' => '50']]])
            ->test(Catalog::class, ['category' => $this->labels])
            ->assertSee($big->t('name'))->assertDontSee($small->t('name'))
            ->set('r.size_w.min', '')->set('r.size_h.max', '35')
            ->assertSee($small->t('name'))->assertDontSee($big->t('name'));
    }

    public function test_search_sort_and_stock_toggle(): void
    {
        $cheap = $this->batch('Cheapo', 58, 40, 2, 0, 10000);
        $dear = $this->batch('Pricey', 58, 40, 2, 0, 90000);
        $dear->update(['in_stock' => false]);

        Livewire::test(Catalog::class)->set('q', 'Cheapo')->assertSee($cheap->t('name'))->assertDontSee($dear->t('name'));

        $names = Livewire::test(Catalog::class, ['category' => $this->labels])->set('sort', 'price_desc')
            ->viewData('listings')->pluck('id')->all();
        $this->assertSame([$cheap->id, $dear->id], $names); // in-stock first, then price

        Livewire::test(Catalog::class, ['category' => $this->labels])->set('stock', true)
            ->assertSee($cheap->t('name'))->assertDontSee($dear->t('name'));
    }

    public function test_sub_categories_are_included_and_can_be_picked(): void
    {
        $label = $this->batch('Plain', 58, 40, 2, 0);
        $rfid = Category::where('slug', 'rfid-labels')->firstOrFail();
        $rfidListing = $label->replicate()->forceFill(['category_id' => $rfid->id, 'slug' => 'rfid-x', 'name' => 'RFID inlay roll']);
        $rfidListing->save();

        Livewire::test(Catalog::class, ['category' => $this->labels])
            ->assertSee('RFID inlay roll')->assertSee($label->t('name'))
            ->set('sub', 'rfid-labels')->assertSee('RFID inlay roll')->assertDontSee($label->t('name'));

        $this->get(route('catalog.category', $rfid))->assertOk()->assertSee('RFID inlay roll');
    }

    public function test_inactive_category_is_not_found(): void
    {
        $this->labels->update(['is_active' => false]);
        $this->get(route('catalog.category', $this->labels))->assertNotFound();
    }

    public function test_home_fresh_stock_shows_only_labels_and_thermal_paper(): void
    {
        $service = app(\App\Services\ListingService::class);
        $label = $service->save($this->seller->seller, ['category_id' => $this->labels->id, 'name_suffix' => 'FreshLabel', 'quantity' => 5, 'unit' => 'rolls', 'price_on_request' => true], $this->labelValues());
        $printers = \App\Models\Category::where('slug', 'printers')->with('attributes.options')->first();
        $attr = fn (string $code) => $printers->attributes->firstWhere('code', $code);
        $printer = $service->save($this->seller->seller, ['category_id' => $printers->id, 'name_suffix' => 'FreshPrinter', 'quantity' => 1, 'unit' => 'pcs', 'price_on_request' => true],
            [$attr('brand')->id => $attr('brand')->options[0]->id, $attr('model')->id => 'ZD421', $attr('condition')->id => $attr('condition')->options[0]->id]);
        $service->approve($label);
        $service->approve($printer);

        $latest = $this->get('/')->assertOk()->viewData('latest');
        $this->assertTrue($latest->contains($label));
        $this->assertFalse($latest->contains($printer));
    }

    public function test_home_spec_finder_offers_only_sizes_in_stock_and_links_to_the_filtered_catalog(): void
    {
        $this->batch('Finder', 58, 40, 2, 0, 38000);

        $page = $this->get('/')->assertOk();
        $size = collect($page->viewData('finder'))->firstWhere('key', 'size');
        $this->assertSame('58×40', $size['chips'][0]['label']);
        $this->assertSame(1, $size['chips'][0]['count']);
        $this->assertStringContainsString('r%5Bsize_w%5D%5Bmin%5D=58', $size['chips'][0]['url']);
        // The link really filters: the catalog with it finds the batch.
        $this->get($size['chips'][0]['url'])->assertOk()->assertSee('Finder');
        // FAQ is on the page and in the JSON-LD.
        $page->assertSee(__('Is LabelStock free?'))->assertSee('"@type":"FAQPage"', false);
        // What LabelStock offers buyers and sellers is shown; the super admin side is not.
        $page->assertSee(__('Everything in LabelStock'))->assertSee(__('Sell without a password'));
        foreach (['Moderation', 'super admin', 'Super admin', 'Merge items', 'Claude', 'Admin alerts'] as $secret) {
            $page->assertDontSee($secret);
        }
    }

    public function test_brand_filter_finds_every_product_of_the_brand_in_every_category(): void
    {
        $this->seller->seller->startTrial(); // printers and ribbons are paid categories
        $service = app(ListingService::class);
        $make = function (string $slug, string $brandCode, string $brand, string $suffix) use ($service) {
            $category = Category::where('slug', $slug)->with('attributes.options')->firstOrFail();
            $values = [];
            foreach ($category->fieldAttributes() as $a) {
                if ($a->code === $brandCode) {
                    $values[$a->id] = $a->options->firstOrFail(fn ($o) => $o->value === $brand)->id;
                } elseif ($a->is_required) {
                    $values[$a->id] = match ($a->type->value) {
                        'select' => $a->options[0]->id, 'multiselect' => [$a->options[0]->id], 'number' => 1, default => 'X1',
                    };
                }
            }
            $listing = $service->save($this->seller->seller, ['category_id' => $category->id, 'name_suffix' => $suffix, 'quantity' => 2, 'unit' => 'pcs', 'price' => 1000], $values);
            $service->approve($listing);

            return $listing;
        };
        $make('printers', 'brand', 'Zebra', 'ZebraPrinterX');
        $make('ribbons', 'ribbon_brand', 'Zebra', 'ZebraRibbonX');
        $make('printers', 'brand', 'TSC', 'TscPrinterX');

        Livewire::withQueryParams(['brand' => 'zebra'])->test(Catalog::class)
            ->assertSee('ZebraPrinterX')->assertSee('ZebraRibbonX')->assertDontSee('TscPrinterX')
            ->call('clearBrand')->assertSee('TscPrinterX');
    }
}
