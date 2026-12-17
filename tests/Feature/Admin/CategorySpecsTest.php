<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Seller\ListingForm;
use App\Livewire\Storefront\Catalog;
use App\Models\Category;
use App\Services\ListingService;
use Database\Seeders\CategorySpecsSeeder;
use Livewire\Livewire;

class CategorySpecsTest extends AdminTestCase
{
    public function test_every_category_gets_industry_spec_fields_once(): void
    {
        $this->seed(CategorySpecsSeeder::class); // again: nothing is duplicated
        $codes = fn (string $slug) => Category::where('slug', $slug)->first()->attributes()->pluck('code')->all();

        $this->assertContains('core_notch', $codes('ribbons'));
        $this->assertContains('core_width', $codes('ribbons'));
        $this->assertContains('interfaces', $codes('printers'));
        $this->assertContains('pda_connectivity', $codes('pdas'));
        $this->assertContains('scanner_type', $codes('scanners'));
        $this->assertContains('oem', $codes('accessories'));
        foreach (['ribbons', 'printers', 'pdas', 'scanners', 'accessories'] as $slug) {
            $this->assertSame(count($codes($slug)), count(array_unique($codes($slug))), $slug);
        }
        $brands = Category::where('slug', 'printers')->first()->attributes()->where('code', 'brand')->first()->options;
        $this->assertSame(1, $brands->filter(fn ($o) => $o->t('value', 'en') === 'Citizen')->count());
    }

    public function test_multiple_choice_is_saved_shown_and_filtered(): void
    {
        $printers = Category::where('slug', 'printers')->with('attributes.options')->first();
        $a = $printers->attributes->keyBy('code');
        $usb = $a['interfaces']->options->first(fn ($o) => $o->t('value', 'en') === 'USB');
        $wifi = $a['interfaces']->options->first(fn ($o) => $o->t('value', 'en') === 'Wi-Fi');

        Livewire::actingAs($this->seller)->test(ListingForm::class)
            ->set('category_id', $printers->id)
            ->set('values', [
                $a['brand']->id => $a['brand']->options[0]->id, $a['model']->id => 'ZD421',
                $a['condition']->id => $a['condition']->options[0]->id,
                $a['interfaces']->id => [$usb->id, $wifi->id],
            ])
            ->set('quantity', 3)->set('price', 5000000)
            ->call('save')->assertHasNoErrors();

        $listing = $this->seller->seller->listings()->latest('id')->first();
        $this->assertSame(2, $listing->values()->where('attribute_id', $a['interfaces']->id)->count());
        $this->assertEqualsCanonicalizing([$usb->id, $wifi->id], $listing->load('values.attribute')->formValues()[$a['interfaces']->id]);

        // Editing keeps both, the listing page lists both, the catalog filters by one.
        Livewire::actingAs($this->seller)->test(ListingForm::class, ['listing' => $listing])
            ->assertSet("values.{$a['interfaces']->id}", fn ($v) => count($v) === 2);
        app(ListingService::class)->approve($listing);
        $this->get(route('listings.show', $listing->slug))->assertOk()->assertSee('USB, Wi-Fi');
        Livewire::test(Catalog::class, ['category' => $printers])
            ->set('f', ['interfaces' => [$wifi->id]])
            ->assertSee($listing->t('name'));
    }

    public function test_multiple_choice_starts_as_a_list_and_errors_are_plain(): void
    {
        $printers = Category::where('slug', 'printers')->first();
        $interfaces = $printers->attributes()->where('code', 'interfaces')->first();

        $form = Livewire::actingAs($this->seller)->test(ListingForm::class)->set('category_id', $printers->id);
        $this->assertSame([], $form->get("values.{$interfaces->id}"));

        $form->set('quantity', 3)->set('price', '')->call('save')
            ->assertHasErrors(['price' => 'required'])
            ->assertDispatched('form-errors');
        $errors = $form->errors();
        $this->assertSame(__('Enter the price per unit.'), $errors->first('price'));
    }

    public function test_ribbons_are_sold_by_the_roll_and_sets_get_no_guessed_price(): void
    {
        $ribbons = Category::where('slug', 'ribbons')->first();
        $this->assertSame(['rolls', 'boxes'], \App\Support\Units::for($ribbons));

        $table = (new \App\Support\Packing)->prices(1000.0, 'pcs', 2, ['pcs', 'sets', 'boxes'], []);
        $this->assertArrayNotHasKey('sets', array_filter($table['units'], fn ($r) => $r['price'] !== null));
    }
}
