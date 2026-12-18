<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\LabelShape;
use App\Models\Seller;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AdminTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $super;

    protected User $seller;

    protected Category $labels;

    protected function setUp(): void
    {
        parent::setUp();
        config(['labelstock.demo_role_switcher' => false]);
        $this->seed(CatalogSeeder::class);

        $this->super = User::factory()->superAdmin()->create();
        $this->seller = User::factory()->forSeller(Seller::factory()->create())->create();
        $this->labels = Category::where('slug', 'labels')->with('attributes.options')->firstOrFail();
    }

    /** Valid attribute values for a Labels listing. */
    protected function labelValues(): array
    {
        $a = fn (string $code) => $this->labels->attributes->firstWhere('code', $code);

        return [
            $a('size')->id => ['w' => 58, 'h' => 40],
            $a('shape')->id => LabelShape::where('slug', 'rectangle')->value('id'),
            $a('material')->id => $a('material')->options[0]->id,
            $a('core')->id => $a('core')->options[2]->id,
            $a('label_color')->id => $a('label_color')->options->first(fn ($o) => $o->t('value', 'en') === 'White')->id,
            $a('adhesive')->id => $a('adhesive')->options->first(fn ($o) => $o->t('value', 'en') === 'Permanent')->id,
            $a('liner')->id => $a('liner')->options->first(fn ($o) => $o->t('value', 'en') === 'Glassine')->id,
            $a('winding')->id => $a('winding')->options->first(fn ($o) => str_starts_with($o->t('value', 'en'), 'Outside'))->id,
        ];
    }
}
