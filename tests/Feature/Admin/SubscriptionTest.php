<?php

namespace Tests\Feature\Admin;

use App\Enums\ListingStatus;
use App\Livewire\Admin\Super\Categories;
use App\Livewire\Admin\Super\Sellers;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Seller;
use App\Services\ListingService;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

class SubscriptionTest extends AdminTestCase
{
    public function test_new_sellers_get_one_free_month(): void
    {
        Carbon::setTestNow('2026-12-13 10:00:00');
        $seller = Seller::factory()->create();

        $this->assertSame('2027-01-13', $seller->paid_until->toDateString());
        $this->assertSame('trial', $seller->subscriptionState());
    }

    public function test_payment_extends_from_current_end_and_records_amount(): void
    {
        Carbon::setTestNow('2026-12-13 10:00:00');
        $seller = Seller::factory()->create(); // trial until 2027-01-13

        Livewire::actingAs($this->super)->test(Sellers::class)->call('recordPayment', $seller->id);

        $seller->refresh();
        $this->assertSame('2027-02-13', $seller->paid_until->toDateString());
        $this->assertSame('active', $seller->subscriptionState());
        $this->assertSame(500000, $seller->payments()->sole()->amount);
        $this->assertSame($this->super->id, $seller->payments()->sole()->recorded_by);
    }

    public function test_payment_after_lapse_starts_today(): void
    {
        Carbon::setTestNow('2026-12-13 10:00:00');
        $seller = Seller::factory()->create();
        $seller->forceFill(['paid_until' => now()->subDays(10)])->save();

        Livewire::actingAs($this->super)->test(Sellers::class)->call('recordPayment', $seller->id);

        $this->assertSame('2027-01-13', $seller->fresh()->paid_until->toDateString());
    }

    public function test_unpaid_sellers_listings_are_hidden_until_payment(): void
    {
        $listing = $this->approvedPdaListing();
        $this->assertTrue(Listing::visibleOnStorefront()->whereKey($listing->id)->exists());

        $this->seller->seller->forceFill(['paid_until' => now()->subDay()])->save();
        $this->assertFalse(Listing::visibleOnStorefront()->whereKey($listing->id)->exists());
        $this->assertSame(ListingStatus::Approved, $listing->fresh()->status); // kept, just hidden

        Livewire::actingAs($this->super)->test(Sellers::class)->call('recordPayment', $this->seller->seller_id);
        $this->assertTrue(Listing::visibleOnStorefront()->whereKey($listing->id)->exists());
    }

    public function test_sellers_cannot_record_payments(): void
    {
        Livewire::actingAs($this->seller)->test(Sellers::class)->assertForbidden();
    }

    public function test_seller_dashboard_shows_lapsed_subscription(): void
    {
        $this->seller->seller->forceFill(['paid_until' => now()->subDay()])->save();
        app()->setLocale('en');

        $this->actingAs($this->seller)->withSession(['locale' => 'en'])->get('/admin')
            ->assertSee('Your listings in paid categories are hidden from buyers', false);
    }

    public function test_labels_are_free_and_stay_visible_when_unpaid(): void
    {
        $this->assertFalse($this->labels->requiresSubscription());
        $this->assertFalse(Category::where('slug', 'rfid-labels')->first()->requiresSubscription());
        $this->assertTrue(Category::where('slug', 'pdas')->first()->requiresSubscription());

        $label = $this->approvedListing();
        $pda = $this->approvedPdaListing();
        $this->seller->seller->forceFill(['paid_until' => now()->subDay()])->save();

        $visible = Listing::visibleOnStorefront()->pluck('id')->all();
        $this->assertContains($label->id, $visible);
        $this->assertNotContains($pda->id, $visible);
    }

    public function test_blocked_sellers_free_listings_are_hidden_too(): void
    {
        $label = $this->approvedListing();
        $this->seller->seller->forceFill(['status' => 'blocked'])->save();

        $this->assertFalse(Listing::visibleOnStorefront()->whereKey($label->id)->exists());
    }

    public function test_super_admin_can_make_a_category_paid_or_free(): void
    {
        $ribbons = Category::where('slug', 'ribbons')->firstOrFail();
        Livewire::actingAs($this->super)->test(Categories::class)
            ->call('edit', $ribbons->id)->assertSet('requires_subscription', true)
            ->set('requires_subscription', false)->call('save')->assertHasNoErrors();

        $this->assertFalse($ribbons->fresh()->requiresSubscription());
    }

    private function approvedPdaListing(): Listing
    {
        $pdas = Category::where('slug', 'pdas')->firstOrFail();
        $f = fn (string $code) => $pdas->fieldAttributes()->firstWhere('code', $code);
        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, [
            'category_id' => $pdas->id, 'name_suffix' => 'P', 'quantity' => 3,
            'unit' => 'pcs', 'price_on_request' => true,
        ], [
            $f('brand')->id => $f('brand')->options[0]->id,
            $f('model')->id => 'CT60',
            $f('condition')->id => $f('condition')->options[0]->id,
        ]);
        $service->approve($listing);

        return $listing;
    }

    private function approvedListing(): Listing
    {
        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => 'S', 'quantity' => 5,
            'unit' => 'rolls', 'price_on_request' => true,
        ], $this->labelValues());
        $service->approve($listing);

        return $listing;
    }
}
