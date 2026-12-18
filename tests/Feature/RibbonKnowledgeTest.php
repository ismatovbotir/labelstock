<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\Category;
use App\Support\RibbonKnowledge;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RibbonKnowledgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_ribbon_type_tells_what_it_prints_on_and_the_form_does_not_ask(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ribbons = Category::where('slug', 'ribbons')->firstOrFail();
        $this->assertFalse($ribbons->attributes()->where('code', 'ribbon_media')->exists());

        $type = $ribbons->attributes()->where('code', 'ribbon_type')->firstOrFail();
        $resin = $type->options->first(fn ($o) => $o->t('value', 'en') === 'Resin');
        $wax = $type->options->first(fn ($o) => $o->t('value', 'en') === 'Wax');
        app()->setLocale('en');

        $this->assertContains('PET (polyester) film', RibbonKnowledge::forOption($resin)['media']);
        $this->assertContains('Uncoated paper', RibbonKnowledge::forOption($wax)['media']);
        $this->assertSame(['ribbon_media', 'ribbon_use', 'ribbon_durability'], array_column(RibbonKnowledge::specRows($wax), 'code'));
        $this->assertSame([], RibbonKnowledge::specRows(null));

        app()->setLocale('ru');
        $this->assertContains('Плёнка PET (полиэстер)', RibbonKnowledge::forOption($resin)['media']);
    }

    public function test_wash_care_is_a_ribbon_type_for_textile_labels(): void
    {
        $this->seed(DatabaseSeeder::class);
        $type = Category::where('slug', 'ribbons')->firstOrFail()->attributes()->where('code', 'ribbon_type')->firstOrFail();
        $wash = $type->options->first(fn ($o) => $o->t('value', 'en') === 'Wash care');
        $this->assertNotNull($wash);
        $this->assertSame(1, $type->options->filter(fn ($o) => $o->t('value', 'en') === 'Wash care')->count()); // not twice
        app()->setLocale('en');
        $this->assertContains('Nylon taffeta', RibbonKnowledge::forOption($wash)['media']);
    }

    public function test_an_empty_core_width_is_the_ribbon_width(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ribbons = Category::where('slug', 'ribbons')->firstOrFail();
        $a = fn (string $code) => $ribbons->attributes()->where('code', $code)->with('options')->firstOrFail();
        $seller = \App\Models\User::where('role', 'seller')->firstOrFail()->seller;
        $values = [$a('ribbon_type')->id => $a('ribbon_type')->options->first()->id, $a('width')->id => 110, $a('length')->id => 300];
        $service = app(\App\Services\ListingService::class);
        $data = ['category_id' => $ribbons->id, 'quantity' => 5, 'unit' => 'rolls', 'price' => 1000, 'price_on_request' => false];

        $listing = $service->save($seller, $data, $values);
        $this->assertEquals(110, $listing->values()->where('attribute_id', $a('core_width')->id)->value('value_number'));

        // A typed core width is kept.
        $listing = $service->save($seller, $data, $values + [$a('core_width')->id => 112]);
        $this->assertEquals(112, $listing->values()->where('attribute_id', $a('core_width')->id)->value('value_number'));
    }

    public function test_older_databases_lose_the_question(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ribbons = Category::where('slug', 'ribbons')->firstOrFail();
        Attribute::create(['category_id' => $ribbons->id, 'code' => 'ribbon_media', 'type' => 'multiselect', 'name' => 'Qaysi material uchun', 'sort' => 99]);

        $this->seed(\Database\Seeders\CategorySpecsSeeder::class);
        $this->assertFalse($ribbons->attributes()->where('code', 'ribbon_media')->exists());
    }

    public function test_ribbon_form_drops_speed_and_starts_at_flat_head(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ribbons = Category::where('slug', 'ribbons')->firstOrFail();
        $this->assertFalse($ribbons->attributes()->where('code', 'ribbon_speed')->exists());
        $head = $ribbons->attributes()->where('code', 'printhead_type')->with('options')->firstOrFail();
        $this->assertSame(['Flat head', 'Near edge'], $head->options->map(fn ($o) => $o->t('value', 'en'))->all());

        $seller = \App\Models\User::where('role', 'seller')->firstOrFail();
        $flat = $head->options->first()->id;
        $opt = fn (string $code, string $en) => $ribbons->attributes()->where('code', $code)->firstOrFail()->options->first(fn ($o) => $o->t('value', 'en') === $en)->id;
        $id = fn (string $code) => $ribbons->attributes()->where('code', $code)->value('id');
        $page = \Livewire\Livewire::actingAs($seller)->test(\App\Livewire\Admin\CategoryItems::class, ['category' => $ribbons])
            ->assertSet("values.{$head->id}", $flat)
            ->assertSet('values.'.$id('ink_side'), $opt('ink_side', 'OUT'))
            ->assertSet('values.'.$id('core'), $opt('core', '1″ (25.4 mm)'))
            ->assertSet('values.'.$id('core_material'), $opt('core_material', 'Paper (cardboard)'))
            ->assertSet('values.'.$id('ribbon_color'), $opt('ribbon_color', 'Black'));
        // Ribbon colour and core material always have a value: required, with a default, no empty "—" choice.
        $this->assertTrue((bool) $ribbons->attributes()->where('code', 'ribbon_color')->value('is_required'));
        $this->assertTrue((bool) $ribbons->attributes()->where('code', 'core_material')->value('is_required'));
        $this->assertTrue((bool) $ribbons->attributes()->where('code', 'core_notch')->value('is_required'));
        $this->assertTrue((bool) $ribbons->attributes()->where('code', 'printhead_type')->value('is_required'));
        $page->assertSet('values.'.$id('core_notch'), $opt('core_notch', 'No notch'));

        // Equipment condition: required, New by default (no empty choice).
        foreach (['printers', 'pdas', 'scanners', 'accessories'] as $slug) {
            $condition = \App\Models\Category::where('slug', $slug)->firstOrFail()->attributes()->where('code', 'condition')->with('options')->firstOrFail();
            $this->assertTrue((bool) $condition->is_required, $slug);
            $this->assertSame('New', $condition->options->firstWhere('id', $condition->default_value)?->t('value', 'en'), $slug);
        }
        // Printer print method: Thermal transfer by default, required, with Other (the seller types it).
        $method = \App\Models\Category::where('slug', 'printers')->firstOrFail()->attributes()->where('code', 'print_method')->with('options')->firstOrFail();
        $this->assertTrue((bool) $method->is_required);
        $this->assertSame('Thermal transfer', $method->options->firstWhere('id', $method->default_value)?->t('value', 'en'));
        $this->assertSame(['Direct thermal', 'Thermal transfer', 'Other'], $method->options->map(fn ($o) => $o->t('value', 'en'))->values()->all());

        $class = \App\Models\Category::where('slug', 'printers')->firstOrFail()->attributes()->where('code', 'printer_class')->with('options')->firstOrFail();
        $this->assertTrue((bool) $class->is_required);
        $this->assertSame('Desktop label', $class->options->firstWhere('id', $class->default_value)?->t('value', 'en'));
        $this->assertSame('Other', $class->options->sortBy('sort')->last()->t('value', 'en'));
        $dpi = \App\Models\Category::where('slug', 'printers')->firstOrFail()->attributes()->where('code', 'dpi')->with('options')->firstOrFail();
        $this->assertTrue((bool) $dpi->is_required);
        $this->assertSame('203 dpi', $dpi->options->firstWhere('id', $dpi->default_value)?->t('value', 'en'));
        $this->assertSame(['180 dpi', '203 dpi', '300 dpi', '400 dpi', '600 dpi', '1200 dpi', 'Other'], $dpi->options->sortBy('sort')->map(fn ($o) => $o->t('value', 'en'))->values()->all());

        $ribbonCore = \App\Models\Category::where('slug', 'printers')->firstOrFail()->attributes()->where('code', 'printer_ribbon_core')->with('options')->firstOrFail();
        $this->assertFalse((bool) $ribbonCore->is_required);                       // optional
        $this->assertNull($ribbonCore->default_value);
        $this->assertSame(['0.5″ (12.7 mm)', '1″ (25.4 mm)'], $ribbonCore->options->map(fn ($o) => $o->t('value', 'en'))->values()->all());

        $dim = \App\Models\Category::where('slug', 'pdas')->firstOrFail()->attributes()->where('code', 'dimensioning')->with('options')->firstOrFail();
        $this->assertTrue((bool) $dim->is_required);
        $this->assertSame('No', $dim->options->firstWhere('id', $dim->default_value)?->t('value', 'en'));

        // Scanner type (Handheld) and stand included (No): required, no empty choice.
        $scanners = \App\Models\Category::where('slug', 'scanners')->firstOrFail();
        foreach (['scanner_type' => 'Handheld', 'stand_included' => 'No'] as $code => $default) {
            $field = $scanners->attributes()->where('code', $code)->with('options')->firstOrFail();
            $this->assertTrue((bool) $field->is_required, $code);
            $this->assertSame($default, $field->options->firstWhere('id', $field->default_value)?->t('value', 'en'), $code);
        }
        // Scan engine: 2D (default) or 2D AI, no 1D, no empty choice.
        foreach (['pdas', 'scanners'] as $slug) {
            $engine = \App\Models\Category::where('slug', $slug)->firstOrFail()->attributes()->where('code', 'scan_engine')->with('options')->firstOrFail();
            $this->assertSame(['2D', '2D AI'], $engine->options->map(fn ($o) => $o->t('value', 'en'))->values()->all(), $slug);
            $this->assertTrue((bool) $engine->is_required, $slug);
            $this->assertSame('2D', $engine->options->firstWhere('id', $engine->default_value)?->t('value', 'en'), $slug);
            $rfid = \App\Models\Category::where('slug', $slug)->firstOrFail()->attributes()->where('code', 'rfid_reader')->with('options')->firstOrFail();
            $this->assertSame(['No', 'UHF (860–960 MHz)', 'HF (13.56 MHz)'], $rfid->options->map(fn ($o) => $o->t('value', 'en'))->values()->all(), $slug);
            $this->assertTrue((bool) $rfid->is_required, $slug);
            $this->assertSame('No', $rfid->options->firstWhere('id', $rfid->default_value)?->t('value', 'en'), $slug);
        }
        // No default for what identifies the batch.
        $this->assertArrayNotHasKey($id('ribbon_type'), $page->get('values'));
        $this->assertArrayNotHasKey($id('width'), $page->get('values'));

        // The core width placeholder follows the ribbon width.
        $coreWidth = $ribbons->attributes()->where('code', 'core_width')->firstOrFail();
        $page->set('values.'.$id('width'), 110);
        $this->assertSame('110', $page->instance()->numberPlaceholder($coreWidth));
        $page->set('values.'.$id('width'), '');
        $this->assertNull($page->instance()->numberPlaceholder($coreWidth));
    }

    public function test_super_admin_sets_and_clears_a_default(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ribbons = Category::where('slug', 'ribbons')->firstOrFail();
        $admin = \App\Models\User::where('role', 'super_admin')->firstOrFail();
        $color = $ribbons->attributes()->where('code', 'ribbon_color')->with('options')->firstOrFail();
        $width = $ribbons->attributes()->where('code', 'width')->firstOrFail();
        $white = $color->options->first(fn ($o) => $o->t('value', 'en') === 'White');

        // Seeded default shows in the editor as the option's text; change it to White.
        $editor = \Livewire\Livewire::actingAs($admin)->test(\App\Livewire\Admin\Super\CategoryAttributes::class, ['category' => $ribbons]);
        $editor->call('edit', $color->id)->assertSet('defaultValue', 'Qora')
            ->set('defaultValue', $white->getRawOriginal('value'))->call('save')->assertHasNoErrors();
        $this->assertSame($white->id, $color->fresh()->default_value);

        // A number default; a bad one is refused.
        \Livewire\Livewire::actingAs($admin)->test(\App\Livewire\Admin\Super\CategoryAttributes::class, ['category' => $ribbons])
            ->call('edit', $width->id)->set('defaultValue', 'abc')->call('save')->assertHasErrors('defaultValue')
            ->set('defaultValue', '110')->call('save')->assertHasNoErrors();
        $this->assertEquals(110, $width->fresh()->default_value);

        $seller = \App\Models\User::where('role', 'seller')->firstOrFail();
        \Livewire\Livewire::actingAs($seller)->test(\App\Livewire\Admin\CategoryItems::class, ['category' => $ribbons])
            ->assertSet("values.{$color->id}", $white->id)->assertSet("values.{$width->id}", 110);

        // Cleared: no default any more.
        \Livewire\Livewire::actingAs($admin)->test(\App\Livewire\Admin\Super\CategoryAttributes::class, ['category' => $ribbons])
            ->call('edit', $color->id)->set('defaultValue', '')->call('save')->assertHasNoErrors();
        $this->assertNull($color->fresh()->default_value);
    }

    public function test_ribbon_drawing_shows_colour_widths_and_core_notch(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ribbons = Category::where('slug', 'ribbons')->firstOrFail();
        $fields = $ribbons->fieldAttributes();
        $id = fn (string $code) => $fields->firstWhere('code', $code)->id;
        $opt = fn (string $code, string $en) => $fields->firstWhere('code', $code)->options->first(fn ($o) => $o->t('value', 'en') === $en)->id;

        $this->assertNull(\App\Support\RibbonDrawing::build($fields, []));               // no width yet
        $this->assertNull(\App\Support\RibbonDrawing::build(Category::where('slug', 'thermal-paper')->firstOrFail()->fieldAttributes(), []));

        $d = \App\Support\RibbonDrawing::build($fields, [
            $id('width') => 110, $id('length') => 300, $id('core_width') => 114,
            $id('ribbon_color') => $opt('ribbon_color', 'Red'), $id('core_notch') => $opt('core_notch', 'Both sides'),
            $id('core') => $opt('core', '1″ (25.4 mm)'), $id('core_material') => $opt('core_material', 'Plastic'),
        ]);
        $this->assertSame([110.0, 114.0, 'both', '#c62828'], [$d['width'], $d['coreWidth'], $d['notch'], $d['fill']]);
        $this->assertTrue($d['plastic']);
        $this->assertEqualsWithDelta(69, $d['outer'], 3);                          // 300 m on a 1″ core

        $svg = \Illuminate\Support\Facades\Blade::render('<x-admin.ribbon-roll :ribbon="$r" />', ['r' => $d]);
        $this->assertSame(4, substr_count($svg, 'class="gap-cut"'));                // both core ends + the diametric slot in the end view (2 cuts)
        $this->assertStringContainsString('notch-axis', $svg);

        // The 3D roll (the main picture): the ribbon colour and the slot cut into the core end(s).
        $three = \Illuminate\Support\Facades\Blade::render('<x-admin.ribbon-3d :ribbon="$r" />', ['r' => $d]);
        $this->assertStringContainsString('ribbon-3d', $three);
        $this->assertStringContainsString('fill="#c62828"', $three);
        $this->assertSame(2, substr_count($three, 'class="gap-cut bite"'));          // slot at 3 o'clock on the near end + the far end's bite
        $this->assertStringContainsString('notch-in', $three);                         // 9 o'clock: the core's inside shows through

        // A core narrower than the ribbon is refused in the form and never drawn narrower.
        $this->assertSame(110.0, \App\Support\RibbonDrawing::build($fields, [$id('width') => 110, $id('core_width') => 55])['coreWidth']);
        $seller = \App\Models\User::where('role', 'seller')->firstOrFail();
        \Livewire\Livewire::actingAs($seller)->test(\App\Livewire\Admin\CategoryItems::class, ['category' => $ribbons])
            ->set('values.'.$id('width'), 110)->set('values.'.$id('core_width'), 55)->call('save')
            ->assertHasErrors('values.'.$id('core_width'))
            ->set('values.'.$id('core_width'), 112)->call('save')->assertHasNoErrors('values.'.$id('core_width'));
        $this->assertStringContainsString('fill="#c62828"', $svg);
        $this->assertMatchesRegularExpression('/class="dim key"[^>]*>110 mm</', $svg);
        $this->assertStringContainsString('114 mm', $svg);

        // No core width given: the core is as wide as the ribbon; no notch: nothing cut.
        $plain = \App\Support\RibbonDrawing::build($fields, [$id('width') => 40, $id('core_notch') => $opt('core_notch', 'No notch')]);
        $this->assertSame(40.0, $plain['coreWidth']);
        $this->assertNull($plain['notch']);
        $this->assertStringNotContainsString('gap-cut', \Illuminate\Support\Facades\Blade::render('<x-admin.ribbon-roll :ribbon="$r" />', ['r' => $plain]));
        // A ribbon batch without gallery photos shows the drawing on its page.
        $seller = \App\Models\User::where('role', 'seller')->firstOrFail()->seller;
        $seller->forceFill(['paid_until' => now()->addMonth()])->save();
        $service = app(\App\Services\ListingService::class);
        $listing = $service->save($seller, ['category_id' => $ribbons->id, 'quantity' => 5, 'unit' => 'rolls', 'price' => 1000, 'price_on_request' => false],
            [$id('ribbon_type') => $opt('ribbon_type', 'Wax'), $id('width') => 110, $id('length') => 300]);
        $service->approve($listing);
        $this->get(route('listings.show', $listing->fresh()->slug))->assertOk()->assertSeeInOrder(['ribbon-3d', 'ribbon-roll'], false);
    }

    public function test_the_add_listing_page_draws_thermal_paper_and_ribbons(): void
    {
        $this->seed(DatabaseSeeder::class);
        $seller = \App\Models\User::where('role', 'seller')->firstOrFail();
        foreach (['thermal-paper' => ['paper_width', 'paper-roll'], 'ribbons' => ['width', 'ribbon-3d']] as $slug => [$code, $class]) {
            $category = \App\Models\Category::where('slug', $slug)->firstOrFail();
            $field = $category->fieldAttributes()->firstWhere('code', $code);
            \Livewire\Livewire::actingAs($seller)->test(\App\Livewire\Admin\Seller\ListingForm::class)
                ->set('category_id', $category->id)
                ->assertSee(__('Enter the width to see the roll.'))
                ->set('values.'.$field->id, 80)
                ->assertSeeHtml($class);
        }
    }
}
