<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\CategoryItems;
use App\Support\ListingPresenter;
use Livewire\Livewire;

class BrandsTest extends AdminTestCase
{
    private function producer(): \App\Models\Attribute
    {
        return $this->labels->fieldAttributes()->firstWhere('code', 'material_producer');
    }

    private function form()
    {
        return Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels])
            ->set('values', $this->labelValues())->set('quantity', 10)->set('unit', 'rolls')->set('price', 1000);
    }

    public function test_chinese_producers_come_first_and_other_is_last(): void
    {
        $names = $this->producer()->options->map(fn ($o) => $o->t('value', 'en'))->all();
        $this->assertSame('Guanhao High-Tech', $names[0]);
        $this->assertSame('Other', end($names));
    }

    public function test_other_asks_for_the_name_and_buyers_see_it(): void
    {
        $p = $this->producer();
        $other = $p->options->first(fn ($o) => $o->t('value', 'en') === 'Other');

        $this->form()->set("values.{$p->id}", $other->id)->call('save')->assertHasErrors("values.{$p->id}");
        $this->form()->set("values.{$p->id}", $other->id)->set("otherTexts.{$p->id}", 'Acme Labels')->call('save')->assertHasNoErrors();

        $listing = $this->seller->seller->listings()->latest('id')->first();
        $this->assertSame([$p->id => 'Acme Labels'], $listing->otherTexts());
        $spec = app(ListingPresenter::class)->specs($listing->load('values.attribute.options'))->firstWhere('code', 'material_producer');
        $this->assertSame('Acme Labels', $spec['value']);
    }

    public function test_no_producer_shows_the_company_brand(): void
    {
        $this->seller->seller->update(['brand' => 'OurBrand']);
        $this->form()->call('save')->assertHasNoErrors();

        $listing = $this->seller->seller->listings()->latest('id')->first();
        $spec = app(ListingPresenter::class)->specs($listing->load('values.attribute.options'))->firstWhere('code', 'material_producer');
        $this->assertSame('OurBrand', $spec['value']);
    }
}
