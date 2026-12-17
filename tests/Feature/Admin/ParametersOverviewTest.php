<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Super\CategoryAttributes;
use App\Livewire\Admin\Super\Parameters;
use Livewire\Livewire;

class ParametersOverviewTest extends AdminTestCase
{
    public function test_super_admin_sees_every_category_parameter_with_its_values(): void
    {
        $this->actingAs($this->super)->get(route('admin.parameters'))->assertOk()
            ->assertSee('core_notch')->assertSee('core_width')->assertSee('interfaces')->assertSee('Wi-Fi')
            ->assertSee('Vtulka kesigi')->assertSee('Termo (direct thermal)');
    }

    public function test_search_and_category_filter(): void
    {
        Livewire::actingAs($this->super)->test(Parameters::class)
            ->set('search', 'bluetooth')->assertSee('interfaces')->assertDontSee('core_notch')
            ->set('search', '')->set('categorySlug', 'ribbons')->assertSee('core_notch')->assertDontSee('max_print_width');
    }

    public function test_link_opens_the_parameter_editor_and_sellers_are_kept_out(): void
    {
        $notch = \App\Models\Attribute::where('code', 'core_notch')->first();
        $this->actingAs($this->super);
        Livewire::withQueryParams(['edit' => $notch->id])->test(CategoryAttributes::class, ['category' => $notch->category])
            ->assertSet('editingId', $notch->id);

        $this->actingAs($this->seller)->get(route('admin.parameters'))->assertForbidden();
    }
}
