<?php

namespace Tests\Feature\Admin;

use App\Enums\ListingStatus;
use App\Livewire\Admin\Seller\ListingForm;
use App\Livewire\Admin\Seller\MyListings;
use App\Livewire\Admin\Super\Moderation;
use App\Models\Listing;
use App\Models\Seller;
use App\Models\User;
use App\Services\ListingService;
use Livewire\Livewire;

class ListingWorkflowTest extends AdminTestCase
{
    public function test_seller_creates_listing_from_category_attributes(): void
    {
        Livewire::actingAs($this->seller)->test(ListingForm::class)
            ->set('category_id', $this->labels->id)
            ->set('values', $this->labelValues())
            ->set('name_suffix', 'Batch A')
            ->set('quantity', 100)
            
            ->set('price', 38000)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.listings'));

        $listing = Listing::sole();
        $this->assertSame('Etiketka 58×40 mm · Termo (direct thermal) · 3″ (76 mm) · Batch A', $listing->name);
        $this->assertSame('标签 58×40 mm · 热敏纸 · 3″ (76 mm) · Batch A', $listing->t('name', 'zh'));
        $this->assertSame(ListingStatus::Draft, $listing->status);
        $this->assertSame($this->seller->seller_id, $listing->seller_id);
        $this->assertCount(14, $listing->values); // + the label defaults: on a roll, 1 column, 0 gap, white label, permanent, paper core, glassine, white liner, face out, no perforation
    }

    public function test_roll_goods_ask_how_the_batch_is_sold_and_buyers_see_it(): void
    {
        $form = Livewire::actingAs($this->seller)->test(ListingForm::class)
            ->set('category_id', $this->labels->id)
            ->assertSet('sell_by', 'roll') // new forms start at "by the roll"
            ->set('values', $this->labelValues())->set('quantity', 100)->set('price', 38000);
        $this->assertTrue($form->instance()->sellsByTerms);
        $form->set('sell_by', 'pallet')->call('save')->assertHasErrors('sell_by');
        $form->set('sell_by', 'batch')->call('save')->assertHasNoErrors();

        $listing = Listing::sole();
        $this->assertSame('batch', $listing->sell_by);
        app(ListingService::class)->approve($listing);
        $this->get(route('listings.show', $listing->fresh()->slug))->assertOk()->assertSee(__('Whole batch only'));

        // Equipment has no roll / box / batch choice.
        $printers = \App\Models\Category::where('slug', 'printers')->firstOrFail();
        $this->assertFalse(\App\Support\SellTerms::applies($printers));
        $this->assertTrue(\App\Support\SellTerms::applies(\App\Models\Category::where('slug', 'ribbons')->firstOrFail()));
    }

    public function test_required_attributes_are_validated(): void
    {
        Livewire::actingAs($this->seller)->test(ListingForm::class)
            ->set('category_id', $this->labels->id)
            ->set('quantity', 100)
            ->set('price', 1000)
            ->call('save')
            ->assertHasErrors(['values.'.$this->labels->attributes->firstWhere('code', 'shape')->id => 'required']);

        $this->assertSame(0, Listing::count());
    }

    public function test_seller_cannot_edit_another_sellers_listing(): void
    {
        $listing = $this->makeListing();
        $intruder = User::factory()->forSeller(Seller::factory()->create())->create();

        $this->actingAs($intruder)->get(route('admin.listings.edit', $listing))->assertForbidden();
    }

    public function test_submit_then_super_admin_approves(): void
    {
        $listing = $this->makeListing();

        Livewire::actingAs($this->seller)->test(MyListings::class)->call('submit', $listing->id);
        $this->assertSame(ListingStatus::Pending, $listing->fresh()->status);

        // Pending listings are locked for the seller.
        $this->actingAs($this->seller)->get(route('admin.listings.edit', $listing))->assertForbidden();

        Livewire::actingAs($this->super)->test(Moderation::class)->call('approve', $listing->id);
        $this->assertSame(ListingStatus::Approved, $listing->fresh()->status);
        $this->assertNotNull($listing->fresh()->approved_at);
    }

    public function test_reject_requires_reason_and_reopens_for_editing(): void
    {
        $listing = $this->makeListing();
        app(ListingService::class)->submit($listing);

        Livewire::actingAs($this->super)->test(Moderation::class)
            ->call('startReject', $listing->id)
            ->call('reject')->assertHasErrors(['reason' => 'required'])
            ->set('reason', 'Add expiry date')->call('reject')->assertHasNoErrors();

        $listing->refresh();
        $this->assertSame(ListingStatus::Rejected, $listing->status);
        $this->assertSame('Add expiry date', $listing->rejection_reason);
        $this->actingAs($this->seller)->get(route('admin.listings.edit', $listing))->assertOk();
    }

    public function test_seller_cannot_moderate(): void
    {
        $listing = $this->makeListing();

        Livewire::actingAs($this->seller)->test(Moderation::class)->assertForbidden();
        $this->assertSame(ListingStatus::Draft, $listing->fresh()->status);
    }

    private function makeListing(): Listing
    {
        return app(ListingService::class)->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => 'X', 'quantity' => 5,
            'unit' => 'rolls', 'price_on_request' => true,
        ], $this->labelValues());
    }
}
