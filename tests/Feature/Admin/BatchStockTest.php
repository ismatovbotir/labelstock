<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\CategoryItems;
use App\Models\Listing;
use App\Models\Seller;
use App\Models\User;
use App\Services\ListingService;
use Livewire\Livewire;

/** Batches: stock status, quick quantity/price edits in the list, and the form as a filter. */
class BatchStockTest extends AdminTestCase
{
    private function batch(User $owner, string $suffix, array $values = [], bool $approve = true): Listing
    {
        $service = app(ListingService::class);
        $listing = $service->save($owner->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => $suffix, 'quantity' => 50,
            'unit' => 'rolls', 'price_on_request' => true,
        ], $values + $this->labelValues());
        if ($approve) {
            $service->approve($listing);
        }

        return $listing->fresh();
    }

    private function page()
    {
        return Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels]);
    }

    public function test_seller_changes_quantity_and_price_of_a_live_batch_without_review(): void
    {
        $batch = $this->batch($this->seller, 'Live');

        $this->page()->call('setQuantity', $batch->id, '30')->call('setPrice', $batch->id, '41 500')->assertHasNoErrors();

        $batch->refresh();
        $this->assertSame(30, $batch->quantity);
        $this->assertSame('41500.00', $batch->price);
        $this->assertFalse($batch->price_on_request);
        $this->assertSame('approved', $batch->status->value); // still live

        // Every batch has a price: it can't be emptied.
        $this->page()->call('setPrice', $batch->id, '')->assertHasErrors("price.{$batch->id}")
            ->call('setQuantity', $batch->id, '-3')->assertHasErrors("qty.{$batch->id}");
        $this->assertSame('41500.00', $batch->fresh()->price);
    }

    public function test_quantity_zero_means_out_of_stock_and_restocking_makes_it_available(): void
    {
        $batch = $this->batch($this->seller, 'Run out');

        $this->page()->call('setQuantity', $batch->id, '0');
        $this->assertFalse($batch->fresh()->in_stock);

        $this->page()->call('toggleStock', $batch->id)->assertHasErrors("qty.{$batch->id}"); // nothing to sell
        $this->page()->call('setQuantity', $batch->id, '12');
        $this->assertTrue($batch->fresh()->in_stock);

        $this->page()->call('toggleStock', $batch->id);
        $this->assertFalse($batch->fresh()->in_stock);
    }

    public function test_out_of_stock_batch_page_takes_no_quote_requests(): void
    {
        $batch = $this->batch($this->seller, 'Sold');
        $batch->update(['in_stock' => false]);

        $this->get('/listings/'.$batch->slug)->assertOk()->assertSee(__('Out of stock'))->assertDontSee('wire:submit="submit"', false);
    }

    public function test_seller_cannot_quick_edit_other_sellers_batches(): void
    {
        $other = User::factory()->forSeller(Seller::factory()->create())->create();
        $theirs = $this->batch($other, 'Theirs');

        $this->page()->call('setQuantity', $theirs->id, '1')->assertNotFound();
        $this->assertSame(50, $theirs->fresh()->quantity);
    }

    public function test_filling_the_form_filters_the_sellers_batches(): void
    {
        $core = $this->labels->fieldAttributes()->firstWhere('code', 'core');
        $size = $this->labels->fieldAttributes()->firstWhere('code', 'size');
        $this->batch($this->seller, 'Small core', [$core->id => $core->options[0]->id]);
        $this->batch($this->seller, 'Big core', [$core->id => $core->options[2]->id]);
        $this->batch($this->seller, 'Other size', [$size->id => ['w' => 100, 'h' => 150], $core->id => $core->options[2]->id]);

        $page = $this->page()->assertSee('Small core')->assertSee('Big core');

        $page->set("values.{$core->id}", $core->options[2]->id)
            ->assertSee('Big core')->assertSee('Other size')->assertDontSee('Small core');

        $page->set("values.{$size->id}", ['w' => 58, 'h' => 40])
            ->assertSee('Big core')->assertDontSee('Other size')->assertSee(trans_choice(':count matching batch|:count matching batches', 1, ['count' => 1]));

        $page->call('clearFormFilter')->assertSee('Small core');
    }
}
