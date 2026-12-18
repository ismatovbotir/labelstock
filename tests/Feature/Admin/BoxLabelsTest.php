<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Seller\ListingForm;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Seller;
use App\Models\User;
use App\Support\BoxLabels;
use Livewire\Livewire;

class BoxLabelsTest extends AdminTestCase
{
    private function labelBatch(array $extra = []): Listing
    {
        $form = Livewire::actingAs($this->seller)->test(ListingForm::class)
            ->set('category_id', $this->labels->id)
            ->set('values', $this->labelValues())
            ->set('quantity', 100)->set('unit', 'rolls')->set('price', 38000);
        foreach ($extra as $k => $v) {
            $form->set($k, $v);
        }
        $form->call('save')->assertHasNoErrors();

        return Listing::latest('id')->firstOrFail();
    }

    public function test_the_seller_prints_one_58x40_label_per_box(): void
    {
        $listing = $this->labelBatch(['rolls_per_box' => 12]);
        $this->assertSame(9, BoxLabels::boxCount($listing));                    // 100 rolls ÷ 12 per box, rounded up
        $this->assertStringStartsWith('12 '.__('rolls'), BoxLabels::perBox($listing));

        $pdf = $this->actingAs($this->seller)->get(route('admin.listings.box-labels', $listing))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(9, preg_match_all('#/Type\s*/Page[^s]#', $pdf));     // one page per box
        $this->assertStringContainsString('164.409 113.386', $pdf);              // 58 × 40 mm in points

        // The seller can print a few boxes from a given number.
        $pdf = $this->actingAs($this->seller)->get(route('admin.listings.box-labels', [$listing, 'boxes' => 2, 'from' => 5]))->getContent();
        $this->assertSame(2, preg_match_all('#/Type\s*/Page[^s]#', $pdf));

        // Two buttons: Download saves the file; Print opens a page that shows the PDF and the print dialog.
        $this->actingAs($this->seller)->get(route('admin.listings.box-labels', [$listing, 'mode' => 'download']))
            ->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="box-labels-'.BoxLabels::batchNumber($listing).'.pdf"');
        $this->actingAs($this->seller)->get(route('admin.listings.box-labels', [$listing, 'boxes' => 3, 'mode' => 'print']))
            ->assertOk()->assertSee('mode=inline', false)->assertSee('boxes=3', false)->assertSee('print()', false);

        // The button is in the seller's list.
        $this->actingAs($this->seller)->get(route('admin.listings'))->assertSee(__('Box labels'))->assertSee('value="9"', false)
            ->assertSee('value="print"', false)->assertSee('value="download"', false);
    }

    public function test_the_last_box_says_what_it_really_holds(): void
    {
        $listing = $this->labelBatch(['rolls_per_box' => 12]);           // 100 rolls: 8 full boxes + 4 rolls
        $this->assertStringStartsWith('4 '.__('rolls'), BoxLabels::lastBox($listing));

        $listing->forceFill(['quantity' => 96])->save();                   // 8 full boxes
        $this->assertNull(BoxLabels::lastBox($listing->fresh()));

        $this->assertNull(BoxLabels::lastBox($this->labelBatch()));        // no packing: unknown
    }

    public function test_without_packing_the_seller_says_how_many_boxes(): void
    {
        $listing = $this->labelBatch();
        $this->assertNull(BoxLabels::boxCount($listing));
        $pdf = $this->actingAs($this->seller)->get(route('admin.listings.box-labels', $listing))->assertOk()->getContent();
        $this->assertSame(1, preg_match_all('#/Type\s*/Page[^s]#', $pdf));
        $this->actingAs($this->seller)->get(route('admin.listings.box-labels', [$listing, 'boxes' => 0]))->assertSessionHasErrors('boxes');
    }

    public function test_only_the_owner_prints_and_only_for_roll_goods(): void
    {
        $listing = $this->labelBatch();
        $other = User::factory()->forSeller(Seller::factory()->create())->create();
        $this->actingAs($other)->get(route('admin.listings.box-labels', $listing))->assertForbidden();
        $this->actingAs($this->super)->get(route('admin.listings.box-labels', $listing))->assertForbidden();

        $printers = Category::where('slug', 'printers')->firstOrFail();
        $printer = Listing::forceCreate(['seller_id' => $this->seller->seller_id, 'category_id' => $printers->id, 'name' => 'Printer', 'slug' => 'printer-x',
            'status' => 'draft', 'quantity' => 2, 'unit' => 'pcs', 'price' => 100, 'currency' => 'UZS']);
        $this->assertFalse(BoxLabels::applies($printer));
        $this->actingAs($this->seller)->get(route('admin.listings.box-labels', $printer))->assertNotFound();
    }
}
