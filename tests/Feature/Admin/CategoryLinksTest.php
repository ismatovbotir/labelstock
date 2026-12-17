<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Super\CategoryLinks;
use App\Models\Category;
use App\Models\CategoryLink;
use App\Models\Listing;
use App\Services\ListingService;
use Livewire\Livewire;

class CategoryLinksTest extends AdminTestCase
{
    private function option(Category $category, string $code, string $en): int
    {
        return $category->fieldAttributes()->firstWhere('code', $code)->options->first(fn ($o) => $o->t('value', 'en') === $en)->id;
    }

    private function liveListing(Category $category, array $values): Listing
    {
        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, ['category_id' => $category->id, 'quantity' => 5, 'unit' => $category->isStock() ? 'rolls' : 'pcs', 'price_on_request' => true], $values);
        $service->approve($listing);

        return $listing->fresh();
    }

    public function test_super_admin_links_categories_and_listing_pages_show_them(): void
    {
        CategoryLink::query()->delete();
        $printers = Category::where('slug', 'printers')->firstOrFail();
        $tt = $this->option($this->labels, 'material', 'Thermal transfer');
        $dt = $this->option($this->labels, 'material', 'Direct thermal');
        $ttPrinter = $this->option($printers, 'print_method', 'Thermal transfer');

        Livewire::actingAs($this->super)->test(CategoryLinks::class)
            ->set('category_id', (string) $this->labels->id)->set('when_option_id', (string) $tt)
            ->set('target_category_id', (string) $printers->id)->set('target_option_id', (string) $ttPrinter)
            ->call('add')->assertHasNoErrors()
            // Same link twice, or a category linked to itself: refused.
            ->set('category_id', (string) $this->labels->id)->set('when_option_id', (string) $tt)
            ->set('target_category_id', (string) $printers->id)->set('target_option_id', (string) $ttPrinter)
            ->call('add')->assertHasErrors('target_category_id')
            ->set('target_category_id', (string) $this->labels->id)->call('add')->assertHasErrors('target_category_id');
        $this->assertSame(1, CategoryLink::count());

        $attr = fn (Category $c, string $code) => $c->fieldAttributes()->firstWhere('code', $code)->id;
        $printer = $this->liveListing($printers, [
            $attr($printers, 'brand') => $this->option($printers, 'brand', 'Zebra'), $attr($printers, 'model') => 'ZT411',
            $attr($printers, 'condition') => $this->option($printers, 'condition', 'New'), $attr($printers, 'print_method') => $ttPrinter,
        ]);
        $ttLabel = $this->liveListing($this->labels, [$attr($this->labels, 'material') => $tt] + $this->labelValues());
        $dtLabel = $this->liveListing($this->labels, [$attr($this->labels, 'material') => $dt] + $this->labelValues());

        $this->get(lroute('listings.show', $ttLabel->slug))->assertOk()->assertSee(__('Goes well with'))->assertSee($printer->t('name'));
        $this->get(lroute('listings.show', $dtLabel->slug))->assertOk()->assertDontSee(__('Goes well with'));

        // Switched off: gone.
        Livewire::actingAs($this->super)->test(CategoryLinks::class)->call('toggle', CategoryLink::first()->id);
        $this->get(lroute('listings.show', $ttLabel->slug))->assertDontSee(__('Goes well with'));
    }

    public function test_only_the_super_admin_manages_links(): void
    {
        $this->actingAs($this->seller)->get(route('admin.category-links'))->assertForbidden();
    }
}
