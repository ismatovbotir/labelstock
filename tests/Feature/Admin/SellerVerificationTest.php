<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Seller\CompanyProfile;
use App\Livewire\Admin\Super\Sellers;
use App\Models\Listing;
use App\Models\Seller;
use App\Models\User;
use App\Notifications\AdminAlert;
use App\Services\ListingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/** Super admin verifies sellers (INN + VAT status); verified sellers upload a logo; events go to admins in Telegram. */
class SellerVerificationTest extends AdminTestCase
{
    public function test_super_admin_verifies_a_pending_seller_with_inn_and_vat_status(): void
    {
        $seller = Seller::factory()->create(['status' => 'pending', 'name' => 'New Labels LLC']);

        Livewire::actingAs($this->super)->test(Sellers::class)
            ->call('check', $seller->id)
            ->set('inn', '30 123 45 678')->call('approve')->assertHasErrors(['inn', 'vat']) // 10 digits, no VAT choice
            ->set('inn', '301 234 567')->set('vat', 'no')->set('note', 'Called the director')
            ->call('approve')->assertHasNoErrors();

        $seller->refresh();
        $this->assertSame('verified', $seller->status);
        $this->assertSame('301234567', $seller->inn);
        $this->assertFalse($seller->vat_payer);
        $this->assertSame($this->super->id, $seller->verified_by);
        $this->assertNotNull($seller->verified_at);
    }

    public function test_pending_sellers_listings_are_hidden_until_verified(): void
    {
        $this->seller->seller->update(['status' => 'pending']);
        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => 'P', 'quantity' => 5,
            'unit' => 'rolls', 'price_on_request' => true,
        ], $this->labelValues());
        $service->approve($listing);

        $this->assertFalse(Listing::visibleOnStorefront()->whereKey($listing->id)->exists());
        $this->seller->seller->update(['status' => 'verified', 'vat_payer' => true]);
        $this->get('/listings/'.$listing->fresh()->slug)->assertOk()->assertSee(__('VAT payer'));
    }

    public function test_seller_uploads_a_logo_only_once_verified(): void
    {
        Storage::fake('public');
        $this->seller->seller->update(['status' => 'pending']);

        Livewire::actingAs($this->seller)->test(CompanyProfile::class)
            ->set('logo', UploadedFile::fake()->image('logo.png', 200, 200))
            ->call('saveLogo')->assertForbidden();

        $this->seller->seller->update(['status' => 'verified']);
        Livewire::actingAs($this->seller)->test(CompanyProfile::class)
            ->set('logo', UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'))->call('saveLogo')->assertHasErrors('logo')
            ->set('logo', UploadedFile::fake()->image('logo.png', 200, 200))->call('saveLogo')->assertHasNoErrors();

        $path = $this->seller->seller->fresh()->logo_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_events_reach_super_admins_in_telegram_but_not_the_actor(): void
    {
        Notification::fake();
        $this->super->forceFill(['telegram_chat_id' => '111'])->save();
        $colleague = User::factory()->superAdmin()->create(['telegram_chat_id' => '222']);
        $unlinked = User::factory()->superAdmin()->create();

        // A seller submits a listing: both linked admins hear about it.
        $service = app(ListingService::class);
        $this->actingAs($this->seller);
        $listing = $service->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => 'Alert', 'quantity' => 5,
            'unit' => 'rolls', 'price_on_request' => true,
        ], $this->labelValues());
        $service->submit($listing);
        Notification::assertSentTo([$this->super, $colleague], AdminAlert::class, fn ($n) => $n->event === 'listing_submitted');
        Notification::assertNotSentTo($unlinked, AdminAlert::class);

        // The admin who approves isn't told about their own action; the colleague is.
        $this->actingAs($this->super);
        $service->approve($listing);
        Notification::assertSentTo($colleague, AdminAlert::class, fn ($n) => $n->event === 'listing_approved');
        Notification::assertNotSentTo($this->super, AdminAlert::class, fn ($n) => $n->event === 'listing_approved');

        Seller::factory()->create(['status' => 'pending']);
        Notification::assertSentTo($colleague, AdminAlert::class, fn ($n) => $n->event === 'seller_pending');
    }

    public function test_alert_text_is_translated_and_escaped(): void
    {
        app()->setLocale('ru');
        $alert = new \App\Notifications\AdminAlert('seller_pending', ['seller' => '<Evil> Co']);
        $text = $alert->toTelegram($this->super)['text'];

        $this->assertStringContainsString('&lt;Evil&gt; Co', $text);
        $this->assertStringNotContainsString('<Evil>', $text);
    }

    public function test_admin_alerts_also_go_to_the_telegram_ids_in_env_once_each(): void
    {
        Notification::fake();
        $this->super->forceFill(['telegram_chat_id' => '111'])->save();
        config(['services.telegram.admin_ids' => ['111', '222', 'junk']]);

        Seller::factory()->create(['status' => 'pending']);

        Notification::assertSentTo($this->super, AdminAlert::class);
        // 222 from .env gets it; 111 is the linked admin (not twice); junk is ignored.
        Notification::assertSentOnDemand(AdminAlert::class, fn ($n, $channels, $notifiable) => $notifiable->routes['telegram'] === '222');
        Notification::assertSentOnDemandTimes(AdminAlert::class, 1);
    }
}
