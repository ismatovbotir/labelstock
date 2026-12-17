<?php

namespace Tests\Feature\Admin;

use App\Enums\SaleMode;
use App\Livewire\Admin\CategoryItems;
use App\Livewire\Admin\Super\Categories;
use App\Models\Category;
use App\Models\Listing;
use Livewire\Livewire;

/** Surplus stock is only for labels; every other category is a regular sale. */
class SaleModeTest extends AdminTestCase
{
    public function test_labels_and_their_sub_categories_are_stock_others_are_sales(): void
    {
        $this->assertTrue($this->labels->isStock());
        $this->assertTrue(Category::where('slug', 'rfid-labels')->first()->isStock());
        foreach (['ribbons', 'printers', 'pdas', 'scanners', 'accessories'] as $slug) {
            $this->assertSame(SaleMode::Sale, Category::where('slug', $slug)->first()->saleMode(), $slug);
        }
    }

    public function test_sale_listing_has_no_dates_and_sells_in_pieces(): void
    {
        $pdas = Category::where('slug', 'pdas')->firstOrFail();
        $f = fn (string $code) => $pdas->fieldAttributes()->firstWhere('code', $code);

        $page = Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $pdas])
            ->assertSet('unit', 'pcs')
            ->set("values.{$f('brand')->id}", $f('brand')->options[0]->id)
            ->set("values.{$f('model')->id}", 'CT60')
            ->set("values.{$f('condition')->id}", $f('condition')->options[0]->id)
            ->set('quantity', 12)->set('price', 1000)
            ->call('save')->assertHasNoErrors();

        $listing = Listing::where('category_id', $pdas->id)->latest('id')->first();
        $this->assertSame('pcs', $listing->unit);
        // A unit that doesn't belong to a regular sale is corrected to pieces.
        $page->set('unit', 'rolls')->assertSet('unit', 'pcs');
    }

    public function test_label_form_keeps_stock_fields(): void
    {
        Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels])
            ->set('formStep', 3) // quantity and price step
            ->assertSet('unit', 'rolls')
            ->set('formStep', 4)->assertSee(__('Batch life: :n month', ['n' => 1]))->assertDontSee(__('Your paid period')); // labels are free
    }

    public function test_super_admin_sets_how_a_category_sells(): void
    {
        $ribbons = Category::where('slug', 'ribbons')->firstOrFail();

        Livewire::actingAs($this->super)->test(Categories::class)
            ->call('edit', $ribbons->id)->assertSet('sale_mode', 'sale')
            ->set('sale_mode', 'stock')->call('save')->assertHasNoErrors();

        $this->assertTrue($ribbons->fresh()->isStock());
    }
}
