<?php

namespace Tests\Feature\Admin;

use App\Enums\QuoteStatus;
use App\Livewire\Admin\Seller\QuoteRequests;
use App\Livewire\Storefront\QuoteRequestForm;
use App\Models\Listing;
use App\Models\QuoteRequest;
use App\Notifications\LeadFollowUp;
use App\Models\Seller;
use App\Models\User;
use App\Notifications\NewQuoteRequest;
use App\Services\ListingService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

class QuoteRequestTest extends AdminTestCase
{
    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.telegram.bot_token' => 'TEST:TOKEN',
            'services.telegram.bot_username' => 'labelstock_test_bot',
            'services.telegram.webhook_secret' => 'hook-secret',
        ]);
        RateLimiter::clear('quote-request:127.0.0.1');

        $service = app(ListingService::class);
        $this->listing = $service->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => 'Q', 'quantity' => 100,
            'unit' => 'rolls', 'price_on_request' => true,
        ], $this->labelValues());
        $service->approve($this->listing);
    }

    private function fillForm()
    {
        return Livewire::test(QuoteRequestForm::class, ['listing' => $this->listing])
            ->set('quantity', 20)->set('buyer_name', 'Aziz')->set('buyer_phone', '+998 93 111 22 33')
            ->set('message', 'Toshkentga');
    }

    public function test_buyer_requests_only_in_what_the_seller_offers(): void
    {
        Notification::fake();
        $form = fn () => Livewire::test(QuoteRequestForm::class, ['listing' => $this->listing->fresh()])
            ->set('buyer_name', 'Aziz')->set('buyer_phone', '+998 93 111 22 33');

        // By the roll (100 rolls in stock): rolls only, up to the stock.
        $this->listing->forceFill(['sell_by' => 'roll'])->save();
        $form()->set('quantity', 101)->call('submit')->assertHasErrors('quantity');
        $form()->set('quantity', 7)->call('submit')->assertHasNoErrors();
        $q = QuoteRequest::latest('id')->first();
        $this->assertSame(['rolls', 7], [$q->unit, $q->quantity]);
        $this->assertStringContainsString('7', $q->amountText());

        // By the box, 12 rolls a box: whole boxes only, 100 rolls = 8 boxes at most.
        $this->listing->forceFill(['sell_by' => 'box', 'rolls_per_box' => 12])->save();
        $form()->assertSee(__('boxes'))->set('quantity', 9)->call('submit')->assertHasErrors('quantity');
        $form()->set('quantity', 8)->call('submit')->assertHasNoErrors();
        $this->assertSame(['boxes', 8], [QuoteRequest::latest('id')->first()->unit, QuoteRequest::latest('id')->first()->quantity]);

        // Whole batch only: no quantity to type; whatever is sent, the request is the whole batch.
        $this->listing->forceFill(['sell_by' => 'batch'])->save();
        $form()->assertDontSeeHtml('wire:model="quantity"')->set('quantity', 5)->call('submit')->assertHasNoErrors();
        $q = QuoteRequest::latest('id')->first();
        $this->assertSame(['batch', 1], [$q->unit, $q->quantity]);
        $this->assertSame(__('Whole batch').' (100 '.__('rolls').')', $q->amountText());
    }

    public function test_public_page_shows_only_visible_listings(): void
    {
        $this->get('/listings/'.$this->listing->slug)->assertOk()->assertSee($this->listing->t('name'));

        // Labels are free: an unpaid seller's label stays public; a blocked seller's doesn't.
        $this->seller->seller->forceFill(['paid_until' => now()->subDay()])->save();
        $this->get('/listings/'.$this->listing->slug)->assertOk();
        $this->seller->seller->forceFill(['status' => 'blocked'])->save();
        $this->get('/listings/'.$this->listing->slug)->assertNotFound();
    }

    public function test_buyer_request_is_stored_and_sent_to_linked_staff_only(): void
    {
        Notification::fake();
        $this->seller->forceFill(['telegram_chat_id' => '555'])->save();
        $colleague = User::factory()->forSeller($this->seller->seller)->create(); // no Telegram

        app()->setLocale('ru');
        $this->fillForm()->call('submit')->assertHasNoErrors()->assertSet('sent', true);

        $quote = QuoteRequest::sole();
        $this->assertSame($this->seller->seller_id, $quote->seller_id);
        $this->assertSame(QuoteStatus::New, $quote->status);
        $this->assertSame('ru', $quote->locale);
        Notification::assertSentTo($this->seller, NewQuoteRequest::class);
        Notification::assertNotSentTo($colleague, NewQuoteRequest::class);
    }

    public function test_quantity_must_be_within_the_stock(): void
    {
        $this->fillForm()->set('quantity', 0)->call('submit')->assertHasErrors('quantity');
        $this->fillForm()->set('quantity', 101)->call('submit')->assertHasErrors('quantity');
        $this->assertSame(0, QuoteRequest::count());
    }

    public function test_honeypot_and_rate_limit_stop_spam(): void
    {
        $this->fillForm()->set('website', 'http://spam')->call('submit')->assertSet('sent', true);
        $this->assertSame(0, QuoteRequest::count());

        for ($i = 0; $i < QuoteRequestForm::MAX_PER_HOUR; $i++) {
            $this->fillForm()->call('submit')->assertHasNoErrors();
        }
        $this->fillForm()->call('submit')->assertHasErrors('quantity');
        $this->assertSame(QuoteRequestForm::MAX_PER_HOUR, QuoteRequest::count());
    }

    public function test_telegram_message_is_in_the_sellers_language(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $this->seller->forceFill(['telegram_chat_id' => '555', 'locale' => 'ru'])->save();

        $this->fillForm()->call('submit'); // queue is sync in tests

        Http::assertSent(function ($request) {
            $data = $request->data();

            return str_ends_with($request->url(), '/botTEST:TOKEN/sendMessage')
                && $data['chat_id'] === '555'
                && str_contains($data['text'], 'Новый запрос цены')
                && str_contains($data['text'], '+998 93 111 22 33')
                && $data['reply_markup']['inline_keyboard'][0][0]['callback_data'] === 'quote:status:'.QuoteRequest::sole()->id.':in_progress';
        });
    }

    public function test_blocked_bot_unlinks_the_chat(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Forbidden: bot was blocked by the user'], 403)]);
        $this->seller->forceFill(['telegram_chat_id' => '555'])->save();

        $this->fillForm()->call('submit');

        $this->assertNull($this->seller->fresh()->telegram_chat_id);
    }

    public function test_connect_telegram_with_start_link(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);

        $page = Livewire::actingAs($this->seller)->test(QuoteRequests::class)->call('connectTelegram');
        $link = $page->get('telegramLink');
        $this->assertStringStartsWith('https://t.me/labelstock_test_bot?start=', $link);
        $token = substr($link, strpos($link, '=') + 1);

        $this->webhook(['message' => ['chat' => ['id' => 777, 'type' => 'private'], 'text' => "/start {$token}"]])->assertOk();

        $this->assertSame('777', $this->seller->fresh()->telegram_chat_id);
        $this->assertNull($this->seller->fresh()->telegram_link_token); // one-time
        Http::assertSent(fn ($r) => str_contains($r->url(), 'sendMessage') && $r['chat_id'] === '777');
    }

    public function test_expired_or_unknown_link_does_not_connect(): void
    {
        Http::fake();
        $this->seller->forceFill(['telegram_link_token' => str_repeat('a', 40), 'telegram_link_expires_at' => now()->subMinute()])->save();

        $this->webhook(['message' => ['chat' => ['id' => 777, 'type' => 'private'], 'text' => '/start '.str_repeat('a', 40)]]);

        $this->assertNull($this->seller->fresh()->telegram_chat_id);
    }

    public function test_webhook_requires_the_secret(): void
    {
        $this->postJson('/telegram/webhook', ['message' => []])->assertForbidden();
        $this->postJson('/telegram/webhook', [], ['X-Telegram-Bot-Api-Secret-Token' => 'wrong'])->assertForbidden();
    }

    public function test_answered_button_only_works_for_the_sellers_own_requests(): void
    {
        Http::fake();
        Notification::fake();
        $this->fillForm()->call('submit');
        $quote = QuoteRequest::sole();

        $stranger = User::factory()->forSeller(Seller::factory()->create())->create();
        $stranger->forceFill(['telegram_chat_id' => '999'])->save();
        $this->webhook($this->buttonPress('999', $quote->id));
        $this->assertSame(QuoteStatus::New, $quote->fresh()->status);

        $this->seller->forceFill(['telegram_chat_id' => '555'])->save();
        $this->webhook($this->buttonPress('555', $quote->id));
        $this->assertSame(QuoteStatus::InProgress, $quote->fresh()->status); // older "answered" button
        $this->assertNotNull($quote->fresh()->answered_at);
    }

    public function test_seller_sees_only_own_requests_and_updates_status(): void
    {
        Notification::fake();
        $this->fillForm()->call('submit');
        $quote = QuoteRequest::sole();

        Livewire::actingAs($this->seller)->test(QuoteRequests::class)
            ->assertSee('Aziz')
            ->call('setStatus', $quote->id, 'cancelled');
        $this->assertSame(QuoteStatus::Cancelled, $quote->fresh()->status);

        $stranger = User::factory()->forSeller(Seller::factory()->create())->create();
        Livewire::actingAs($stranger)->test(QuoteRequests::class)->assertDontSee('Aziz');
        Livewire::actingAs($stranger)->test(QuoteRequests::class)->call('setStatus', $quote->id, 'agreed')->assertNotFound();
        $this->assertSame('cancelled', $quote->fresh()->status->value); // unchanged by the stranger
    }

    public function test_super_admin_cannot_open_seller_quotes(): void
    {
        $this->actingAs($this->super)->get('/admin/quotes')->assertForbidden();
    }

    public function test_open_leads_are_followed_up_every_five_days_until_final(): void
    {
        Http::fake();
        Notification::fake();
        $this->seller->forceFill(['telegram_chat_id' => '555'])->save();
        $this->fillForm()->call('submit');
        $quote = QuoteRequest::sole();

        $this->travel(4)->days();
        $this->artisan('leads:follow-up');
        Notification::assertNotSentTo($this->seller, LeadFollowUp::class);

        $this->travel(1)->days(); $this->travel(1)->minutes();
        $this->artisan('leads:follow-up');
        Notification::assertSentToTimes($this->seller, LeadFollowUp::class, 1);

        $this->artisan('leads:follow-up'); // not again the same day
        Notification::assertSentToTimes($this->seller, LeadFollowUp::class, 1);

        // The seller presses "In progress" in Telegram: the 5 days start over from the change.
        $this->webhook(['callback_query' => [
            'id' => 'cb2', 'data' => "quote:status:{$quote->id}:in_progress",
            'message' => ['message_id' => 11, 'chat' => ['id' => 555, 'type' => 'private']],
        ]])->assertOk();
        $this->assertSame(QuoteStatus::InProgress, $quote->fresh()->status);

        $this->travel(5)->days(); $this->travel(1)->minutes();
        $this->artisan('leads:follow-up');
        Notification::assertSentToTimes($this->seller, LeadFollowUp::class, 2);

        // Final status: no more follow-ups.
        Livewire::actingAs($this->seller)->test(QuoteRequests::class)->call('setStatus', $quote->id, 'agreed');
        $this->assertSame(QuoteStatus::Agreed, $quote->fresh()->status);
        $this->assertSame([], $quote->fresh()->statusButtons());
        $this->travel(30)->days();
        $this->artisan('leads:follow-up');
        Notification::assertSentToTimes($this->seller, LeadFollowUp::class, 2);
    }

    public function test_every_notification_names_where_the_request_came_from(): void
    {
        Notification::fake();
        $this->super->forceFill(['telegram_chat_id' => '111'])->save();
        $this->seller->forceFill(['telegram_chat_id' => '555'])->save();

        $this->fillForm()->call('submit');
        $web = QuoteRequest::sole();
        $this->assertSame(\App\Enums\QuoteSource::Website, $web->source);

        $botQuote = app(\App\Services\QuoteRequestService::class)->create($this->listing, [
            'buyer_name' => 'Bek', 'buyer_phone' => '+998901112233', 'quantity' => 10,
        ], 'ru', \App\Enums\QuoteSource::SellerBot, 'etiket_print_bot');

        app()->setLocale('en');
        Notification::assertSentTo($this->seller, NewQuoteRequest::class, function ($n) use ($botQuote) {
            return $n->quote->is($botQuote) && str_contains($n->toTelegram($this->seller)['text'], 'Telegram bot @etiket_print_bot');
        });
        Notification::assertSentTo($this->super, \App\Notifications\AdminAlert::class, function ($n) {
            return $n->event === 'quote_request' && str_contains($n->toTelegram($this->super)['text'], 'LabelStock website');
        });
    }

    private function webhook(array $update)
    {
        return $this->postJson('/telegram/webhook', ['update_id' => 1] + $update, ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret']);
    }

    private function buttonPress(string $chatId, int $quoteId): array
    {
        return ['callback_query' => [
            'id' => 'cb1', 'data' => "quote:answered:{$quoteId}",
            'message' => ['message_id' => 10, 'chat' => ['id' => (int) $chatId, 'type' => 'private']],
        ]];
    }
}
