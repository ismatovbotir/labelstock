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
        // No default for what identifies the batch.
        $this->assertArrayNotHasKey($id('ribbon_type'), $page->get('values'));
        $this->assertArrayNotHasKey($id('width'), $page->get('values'));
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
}
