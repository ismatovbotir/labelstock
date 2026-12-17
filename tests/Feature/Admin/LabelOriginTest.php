<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Super\CategoryAttributes;
use App\Services\ListingService;
use Livewire\Livewire;

/** Labels: optional raw material producer and country of origin, lists kept by the super admin. */
class LabelOriginTest extends AdminTestCase
{
    public function test_labels_have_optional_producer_and_country(): void
    {
        $producer = $this->labels->attributes->firstWhere('code', 'material_producer');
        $country = $this->labels->attributes->firstWhere('code', 'origin_country');

        $this->assertFalse($producer->is_required);
        $this->assertFalse($country->is_required);
        $this->assertFalse($producer->in_name);
        $this->assertSame('Китай', $country->options->firstWhere('value', 'Xitoy')->t('value', 'ru'));

        // Both may stay empty.
        $listing = app(ListingService::class)->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'quantity' => 10, 'unit' => 'rolls', 'price_on_request' => true,
        ], $this->labelValues());
        $this->assertNull($listing->values->firstWhere('attribute_id', $producer->id));
    }

    public function test_values_show_on_the_storefront(): void
    {
        $producer = $this->labels->attributes->firstWhere('code', 'material_producer');
        $country = $this->labels->attributes->firstWhere('code', 'origin_country');
        $service = app(ListingService::class);

        $listing = $service->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'quantity' => 10, 'unit' => 'rolls', 'price_on_request' => true,
        ], $this->labelValues() + [
            $producer->id => $producer->options->firstWhere('value', 'UPM Raflatac')->id,
            $country->id => $country->options->firstWhere('value', 'Finlyandiya')->id,
        ]);
        $service->approve($listing);

        $this->get('/ru/listings/'.$listing->slug)
            ->assertSee('Производитель сырья')->assertSee('UPM Raflatac')
            ->assertSee('Страна происхождения')->assertSee('Финляндия');
    }

    public function test_super_admin_adds_a_new_producer(): void
    {
        $producer = $this->labels->attributes->firstWhere('code', 'material_producer');

        $page = Livewire::actingAs($this->super)->test(CategoryAttributes::class, ['category' => $this->labels])
            ->call('edit', $producer->id);
        $rows = $page->get('optionRows');
        $rows[] = ['id' => null, 'uz' => 'Jindal Films', 'en' => '', 'ru' => '', 'zh' => ''];
        $page->set('optionRows', $rows)->call('save')->assertHasNoErrors();

        $this->assertContains('Jindal Films', $producer->fresh()->options->pluck('value')->all());
    }
}
