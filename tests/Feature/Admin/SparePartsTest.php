<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Super\SpareParts;
use App\Models\Category;
use App\Models\Listing;
use App\Models\PartFit;
use App\Services\ListingService;
use App\Support\DeviceModels;
use Livewire\Livewire;

/** Spare parts (2026-12-18): sellers list a part, the super admin confirms the device models it fits, buyers see both ways. */
class SparePartsTest extends AdminTestCase
{
    /** @param array<string, int|string> $byCode attribute code => option (English name) or text */
    private function listing(string $slug, array $byCode): Listing
    {
        $category = Category::where('slug', $slug)->with('attributes.options')->firstOrFail();
        $values = [];
        foreach ($byCode as $code => $value) {
            $attribute = $category->attributes->firstWhere('code', $code);
            $values[$attribute->id] = $attribute->options->isNotEmpty()
                ? $attribute->options->first(fn ($o) => $o->t('value', 'en') === $value)->id : $value;
        }
        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, ['category_id' => $category->id, 'quantity' => 5, 'unit' => 'pcs', 'price' => 100000], $values);
        $service->approve($listing);

        return $listing->fresh();
    }

    public function test_the_super_admin_matches_a_part_and_buyers_see_it_both_ways(): void
    {
        $scanner = $this->listing('scanners', ['brand' => 'Urovo', 'model' => 'DT-50', 'condition' => 'New']);
        $other = $this->listing('scanners', ['brand' => 'Urovo', 'model' => 'RT40', 'condition' => 'New']);
        $battery = $this->listing('accessories', ['type' => 'Battery', 'model' => 'Battery for DT50', 'condition' => 'New']);

        $this->assertSame('urovo|dt50', DeviceModels::forListing($scanner)['key']); // dashes and case don't matter
        $this->actingAs($this->seller)->get(route('admin.spare-parts'))->assertForbidden();

        $page = Livewire::actingAs($this->super)->test(SpareParts::class)
            ->assertSee($battery->t('name'))
            ->call('toggle', $battery->id)
            ->assertViewHas('suggest', fn ($s) => $s->pluck('key')->all() === ['urovo|dt50']) // named in its text
            ->call('link', 'urovo|dt50')
            ->set('manual', ['category_id' => Category::where('slug', 'pdas')->value('id'), 'brand' => 'Urovo', 'model' => 'DT40'])
            ->call('addManual')->assertHasNoErrors();
        $this->assertSame(['Urovo DT-50', 'Urovo DT40'], $battery->fits()->get()->map->label()->all());
        $page->set('show', 'todo')->assertDontSee($battery->t('name'));

        // The scanner's page lists the battery; the other model's page doesn't; the battery's page says what it fits.
        $this->get(lroute('listings.show', $scanner->slug))->assertOk()->assertSee('Urovo DT-50')->assertSee($battery->t('name'));
        $this->get(lroute('listings.show', $other->slug))->assertOk()->assertDontSee($battery->t('name'));
        $this->get(lroute('listings.show', $battery->slug))->assertOk()->assertSee(__('Fits'))->assertSee('Urovo DT40');

        $page->call('unlink', PartFit::where('model', 'DT40')->value('id'));
        $this->assertSame(1, $battery->fits()->count());
    }

    public function test_accessory_names_start_with_the_type_not_the_category(): void
    {
        $battery = $this->listing('accessories', ['type' => 'Battery', 'model' => 'DT50', 'condition' => 'New']);
        $this->assertSame('Battery · DT50', $battery->t('name', 'en'));
        $this->assertStringStartsWith('Scanner', $this->listing('scanners', ['brand' => 'Urovo', 'model' => 'RT40', 'condition' => 'New'])->t('name', 'en'));
    }
}
