<?php

namespace Tests\Feature\Admin;

use App\Enums\ListingStatus;
use App\Livewire\Admin\CategoryItems;
use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\ListingLifetimeNotice;
use App\Services\ListingService;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/** Label batches live one month after approval; reminders, expiry and prolonging. Other categories don't expire. */
class ListingLifetimeTest extends AdminTestCase
{
    private function liveBatch(): Listing
    {
        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => 'Life', 'quantity' => 50,
            'unit' => 'rolls', 'price_on_request' => true,
        ], $this->labelValues());
        $service->approve($listing);

        return $listing->fresh(['category', 'seller']);
    }

    public function test_label_batch_lives_one_month_and_other_categories_do_not_expire(): void
    {
        $listing = $this->liveBatch();
        $this->assertEqualsWithDelta(now()->addMonth()->timestamp, $listing->active_until->timestamp, 5);

        $ribbon = $listing->replicate()->forceFill([
            'category_id' => Category::where('slug', 'ribbons')->value('id'), 'slug' => 'ribbon-x', 'active_until' => null,
        ]);
        $ribbon->save();
        app(ListingService::class)->approve($ribbon->fresh());
        $this->assertNull($ribbon->fresh()->active_until);
        $this->assertFalse($ribbon->fresh()->canBeProlonged());
    }

    public function test_reminder_then_expiry_then_prolong_from_cabinet(): void
    {
        Notification::fake();
        $this->seller->forceFill(['telegram_chat_id' => '555'])->save();
        $listing = $this->liveBatch();

        $this->travel(28)->days();
        $this->artisan('listings:lifetime')->assertSuccessful();
        Notification::assertSentTo($this->seller, ListingLifetimeNotice::class, fn ($n) => $n->kind === 'ending');
        $this->assertNotNull($listing->fresh()->reminded_at);

        $this->artisan('listings:lifetime'); // no second reminder
        Notification::assertSentToTimes($this->seller, ListingLifetimeNotice::class, 1);

        $this->travel(3)->days();
        $this->artisan('listings:lifetime');
        $this->assertSame(ListingStatus::Expired, $listing->fresh()->status);
        $this->assertFalse(Listing::visibleOnStorefront()->whereKey($listing->id)->exists());
        Notification::assertSentTo($this->seller, ListingLifetimeNotice::class, fn ($n) => $n->kind === 'ended');

        Livewire::actingAs($this->seller)->test(CategoryItems::class, ['category' => $this->labels])->call('prolong', $listing->id);
        $fresh = $listing->fresh();
        $this->assertSame(ListingStatus::Approved, $fresh->status);
        $this->assertTrue($fresh->active_until->gt(now()->addDays(27)));
        $this->assertTrue(Listing::visibleOnStorefront()->whereKey($listing->id)->exists());
    }

    public function test_prolonging_a_live_batch_extends_from_its_end_and_strangers_cannot(): void
    {
        $listing = $this->liveBatch();
        $end = $listing->active_until->copy();

        $stranger = User::factory()->forSeller(\App\Models\Seller::factory()->create())->create();
        Livewire::actingAs($stranger)->test(CategoryItems::class, ['category' => $this->labels])->call('prolong', $listing->id)->assertForbidden();

        app(ListingService::class)->prolong($listing);
        $this->assertEqualsWithDelta($end->addMonth()->timestamp, $listing->fresh()->active_until->timestamp, 5);
    }

    public function test_telegram_prolong_button(): void
    {
        config(['services.telegram.bot_token' => 'x']);
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['ok' => true, 'result' => true])]);
        $this->seller->forceFill(['telegram_chat_id' => '555'])->save();
        $listing = $this->liveBatch();
        $listing->forceFill(['status' => ListingStatus::Expired, 'active_until' => now()->subDay()])->save();

        $this->postJson(\App\Support\TelegramWebhook::path(), ['callback_query' => [
            'id' => 'cb1', 'data' => "listing:prolong:{$listing->id}", 'message' => ['message_id' => 9, 'chat' => ['id' => 555]],
        ]], ['X-Telegram-Bot-Api-Secret-Token' => \App\Support\TelegramWebhook::key()])->assertOk();

        $this->assertSame(ListingStatus::Approved, $listing->fresh()->status);
        $this->assertTrue($listing->fresh()->active_until->isFuture());
    }
}
