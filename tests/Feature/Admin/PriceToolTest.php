<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Seller\ListingForm;
use App\Models\Category;
use App\Support\Packing;
use Livewire\Livewire;

class PriceToolTest extends AdminTestCase
{
    public function test_packing_converts_between_units(): void
    {
        $p = new Packing(perRoll: 1000, rollsPerBox: 6, boxesPerCarton: 4);
        $this->assertSame(6000.0, $p->ratio('boxes', 'labels', true));
        $this->assertSame(24.0, $p->ratio('cartons', 'rolls', true));
        $this->assertSame(1 / 6, $p->ratio('rolls', 'boxes', true));
        $this->assertNull((new Packing(rollsPerBox: 6))->ratio('rolls', 'labels', true));
        // Goods without rolls go straight from piece to box.
        $this->assertSame(10.0, (new Packing(perBox: 10))->ratio('boxes', 'pcs', false));
        $this->assertSame('38 000', Packing::money(38000, 'UZS'));
        $this->assertSame('1.5', Packing::money(1.5, 'USD'));
    }

    public function test_seller_sets_unit_price_and_own_box_price(): void
    {
        $form = Livewire::actingAs($this->seller)->test(ListingForm::class)
            ->set('category_id', $this->labels->id)->set('values', $this->labelValues())
            ->set('quantity', 120)->set('unit', 'rolls')
            ->set('rolls_per_box', 6)->set('price', 40000);

        // Box price suggested from the packing; batch total from the unit price.
        $preview = $form->instance()->pricePreview;
        $this->assertSame(240000.0, $preview['units']['boxes']['price']);
        $this->assertFalse($preview['units']['boxes']['own']);
        $this->assertSame(4800000.0, $preview['batch']);

        $form->set('unit_prices.boxes', 228000)->set('unit_prices.cartons', 5)->call('save')->assertHasNoErrors();

        $listing = $this->seller->seller->listings()->latest('id')->first();
        $this->assertSame('40000.00', $listing->price);
        $this->assertEquals(['boxes' => 228000], $listing->unit_prices); // cartons are not a label unit
        $this->assertSame(6, $listing->rolls_per_box);
        $table = $listing->load('values.attribute', 'category')->priceTable();
        $this->assertTrue($table['units']['boxes']['own']);
        $this->assertSame(228000.0, $table['units']['boxes']['price']);
    }

    public function test_units_follow_category_and_purpose(): void
    {
        $paper = Category::where('slug', 'thermal-paper')->first();
        $purpose = $paper->fieldAttributes()->firstWhere('code', 'paper_purpose');
        $option = fn (string $en) => $purpose->options->first(fn ($o) => $o->t('value', 'en') === $en)->id;

        $form = Livewire::actingAs($this->seller)->test(ListingForm::class)->set('category_id', $this->labels->id);
        $this->assertSame(['labels', 'rolls', 'boxes'], $form->instance()->units);

        $form->set('category_id', $paper->id)->set('values', [$purpose->id => $option('Receipt')]);
        $this->assertSame(['rolls', 'boxes', 'cartons'], $form->instance()->units);
        $form->set('values', [$purpose->id => $option('Price tag')]);
        $this->assertSame(['price_tags', 'rolls', 'boxes'], $form->instance()->units);

        $form->set('category_id', Category::where('slug', 'printers')->value('id'));
        $this->assertSame(['pcs', 'boxes'], $form->instance()->units);
        $this->assertSame(['pcs'], $form->instance()->quantityUnits); // counted in pieces only
        // Equipment (2026-12-18): one sell price, no packing, no box or batch price; the quantity is for information.
        $this->assertTrue($form->instance()->singlePrice);
        $this->assertSame([], $form->instance()->packingFields);
        $form->set('pcs_per_box', 4);
        $this->assertSame(['pcs'], $form->instance()->priceUnits);
        $form->set('formStep', 3)->assertSee(__('Sell price'))->assertDontSee(__('Price for the whole batch'));

        $printer = new \App\Models\Listing(['category_id' => Category::where('slug', 'printers')->value('id'), 'unit' => 'pcs', 'price' => 1000, 'quantity' => 5, 'pcs_per_box' => 2]);
        $this->assertSame(['units' => ['pcs' => ['price' => 1000.0, 'own' => true]], 'batch' => null], $printer->priceTable());
    }

    public function test_price_boxes_explain_the_conversion_and_the_batch_total_sets_the_unit_price(): void
    {
        $f = fn (string $code) => $this->labels->fieldAttributes()->firstWhere('code', $code);
        $page = \Livewire\Livewire::actingAs($this->seller)->test(\App\Livewire\Admin\CategoryItems::class, ['category' => $this->labels])
            ->set('values', $this->labelValues())->set('quantity', 120)->set('unit', 'rolls');

        // Nothing to convert with yet: the box says what to fill in.
        $hints = $page->instance()->priceHints;
        $this->assertStringNotContainsString('≈', $hints['labels']);
        $this->assertStringNotContainsString('≈', $hints['boxes']);

        $page->set("values.{$f('labels_per_roll')->id}", 1000)->set('rolls_per_box', 12)->set('price', 38000);
        $hints = $page->instance()->priceHints;
        $this->assertMatchesRegularExpression('/^≈ 456 000 · 1 \\S+ = 12 /u', $hints['boxes']);   // 1 box = 12 rolls
        $this->assertMatchesRegularExpression('/^≈ 38 · 1 \\S+ = 1 000 /u', $hints['labels']);     // 1 roll = 1000 labels

        // The whole batch: 120 rolls for 4 800 000 → 40 000 per roll.
        $page->set('batch_price', '4 800 000')->assertSet('price', 40000.0);
    }

    public function test_label_quantity_is_counted_in_labels_or_rolls_but_boxes_keep_a_price(): void
    {
        $page = \Livewire\Livewire::actingAs($this->seller)->test(\App\Livewire\Admin\CategoryItems::class, ['category' => $this->labels]);
        $this->assertSame(['labels', 'rolls'], $page->instance()->quantityUnits);
        $page->set('unit', 'boxes')->assertSet('unit', 'labels'); // not a quantity unit for labels
        $this->assertContains('boxes', $page->instance()->units); // still priced per box
    }

    public function test_a_label_price_alone_fills_the_other_placeholders_and_the_roll_price(): void
    {
        $f = fn (string $code) => $this->labels->fieldAttributes()->firstWhere('code', $code);
        $page = \Livewire\Livewire::actingAs($this->seller)->test(\App\Livewire\Admin\CategoryItems::class, ['category' => $this->labels])
            ->set('values', $this->labelValues())->set("values.{$f('labels_per_roll')->id}", 1000)
            ->set('quantity', 50)->set('unit', 'rolls')->set('rolls_per_box', 10)
            ->set('unit_prices.labels', 40); // only 1 label = 40

        $hints = $page->instance()->priceHints;
        $this->assertStringStartsWith('≈ 40 000', $hints['rolls']);   // 1 roll = 1 000 labels
        $this->assertStringStartsWith('≈ 400 000', $hints['boxes']);  // 1 box = 10 rolls
        $this->assertSame(2000000.0, $page->instance()->pricePreview['batch']); // 50 rolls

        // Saving works it out: the roll price is 40 000.
        $page->call('nextStep')->assertHasNoErrors()->assertSet('price', 40000.0);
    }
}
