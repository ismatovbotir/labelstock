<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Super\Categories;
use App\Livewire\Admin\Super\CategoryAttributes;
use App\Livewire\Admin\Super\LabelShapes;
use App\Models\Category;
use App\Models\LabelShape;
use Livewire\Livewire;

class CatalogManagementTest extends AdminTestCase
{
    public function test_new_category_becomes_a_sidebar_item(): void
    {
        Livewire::actingAs($this->super)->test(Categories::class)
            ->set('names.uz', 'Termo rulonlar')
            ->set('names.ru', 'Терморулоны')
            ->assertSet('slug', 'termo-rulonlar')
            ->call('save')->assertHasNoErrors();

        $category = Category::where('slug', 'termo-rulonlar')->firstOrFail();
        $this->assertSame('Терморулоны', $category->t('name', 'ru'));
        $this->assertSame('Termo rulonlar', $category->t('name', 'zh')); // falls back to uz
        $this->actingAs($this->super)->get('/admin')->assertSee(route('admin.categories.show', 'termo-rulonlar'));
    }

    public function test_attribute_added_to_name_goes_last_and_can_be_reordered(): void
    {
        $component = Livewire::actingAs($this->super)->test(CategoryAttributes::class, ['category' => $this->labels])
            ->set('names.uz', 'Rang')->set('type', 'select')->set('in_name', true)
            ->set('optionRows', [
                ['id' => null, 'uz' => 'Oq', 'en' => 'White', 'ru' => 'Белый', 'zh' => '白色'],
                ['id' => null, 'uz' => 'Sariq', 'en' => '', 'ru' => '', 'zh' => ''],
            ])
            ->call('save')->assertHasNoErrors();

        $color = $this->labels->attributes()->where('code', 'rang')->firstOrFail();
        $this->assertSame(4, $color->name_order);
        $this->assertSame(['Oq', 'Sariq'], $color->options->pluck('value')->all());
        $this->assertSame('Белый', $color->options[0]->t('value', 'ru'));

        Livewire::actingAs($this->super)->test(CategoryAttributes::class, ['category' => $this->labels])
            ->call('moveInName', $color->id, -1);

        $this->assertSame(
            ['size', 'material', 'rang', 'core'],
            $this->labels->nameAttributes()->pluck('code')->all(),
        );
    }

    public function test_shape_library_rejects_markup_in_custom_path(): void
    {
        Livewire::actingAs($this->super)->test(LabelShapes::class)
            ->set('names.uz', 'Yulduz')->set('type', 'custom')->set('path_width', 50)->set('path_height', 30)
            ->set('svg_path', 'M0 0 L10 10"/><script>alert(1)</script>')
            ->call('save')->assertHasErrors(['svg_path' => 'regex']);
    }

    public function test_shape_is_a_form_without_size_with_names_in_every_language(): void
    {
        Livewire::actingAs($this->super)->test(LabelShapes::class)
            ->set('type', 'rounded')->set('corner_radius_mm', 3)
            ->call('save')->assertHasErrors('names.uz')
            ->set('names.uz', 'Yumaloq burchakli (R3)')->set('names.ru', 'Скруглённые углы (R3)')
            ->call('save')->assertHasNoErrors();

        $shape = LabelShape::where('slug', 'yumaloq-burchakli-r3')->firstOrFail();
        $this->assertNull($shape->width_mm);
        $this->assertNull($shape->height_mm);
        $this->assertEquals(3, $shape->corner_radius_mm);
        app()->setLocale('ru');
        $this->assertSame('Скруглённые углы (R3)', $shape->label());
        app()->setLocale('zh');
        $this->assertSame('Yumaloq burchakli (R3)', $shape->label()); // falls back to uz
    }

    public function test_seller_cannot_use_catalog_components(): void
    {
        Livewire::actingAs($this->seller)->test(LabelShapes::class)->assertForbidden();
        Livewire::actingAs($this->seller)->test(Categories::class)->assertForbidden();
        $this->assertSame(9, Category::count());
    }
}
