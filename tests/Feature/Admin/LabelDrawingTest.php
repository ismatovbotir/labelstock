<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\CategoryItems;
use App\Models\Listing;
use App\Services\ListingService;
use App\Support\LabelDrawing;
use Livewire\Livewire;

/** The two label drawings: labels on the liner (with liner colour) and the roll from the side. */
class LabelDrawingTest extends AdminTestCase
{
    public function test_core_diameter_is_read_from_the_option(): void
    {
        $this->assertSame(76.0, LabelDrawing::coreMm('3″ (76 mm)'));
        $this->assertSame(40.0, LabelDrawing::coreMm('1.5″ (40 mm)'));
        $this->assertSame(25.4, LabelDrawing::coreMm('1"'));
        $this->assertNull(LabelDrawing::coreMm('unknown'));
    }

    public function test_roll_diameter_is_estimated_from_labels_per_roll(): void
    {
        // 1000 labels × (40 + 3 mm) of 0.15 mm stock on a 76 mm core (4 mm wall) ≈ Ø124 mm.
        $roll = LabelDrawing::roll(76, 1000, 40, 1, 62, 'out');
        $this->assertTrue($roll['known']);
        $this->assertEqualsWithDelta(123.6, $roll['outer'], 0.5);
        $this->assertStringContainsString('Ø ≈ 124 mm', $roll['caption']);

        // Two across: half as many rows, smaller roll.
        $this->assertLessThan($roll['outer'], LabelDrawing::roll(76, 1000, 40, 2, 120, 'out')['outer']);
        $this->assertFalse(LabelDrawing::roll(76, null, 40, 1, 62, null)['known']);
        $this->assertNull(LabelDrawing::roll(null, null, 40, 1, 62, null));
    }

    public function test_form_shows_both_drawings_in_the_liner_colour(): void
    {
        $f = fn (string $code) => $this->labels->fieldAttributes()->firstWhere('code', $code);
        $page = Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels]);
        foreach ($this->labelValues() as $id => $v) {
            $page->set("values.{$id}", $v);
        }
        $page->set("values.{$f('labels_per_roll')->id}", 1000)
            ->set("values.{$f('liner_color')->id}", $f('liner_color')->options->firstWhere('value', 'Sariq')->id)
            ->set("values.{$f('winding')->id}", $f('winding')->options->firstWhere('value', 'Ichkariga')->id);

        $p = $page->instance()->layoutPreview;
        $this->assertSame('#f4dc6a', $p['liner']['fill']);
        $this->assertSame('in', $p['roll']['winding']);
        $page->assertSeeHtml('class="label-roll"')->assertSeeHtml('fill:#f4dc6a');
    }

    public function test_a_plastic_core_is_drawn_black(): void
    {
        $f = fn (string $code) => $this->labels->fieldAttributes()->firstWhere('code', $code);
        $page = Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels]);
        foreach ($this->labelValues() as $id => $v) {
            $page->set("values.{$id}", $v);
        }
        $this->assertFalse($page->instance()->layoutPreview['roll']['plastic']); // the default: cardboard
        $plastic = $f('core_material')->options->first(fn ($o) => str_contains($o->t('value', 'en'), 'Plastic'));
        $page->set("values.{$f('core_material')->id}", $plastic->id);
        $this->assertTrue($page->instance()->layoutPreview['roll']['plastic']);
        $page->assertSeeHtml('class="core plastic"');
    }

    public function test_transparent_liner_is_drawn_see_through(): void
    {
        $option = $this->labels->fieldAttributes()->firstWhere('code', 'liner_color')->options->firstWhere('value', 'Shaffof');
        $this->assertTrue(LabelDrawing::linerColor($option)['clear']);
    }

    public function test_storefront_page_shows_the_roll(): void
    {
        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => 'Roll', 'quantity' => 5,
            'unit' => 'rolls', 'price_on_request' => true,
        ], $this->labelValues() + [$this->labels->fieldAttributes()->firstWhere('code', 'labels_per_roll')->id => 1000]);
        $service->approve($listing);

        $this->get('/listings/'.Listing::find($listing->id)->slug)->assertOk()
            ->assertSee('class="label-roll"', false)->assertSee('Ø≈', false);
    }
}
