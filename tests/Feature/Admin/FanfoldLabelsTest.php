<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\CategoryItems;
use App\Livewire\Storefront\QuoteRequestForm;
use App\Models\Listing;
use App\Services\ListingService;
use App\Services\QuickOffer;
use App\Support\BoxLabels;
use App\Support\SellTerms;
use App\Support\SupplyForm;
use App\Support\Units;
use Database\Seeders\SupplyFormSeeder;
use Livewire\Livewire;

/** Labels "Type": Roll or Fan-fold (2026-12-29). */
class FanfoldLabelsTest extends AdminTestCase
{
    private function attr(string $code)
    {
        return $this->labels->fieldAttributes()->firstWhere('code', $code);
    }

    private function type(string $name): int
    {
        return $this->attr(SupplyForm::CODE)->options->first(fn ($o) => $o->t('value', 'en') === $name)->id;
    }

    /** Fan-fold values, with a core and winding left over from "Roll". */
    private function fanfoldValues(): array
    {
        return [$this->attr(SupplyForm::CODE)->id => $this->type('Fan-fold'), $this->attr('labels_per_roll')->id => 2000] + $this->labelValues();
    }

    private function batch(array $data = []): Listing
    {
        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, $data + ['category_id' => $this->labels->id, 'quantity' => 10, 'unit' => 'stacks',
            'price' => 90000, 'rolls_per_box' => 4, 'sell_by' => 'roll'], $this->fanfoldValues());
        $service->submit($listing);
        $service->approve($listing, $this->super);

        return $listing->fresh();
    }

    public function test_type_is_required_and_starts_as_roll(): void
    {
        $type = $this->attr(SupplyForm::CODE);
        $this->assertTrue($type->is_required);
        $this->assertSame($this->type('Roll'), $type->default_value);
        $this->assertLessThan($this->attr('core')->sort, $type->sort);

        $this->seed(SupplyFormSeeder::class); // safe to run again
        $this->assertSame(1, $this->labels->attributes()->where('code', SupplyForm::CODE)->count());
    }

    public function test_seller_form_drops_core_and_winding_and_counts_stacks(): void
    {
        $values = $this->labelValues();
        unset($values[$this->attr('core')->id], $values[$this->attr('winding')->id]);
        $page = Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels])
            ->set('values', $values)->set('unit', 'rolls')->set('quantity', 10)->set('price', 90000)
            ->set('unit_prices', ['labels' => '50']);

        $page->call('nextStep')->assertHasErrors("values.{$this->attr('core')->id}"); // a roll needs its core
        $page->set("values.{$this->attr(SupplyForm::CODE)->id}", (string) $this->type('Fan-fold'))->assertSet('unit', 'stacks');
        $this->assertSame(['labels', 'stacks', 'boxes'], $page->instance()->units);
        $this->assertFalse($page->instance()->showsField($this->attr('core')));
        $this->assertFalse($page->instance()->showsField($this->attr('winding')));
        $page->assertSeeHtml('label-fanfold');

        $page->call('nextStep')->assertHasNoErrors()->call('save')->assertHasNoErrors();
        $listing = Listing::firstOrFail();
        $this->assertSame('stacks', $listing->unit);
        $codes = $listing->load('values.attribute')->values->pluck('attribute.code');
        $this->assertFalse($codes->contains('core') || $codes->contains('winding') || $codes->contains('core_material'));

        $page->call('edit', $listing->id)->assertSet('unit', 'stacks')
            ->set("values.{$this->attr(SupplyForm::CODE)->id}", (string) $this->type('Roll'))->assertSet('unit', 'rolls');
    }

    public function test_name_says_fan_fold_but_never_roll_or_a_hidden_core(): void
    {
        $listing = $this->batch();
        $this->assertStringContainsString('Fan-fold', $listing->t('name', 'en'));
        $this->assertStringNotContainsString('76 mm', $listing->t('name', 'en'));

        $roll = app(ListingService::class)->save($this->seller->seller, ['category_id' => $this->labels->id, 'quantity' => 1, 'unit' => 'rolls', 'price' => 1],
            [$this->attr(SupplyForm::CODE)->id => $this->type('Roll')] + $this->labelValues());
        $this->assertStringNotContainsString('Roll', $roll->t('name', 'en'));
        $this->assertStringContainsString('76 mm', $roll->t('name', 'en'));
    }

    public function test_buyers_see_and_request_stacks(): void
    {
        $listing = $this->batch();
        $this->assertSame('stacks', SellTerms::requestUnit($listing));
        $this->assertEquals(45.0, $listing->priceTable()['units']['labels']['price']);
        $this->assertEquals(360000.0, $listing->priceTable()['units']['boxes']['price']);
        $this->assertSame(3, BoxLabels::boxCount($listing));
        $this->assertStringStartsWith('4 '.__('stacks').' × 2 000', BoxLabels::perBox($listing));
        $this->assertStringStartsWith('2 '.__('stacks').' × 2 000', BoxLabels::lastBox($listing));

        $this->get(route('l.listings.show', ['locale' => 'en', 'slug' => $listing->slug]))->assertOk()
            ->assertSee('label-fanfold', false)->assertSee('Labels per stack')->assertSee('Stacks per box')->assertSee('From 1 stack')
            ->assertDontSee('Labels per roll')->assertDontSee('From 1 roll');
        Livewire::test(QuoteRequestForm::class, ['listing' => $listing])->assertSee(__('stacks'));
    }

    public function test_quick_offer_asks_core_only_for_rolls(): void
    {
        $codes = QuickOffer::quickFields($this->labels)->pluck('code');
        $this->assertTrue($codes->contains('core') && $codes->contains('winding') && $codes->contains(SupplyForm::CODE));
        $this->assertLessThan($codes->search('core'), $codes->search(SupplyForm::CODE));
        $this->assertSame(['per_roll' => 'labels', 'per_box' => 'stacks'],
            QuickOffer::packingQuestions(Units::for($this->labels, $this->fanfoldValues())));
    }
}
