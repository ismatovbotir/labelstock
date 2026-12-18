<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Services\ListingNameBuilder;
use Database\Seeders\ThermalPaperSeeder;

class ThermalPaperTest extends AdminTestCase
{
    public function test_thermal_paper_is_free_surplus_stock_with_its_own_fields(): void
    {
        $paper = Category::where('slug', 'thermal-paper')->firstOrFail();
        $this->assertTrue($paper->isStock());
        $this->assertFalse((bool) $paper->requires_subscription);
        $this->assertNull($paper->parent_id);
        $this->assertSame(
            ['paper_purpose', 'paper_width', 'paper_length', 'paper_density', 'paper_color', 'paper_coating', 'paper_diameter', 'paper_core', 'core_material', 'paper_producer', 'paper_origin', 'black_mark', 'mark_pitch', 'mark_height', 'notch', 'notch_pitch', 'notch_height', 'notch_width', 'hole', 'hole_diameter', 'perforation'],
            $paper->fieldAttributes()->pluck('code')->all(),
        );

        $a = $paper->fieldAttributes()->keyBy('code');
        $names = app(ListingNameBuilder::class)->names($paper, [
            $a['paper_purpose']->id => $a['paper_purpose']->options[1]->id, // price tag
            $a['paper_width']->id => 58, $a['paper_density']->id => 120,
            $a['paper_color']->id => $a['paper_color']->options[2]->id, // pink
        ], null);
        $this->assertSame('Термобумага Ценник · 58 mm · 120 g/m² · Розовый', $names['ru']);
    }

    public function test_seeder_for_existing_catalogs_runs_once(): void
    {
        Category::where('slug', 'thermal-paper')->first()->delete();
        $this->seed(ThermalPaperSeeder::class);
        $this->seed(ThermalPaperSeeder::class);
        $this->assertSame(1, Category::where('slug', 'thermal-paper')->count());
        $sort = fn (string $slug) => Category::where('slug', $slug)->value('sort');
        $this->assertGreaterThan($sort('security-seal-labels-void'), $sort('thermal-paper'));
        $this->assertLessThan($sort('ribbons'), $sort('thermal-paper'));
    }

    public function test_finishing_seeder_adds_black_mark_and_perforation_once(): void
    {
        \App\Models\Attribute::whereIn('code', ['black_mark', 'perforation', 'mark_pitch', 'notch'])->delete();
        $this->seed(\Database\Seeders\RollFinishingSeeder::class);
        $this->seed(\Database\Seeders\RollFinishingSeeder::class);
        $this->assertSame(2, $this->labels->attributes()->whereIn('code', ['black_mark', 'perforation'])->count());
        $this->assertSame(3, Category::where('slug', 'thermal-paper')->first()->attributes()->whereIn('code', ['black_mark', 'perforation', 'mark_pitch'])->count());
    }

    public function test_black_mark_needs_its_step_and_height(): void
    {
        $paper = Category::where('slug', 'thermal-paper')->first();
        $a = $paper->fieldAttributes()->keyBy('code');
        $base = [
            $a['paper_purpose']->id => $a['paper_purpose']->options[0]->id, $a['paper_width']->id => 80,
            $a['paper_density']->id => 55, $a['paper_color']->id => $a['paper_color']->options[0]->id,
        ];
        $form = \Livewire\Livewire::actingAs($this->seller)->test(\App\Livewire\Admin\Seller\ListingForm::class)
            ->set('category_id', $paper->id)->set('quantity', 10)->set('unit', 'rolls')->set('price', 1000)
            ->set('values', $base + [$a['black_mark']->id => $a['black_mark']->options[0]->id])
            ->call('save')
            ->assertHasErrors(['values.'.$a['mark_pitch']->id, 'values.'.$a['mark_height']->id])
            ->assertHasNoErrors(['values.'.$a['notch_pitch']->id]);

        // Without a black mark, its step is neither shown nor required.
        $form->set('values', $base + [$a['mark_pitch']->id => 100])->call('save')->assertHasNoErrors();
        $listing = $this->seller->seller->listings()->latest('id')->first();
        $this->assertNull($listing->values()->where('attribute_id', $a['mark_pitch']->id)->first());
    }

