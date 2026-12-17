<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\CategoryItems;
use App\Models\LabelShape;
use App\Models\Listing;
use App\Services\ListingNameBuilder;
use App\Services\ListingService;
use Livewire\Livewire;

/** Size, labels across and gap live on the listing; the shape is only the form. */
class LabelLayoutTest extends AdminTestCase
{
    private function attr(string $code): int
    {
        return $this->labels->attributes->firstWhere('code', $code)->id;
    }

    public function test_size_across_and_gap_are_stored_on_the_listing(): void
    {
        $values = $this->labelValues() + [$this->attr('labels_across') => 3, $this->attr('gap') => 0];
        $listing = app(ListingService::class)->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'quantity' => 10, 'unit' => 'rolls', 'price_on_request' => true,
        ], $values);

        $size = $listing->values->firstWhere('attribute_id', $this->attr('size'));
        $this->assertEquals([58.0, 40.0], [$size->value_number, $size->value_number_2]);
        $this->assertEquals(3, $listing->values->firstWhere('attribute_id', $this->attr('labels_across'))->value_number);
        $this->assertEquals(0, $listing->values->firstWhere('attribute_id', $this->attr('gap'))->value_number); // "no gap" is kept
        $this->assertStringStartsWith('Etiketka 58×40 mm', $listing->name);
    }

    public function test_round_shape_uses_diameter_in_name_and_height(): void
    {
        $circle = LabelShape::where('slug', 'round')->value('id');

        $page = Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels]);
        foreach ($this->labelValues() as $id => $v) {
            $page->set("values.{$id}", $v);
        }
        $page->set("values.{$this->attr('shape')}", $circle)
            ->set("values.{$this->attr('size')}", ['w' => 40, 'h' => 25])
            ->set('quantity', 10)->set('price', 1000)
            ->call('save')->assertHasNoErrors();

        $listing = Listing::sole();
        $this->assertStringStartsWith('Etiketka Ø40 mm', $listing->name);
        $this->assertEquals(40, $listing->values->firstWhere('attribute_id', $this->attr('size'))->value_number_2);
    }

    public function test_size_is_required_and_positive(): void
    {
        $page = Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels]);
        foreach ($this->labelValues() as $id => $v) {
            $page->set("values.{$id}", $v);
        }
        $page->set("values.{$this->attr('size')}", ['w' => 0, 'h' => 40])
            ->set('quantity', 10)->set('price', 1000)
            ->call('save')->assertHasErrors("values.{$this->attr('size')}.w");
    }

    public function test_preview_caption_describes_the_roll(): void
    {
        $page = Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels]);
        $page->set("values.{$this->attr('size')}", ['w' => 43, 'h' => 25])
            ->set("values.{$this->attr('labels_across')}", 3)
            ->set("values.{$this->attr('gap')}", 2);

        $this->assertSame('43×25 mm · 3 ustun · har biri 13×25 mm · oraliq 2 mm · podlojka ≈ 47 mm', $page->instance()->layoutPreview['caption']);
    }

    public function test_gap_zero_reads_no_gap(): void
    {
        app()->setLocale('en');
        $gap = $this->labels->attributes->firstWhere('code', 'gap');
        $this->assertSame('No gap', app(ListingNameBuilder::class)->formatValue($gap, 0, 'en'));
        $this->assertSame('2 mm', app(ListingNameBuilder::class)->formatValue($gap, 2, 'en'));
    }

    public function test_storefront_draws_the_layout(): void
    {
        $listing = app(ListingService::class)->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'quantity' => 10, 'unit' => 'rolls', 'price_on_request' => true,
        ], $this->labelValues() + [$this->attr('labels_across') => 2, $this->attr('gap') => 3]);
        app(ListingService::class)->approve($listing);

        $this->get('/listings/'.$listing->slug)->assertOk()
            ->assertSee('class="label-layout"', false)
            ->assertSee('2 across', false); // in the drawing's aria-label
    }

    public function test_default_library_has_basic_and_jewelry_shapes(): void
    {
        $this->assertSame(
            ['square', 'round', 'oval', 'rectangle', 'rounded-rectangle', 'jewelry-barbell', 'jewelry-rounded-barbell-dogbone', 'jewelry-butterfly', 'jewelry-rat-tail-horizontal', 'jewelry-rat-tail-vertical', 'jewelry-hang-tag-with-hole'],
            LabelShape::orderBy('sort')->pluck('slug')->all(),
        );
        $this->assertSame('Ювелирная: бабочка', LabelShape::where('slug', 'jewelry-butterfly')->first()->t('name', 'ru'));
    }

    public function test_square_has_one_size(): void
    {
        $page = Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels]);
        foreach ($this->labelValues() as $id => $v) {
            $page->set("values.{$id}", $v);
        }
        $page->set("values.{$this->attr('shape')}", LabelShape::where('slug', 'square')->value('id'))
            ->set("values.{$this->attr('size')}", ['w' => 30, 'h' => ''])
            ->set('quantity', 10)->set('price', 1000)
            ->call('save')->assertHasNoErrors();

        $this->assertStringStartsWith('Etiketka 30×30 mm', Listing::sole()->name);
    }
}
