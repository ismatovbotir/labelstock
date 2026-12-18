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
    /** The label data the page hands to the browser. */
    public static function labelsOf(\Illuminate\Testing\TestResponse $res): array
    {
        preg_match('/window\.BOX_LABELS = (\{.*?\});\n/s', $res->getContent(), $m);

        return json_decode($m[1] ?? 'null', true) ?? [];
    }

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

        // The browser draws the labels: the page carries their data, one per box, each QR with its box number.
        $res = $this->actingAs($this->seller)->get(route('admin.listings.box-labels', $listing))->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex')->assertSee('js/box-labels.js', false)->assertSee('size: 58mm 40mm', false);
        $data = $this->labelsOf($res);
        $this->assertCount(9, $data['labels']);
        $this->assertSame('print', $data['mode']);
        $this->assertSame([BoxLabels::batchNumber($listing), 1, 9], [$data['labels'][0]['number'], $data['labels'][0]['box'], $data['labels'][0]['total']]);
        $this->assertStringEndsWith('/batch/'.BoxLabels::batchNumber($listing).'?box=9', $data['labels'][8]['url']);
        $this->assertTrue($data['labels'][8]['part']);                           // box 9 holds the 4 rolls left
        $this->assertStringStartsWith('4 '.__('rolls'), $data['labels'][8]['perBox']);
        $this->assertStringStartsWith('12 '.__('rolls'), $data['labels'][0]['perBox']);
        $this->assertArrayNotHasKey('company', $data['labels'][0]);              // no contact info on the label

        // The seller can print a few boxes from a given number.
        $data = $this->labelsOf($this->actingAs($this->seller)->get(route('admin.listings.box-labels', [$listing, 'boxes' => 2, 'from' => 5])));
        $this->assertSame([5, 6], array_column($data['labels'], 'box'));

        // Two buttons: Download makes the PDF in the browser, Print opens the print dialog.
        $data = $this->labelsOf($this->actingAs($this->seller)->get(route('admin.listings.box-labels', [$listing, 'mode' => 'download'])));
        $this->assertSame(['download', 'box-labels-'.BoxLabels::batchNumber($listing).'.pdf'], [$data['mode'], $data['file']]);
        $this->actingAs($this->seller)->get(route('admin.listings.box-labels', [$listing, 'mode' => 'inline']))->assertSessionHasErrors('mode');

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
        $this->assertCount(1, $this->labelsOf($this->actingAs($this->seller)->get(route('admin.listings.box-labels', $listing)))['labels']);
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