    public function test_label_black_mark_step_is_the_label_height(): void
    {
        $labels = Category::where('slug', 'labels')->first();
        $a = $labels->fieldAttributes()->keyBy('code');
        $this->assertTrue(\App\Support\DependentFields::derived($labels->fieldAttributes(), 'mark_pitch'));
        $this->assertFalse(\App\Support\DependentFields::derived(Category::where('slug', 'thermal-paper')->first()->fieldAttributes(), 'mark_pitch'));

        $values = $this->labelValues() + [$a['black_mark']->id => $a['black_mark']->options[0]->id, $a['mark_height']->id => 4];
        $form = \Livewire\Livewire::actingAs($this->seller)->test(\App\Livewire\Admin\Seller\ListingForm::class)
            ->set('category_id', $labels->id)->set('quantity', 10)->set('unit', 'rolls')->set('price', 1000)
            ->set('values', $values)->call('save')->assertHasNoErrors(); // the step isn't asked

        $listing = $this->seller->seller->listings()->latest('id')->first();
        $size = $listing->values()->where('attribute_id', $a['size']->id)->first();
        $this->assertEquals($size->value_number_2, $listing->values()->where('attribute_id', $a['mark_pitch']->id)->value('value_number'));
    }

    public function test_paper_drawing_follows_the_entered_values(): void
    {
        $paper = Category::where('slug', 'thermal-paper')->firstOrFail();
        $fields = $paper->fieldAttributes();
        $f = fn (string $code) => $fields->firstWhere('code', $code);
        $o = fn (string $code, string $en) => $f($code)->options->first(fn ($x) => $x->t('value', 'en') === $en)->id;

        $this->assertNull(\App\Support\PaperDrawing::build($fields, [])); // no width yet

        $d = \App\Support\PaperDrawing::build($fields, [
            $f('paper_width')->id => 80, $f('paper_length')->id => 50, $f('paper_density')->id => 80,
            $f('paper_core')->id => $o('paper_core', '1″ (25 mm)'), $f('paper_color')->id => $o('paper_color', 'Yellow'),
            $f('black_mark')->id => $o('black_mark', 'On the back'), $f('mark_pitch')->id => 120,
            $f('perforation')->id => $o('perforation', 'Yes'),
        ]);
        $this->assertSame(80.0, $d['width']);
        $this->assertSame(25.0, $d['core']);
        $this->assertTrue($d['estimated']);                         // Ø worked out from 50 m of 80 g/m²
        $this->assertEqualsWithDelta(80, $d['outer'], 6);
        $this->assertTrue($d['mark']['back']);
        $this->assertSame(120.0, $d['step']);
        $this->assertTrue($d['perforation']);
        $this->assertSame('#fbe99a', $d['color']);

        $svg = \Illuminate\Support\Facades\Blade::render('<x-admin.paper-roll :paper="$p" />', ['p' => $d]);
        $this->assertStringContainsString('class="mark back"', $svg);
        $this->assertStringContainsString('cut perf', $svg);

        // Tickets and tags: the piece size and, under it, the roll length on the strip.
        $tag = \App\Support\PaperDrawing::build($fields, [
            $f('paper_purpose')->id => $o('paper_purpose', 'Hang tag'), $f('paper_width')->id => 35, $f('paper_length')->id => 300,
            $f('black_mark')->id => $o('black_mark', 'On the back'), $f('mark_pitch')->id => 50,
        ]);
        $svg = \Illuminate\Support\Facades\Blade::render('<x-admin.paper-roll :paper="$p" />', ['p' => $tag]);
        $this->assertMatchesRegularExpression('/class="piece"[^>]*>35×50</', $svg);
        $this->assertMatchesRegularExpression('/class="piece piece-len"[^>]*>300 m</', $svg);
    }

