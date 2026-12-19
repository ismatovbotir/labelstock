<?php

namespace Tests\Feature\Admin;

use App\Services\ListingNameBuilder;
use App\Services\ListingService;

class ListingNameTest extends AdminTestCase
{
    public function test_name_follows_category_name_order_and_suffix(): void
    {
        $names = app(ListingNameBuilder::class)->names($this->labels, $this->labelValues(), 'Batch A');

        $this->assertSame([
            'uz' => 'Etiketka 58×40 mm · Termo (direct thermal) · 3″ (76 mm) · Batch A',
            'en' => 'Label 58×40 mm · Direct thermal · 3″ (76 mm) · Batch A',
            'ru' => 'Этикетка 58×40 mm · Термо (ЭКО/ТОП) · 3″ (76 mm) · Batch A',
            'zh' => '标签 58×40 mm · 热敏纸 · 3″ (76 mm) · Batch A',
        ], $names);
    }

    public function test_attributes_not_in_name_are_ignored_and_empty_suffix_is_dropped(): void
    {
        $values = $this->labelValues();
        $values[$this->labels->attributes->firstWhere('code', 'adhesive')->id] = $this->labels->attributes->firstWhere('code', 'adhesive')->options[0]->id;

        $this->assertSame('Label 58×40 mm · Direct thermal · 3″ (76 mm)', app(ListingNameBuilder::class)->name($this->labels, $values, '  ', 'en'));
    }

    public function test_slugs_are_unique(): void
    {
        $service = app(ListingService::class);
        $data = ['category_id' => $this->labels->id, 'name_suffix' => 'A', 'quantity' => 5, 'unit' => 'rolls', 'price_on_request' => true];

        $first = $service->save($this->seller->seller, $data, $this->labelValues());
        $second = $service->save($this->seller->seller, $data, $this->labelValues());

        // Slug comes from the Uzbek (default) name; every language is stored.
        $this->assertSame('etiketka-58x40-mm-termo-direct-thermal-3in-76-mm-a', $first->slug);
        $this->assertSame('Label 58×40 mm · Direct thermal · 3″ (76 mm) · A', $first->t('name', 'en'));
        $this->assertSame($first->slug.'-2', $second->slug);
        $this->assertCount(8, $first->values);
    }

    public function test_form_says_whether_the_name_is_unique(): void
    {
        $names = app(\App\Services\ListingNameBuilder::class);
        $this->assertFalse($names->slugTaken('Etiketka 58×40 mm · A'));
        $listing = app(ListingService::class)->save($this->seller->seller,
            ['category_id' => $this->labels->id, 'name_suffix' => 'A', 'quantity' => 5, 'unit' => 'rolls', 'price_on_request' => true], $this->labelValues());

        $this->assertTrue($names->slugTaken($listing->name));
        $this->assertFalse($names->slugTaken($listing->name, $listing->id)); // editing itself

        \Livewire\Livewire::actingAs($this->seller)->test(\App\Livewire\Admin\CategoryItems::class, ['category' => $this->labels])
            ->set('values', $this->labelValues())->set('formStep', 4)->set('name_suffix', 'A')
            ->assertSee(__('A listing with this name already exists, so the link gets a number. Add a name suffix to tell them apart.'))
            ->set('name_suffix', 'B')->assertSee(__('Unique: no other listing has this name.'));
    }

    public function test_new_item_goes_step_by_step_and_warns_about_the_same_batch(): void
    {
        $existing = app(ListingService::class)->save($this->seller->seller,
            ['category_id' => $this->labels->id, 'quantity' => 5, 'unit' => 'rolls', 'price_on_request' => true], $this->labelValues());
        $page = \Livewire\Livewire::actingAs($this->seller)->test(\App\Livewire\Admin\CategoryItems::class, ['category' => $this->labels]);

        // Step 1 is checked before moving on; later steps can't be skipped to.
        $page->assertSet('formStep', 1)->call('goStep', 3)->assertSet('formStep', 1)
            ->call('nextStep')->assertHasErrors()->assertSet('formStep', 1);

        // Same specs as an existing batch: the next step offers to update it.
        $page->set('values', $this->labelValues() + $page->get('values'))->call('nextStep')->assertHasNoErrors()
            ->assertSet('formStep', 2)->assertSee(__('Update this one'))->assertSee($existing->t('name'));

        // Quantity and price are checked in their own step; then check and send.
        $page->call('nextStep')->assertSet('formStep', 3)->call('nextStep')->assertHasErrors('quantity')->assertSet('formStep', 3)
            ->set('quantity', 12)->set('price', 1000)->call('nextStep')->assertHasNoErrors()->assertSet('formStep', 4)
            ->call('goStep', 1)->assertSet('formStep', 1)->call('goStep', 4)->assertSet('formStep', 4)
            ->call('saveAndPublish')->assertHasNoErrors()->assertSet('formStep', 1);
        $this->assertSame(2, $this->seller->seller->listings()->count());

        // Editing opens every step directly.
        $page->call('edit', $existing->id)->call('goStep', 3)->assertSet('formStep', 3);
    }

    public function test_soliq_codes_are_optional_cleaned_and_checked_in_step_one(): void
    {
        $page = \Livewire\Livewire::actingAs($this->seller)->test(\App\Livewire\Admin\CategoryItems::class, ['category' => $this->labels])
            ->set('values', $this->labelValues() + [])->set('class_code', '123')->call('nextStep')
            ->assertHasErrors('class_code')->assertSet('formStep', 1);

        $page->set('class_code', '0482 0001 0010 01001')->set('package_code', '1500-384')
            ->call('nextStep')->assertHasNoErrors()->assertSet('class_code', '04820001001001001')->assertSet('package_code', '1500384')
            ->set('quantity', 5)->set('price', 1000)->call('save')->assertHasNoErrors(); // draft: still editable

        $listing = $this->seller->seller->listings()->latest('id')->first();
        $this->assertSame('04820001001001001', $listing->class_code);
        $this->assertSame('1500384', $listing->package_code);

        // Editing brings them back; empty is fine.
        $page->call('edit', $listing->id)->assertSet('class_code', '04820001001001001')
            ->set('class_code', '')->set('package_code', '')->call('save')->assertHasNoErrors();
        $this->assertNull($listing->fresh()->class_code ?: null);
    }

    public function test_the_seller_keeps_an_own_erp_code_that_buyers_never_see(): void
    {
        $page = \Livewire\Livewire::actingAs($this->seller)->test(\App\Livewire\Admin\CategoryItems::class, ['category' => $this->labels])
            ->set('values', $this->labelValues())->set('erp_code', '  ЦБ-000123   rolls ')->call('nextStep')->assertHasNoErrors()
            ->assertSet('erp_code', 'ЦБ-000123 rolls')
            ->set('quantity', 5)->set('price', 1000)->call('save')->assertHasNoErrors();

        $listing = $this->seller->seller->listings()->latest('id')->first();
        $this->assertSame('ЦБ-000123 rolls', $listing->erp_code);

        // The seller finds the batch by it and sees it in the list; editing brings it back.
        $page->set('search', '000123')->assertSee($listing->t('name'))->assertSee('1C/ERP: ЦБ-000123 rolls')
            ->call('edit', $listing->id)->assertSet('erp_code', 'ЦБ-000123 rolls')
            ->set('erp_code', str_repeat('x', 65))->call('save')->assertHasErrors('erp_code');

        // Never on the public page.
        $listing->forceFill(['status' => 'approved', 'approved_at' => now(), 'active_until' => now()->addMonth()])->save();
        $this->get(route('listings.show', $listing->slug))->assertDontSee('ЦБ-000123');
    }
}