    public function test_notch_can_be_on_one_side_both_sides_or_the_center_with_its_width(): void
    {
        $paper = Category::where('slug', 'thermal-paper')->firstOrFail();
        $fields = $paper->fieldAttributes();
        $f = fn (string $code) => $fields->firstWhere('code', $code);
        $o = fn (string $code, string $en) => $f($code)->options->first(fn ($x) => $x->t('value', 'en') === $en)?->id;
        $this->assertNotNull($o('notch', 'Center'));
        $this->assertNotNull($f('notch_width'));
        $this->assertSame('notch', \App\Support\DependentFields::parentCode('notch_width')); // asked once a notch is chosen

        $center = \App\Support\PaperDrawing::build($fields, [
            $f('paper_purpose')->id => $o('paper_purpose', 'Hang tag'), $f('paper_width')->id => 40,
            $f('notch')->id => $o('notch', 'Center'), $f('notch_pitch')->id => 50, $f('notch_height')->id => 4, $f('notch_width')->id => 10,
        ]);
        $this->assertTrue($center['notch']['center']);
        $this->assertSame(10.0, $center['notch']['width']);
        $svg = \Illuminate\Support\Facades\Blade::render('<x-admin.paper-roll :paper="$p" />', ['p' => $center]);
        $this->assertMatchesRegularExpression('/class="gap-cut"[^>]*width="4" height="10"/', $svg); // 4 mm along, 10 mm across, in the middle

        // Older seeded catalogs get the center option and the width field once.
        (new \Database\Seeders\RollFinishingSeeder)->run();
        (new \Database\Seeders\RollFinishingSeeder)->run();
        $notch = $paper->attributes()->where('code', 'notch')->firstOrFail();
        $this->assertSame(1, $notch->options->filter(fn ($x) => $x->t('value', 'en') === 'Center')->count());
        $this->assertSame(1, $paper->attributes()->where('code', 'notch_width')->count());
    }

    public function test_density_is_picked_from_standard_values_for_the_purpose_or_typed(): void
    {
        $paper = Category::where('slug', 'thermal-paper')->firstOrFail();
        $fields = $paper->fieldAttributes();
        $f = fn (string $code) => $fields->firstWhere('code', $code);
        $o = fn (string $en) => $f('paper_purpose')->options->first(fn ($x) => $x->t('value', 'en') === $en)->id;
        $density = $f('paper_density');

        $this->assertSame([48, 52, 55, 58, 60, 65, 70], \App\Support\NumberChoices::for($fields, $density, [$f('paper_purpose')->id => $o('Receipt')]));
        $this->assertContains(250, \App\Support\NumberChoices::for($fields, $density, [$f('paper_purpose')->id => $o('Hang tag')]));
        $this->assertContains(48, \App\Support\NumberChoices::for($fields, $density, []));   // no purpose yet: every standard value
        $this->assertSame([], \App\Support\NumberChoices::for($fields, $f('paper_width'), [])); // other numbers are typed

        $page = \Livewire\Livewire::actingAs($this->seller)->test(\App\Livewire\Admin\CategoryItems::class, ['category' => $paper])
            ->set("values.{$f('paper_purpose')->id}", $o('Hang tag'))
            ->assertSeeHtml('class="number-choice"')->assertSeeHtml('<option value="220" >')->assertDontSeeHtml('<option value="55" >')
            ->set("values.{$density->id}", '220')->assertSeeHtml('<option value="220" selected>');
        // A number not on the list opens the number box; it is still stored as a number.
        $page->set("values.{$density->id}", '235')->assertSeeHtml("x-data=\"{ custom: true }\"");
        $this->assertSame('235', $page->get("values.{$density->id}"));
    }
}
