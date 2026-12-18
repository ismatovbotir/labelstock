<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Enums\QuoteStatus;
use App\Livewire\Storefront\QuoteRequestForm;
use App\Livewire\Telegram\SellerApp;
use App\Models\Listing;
use App\Models\QuoteRequest;
use App\Models\TelegramBuyer;
use App\Services\ListingService;
use App\Support\TelegramWebAppData;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Admin\AdminTestCase;

/** One bot for buyers and sellers: the web app knows who opened it; the bot registers buyers and opens the seller's Stock. */
class TelegramRolesTest extends AdminTestCase
{
    private const TOKEN = '987654321:AAHlabelStockMainBotToken_tests_xyz';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.telegram.bot_token' => self::TOKEN,
            'services.telegram.bot_username' => 'labelstock_test_bot',
            'services.telegram.webhook_secret' => 'hook-secret',
        ]);
    }

    private function initData(int $id = 4242): string
    {
        return TelegramWebAppData::sign(['auth_date' => (string) time(), 'query_id' => 'Q1',
            'user' => json_encode(['id' => $id, 'first_name' => 'Aziz', 'username' => 'aziz_tg'])], self::TOKEN);
    }

    private function live(): Listing
    {
        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => 'TG', 'quantity' => 100, 'unit' => 'rolls', 'price' => 30000,
        ], $this->labelValues());
        $service->approve($listing);

        return $listing->fresh();
    }

    private function webhook(array $update)
    {
        return $this->postJson('/telegram/webhook', ['update_id' => 1] + $update, ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret']);
    }

    private function sent(string $needle): bool
    {
        return Http::recorded()->contains(fn ($pair) => str_contains(urldecode((string) $pair[0]->body()), $needle)
            || str_contains(json_encode($pair[0]->data(), JSON_UNESCAPED_UNICODE), $needle));
    }

    public function test_the_app_learns_who_opened_it_from_signed_data(): void
    {
        $this->seller->forceFill(['telegram_chat_id' => '4242'])->save();

        $this->postJson(route('tg.session'), ['initData' => 'user=%7B%22id%22%3A4242%7D&hash=forged'])->assertStatus(422);
        $this->postJson(route('tg.session'), ['initData' => $this->initData()])->assertOk()->assertJson(['role' => 'seller', 'changed' => true]);
        $this->get(route('tg.home'))->assertOk()->assertSee(route('tg.seller'), false)->assertSeeText(__('My Stock'));
        $this->get(route('tg.seller'))->assertOk()->assertSee($this->seller->seller->name);

        // Unlinked: the session no longer opens the Stock.
        $this->seller->forceFill(['telegram_chat_id' => null])->save();
        $this->get(route('tg.seller'))->assertForbidden();
        $this->get(route('tg.home'))->assertOk()->assertDontSee(route('tg.seller'), false);
    }

    public function test_a_guest_cannot_open_the_sellers_pages(): void
    {
        $this->get(route('tg.seller'))->assertForbidden();
        $this->get(route('tg.requests'))->assertForbidden();
    }

    public function test_the_seller_extends_batches_switches_stock_and_moves_requests(): void
    {
        Notification::fake();
        $listing = $this->live();
        $until = $listing->active_until->copy();
        $quote = QuoteRequest::forceCreate(['listing_id' => $listing->id, 'seller_id' => $listing->seller_id, 'quantity' => 2, 'buyer_name' => 'Bobur',
            'buyer_phone' => '+998901112233', 'locale' => 'uz', 'status' => QuoteStatus::New, 'source' => 'website']);
        $this->seller->forceFill(['telegram_chat_id' => '4242'])->save();
        session(['tg_user' => ['id' => 4242, 'username' => null, 'name' => 'Aziz']]);

        Livewire::test(SellerApp::class)
            ->assertSee($listing->t('name'))->assertSee(__('Prolong'))
            ->call('prolong', $listing->id)->assertSee(__('Prolonged until :date', ['date' => $until->copy()->addMonth()->format('d.m.Y')]))
            ->call('toggleStock', $listing->id)
            ->set('tab', 'requests')->assertSee('Bobur')->assertSee('+998901112233')
            ->call('setStatus', $quote->id, 'agreed');

        $this->assertTrue($listing->fresh()->active_until->isSameDay($until->copy()->addMonth()));
        $this->assertFalse($listing->fresh()->in_stock);
        $this->assertSame(QuoteStatus::Agreed, $quote->fresh()->status);

        // Someone else's batch or request: not found.
        $foreign = Listing::forceCreate(['seller_id' => \App\Models\Seller::factory()->create()->id, 'category_id' => $this->labels->id,
            'name' => 'X', 'slug' => 'x-foreign', 'status' => 'approved', 'quantity' => 1, 'unit' => 'rolls', 'price' => 1, 'currency' => 'UZS']);
        Livewire::test(SellerApp::class)->call('toggleStock', $foreign->id)->assertNotFound();
    }

    public function test_the_seller_adds_items_for_review(): void
    {
        Notification::fake();
        $this->seller->forceFill(['telegram_chat_id' => '4242'])->save();
        session(['tg_user' => ['id' => 4242, 'username' => null, 'name' => 'Aziz']]);
        $a = fn (string $code) => $this->labels->attributes->firstWhere('code', $code);
        $opt = fn (string $code, string $en) => (string) $a($code)->options->first(fn ($o) => str_starts_with($o->t('value', 'en'), $en))->id;
        $line = ['category' => (string) $this->labels->id,
            'values' => [$a('size')->id => ['w' => '100', 'h' => '150'], $a('core')->id => (string) $a('core')->options[2]->id,
                $a('material')->id => (string) $a('material')->options[0]->id, $a('label_color')->id => $opt('label_color', 'White'),
                $a('adhesive')->id => $opt('adhesive', 'Permanent'), $a('liner')->id => $opt('liner', 'Glassine'), $a('winding')->id => $opt('winding', 'Outside')],
            'quantity' => '40', 'unit' => 'rolls', 'per_roll' => '', 'per_box' => '', 'price' => '800000', 'note' => ''];
        $before = Listing::count();

        Livewire::test(SellerApp::class)->set('tab', 'add')
            ->call('save')->assertHasErrors('lines')
            ->set('lines', [$line])->call('save')->assertHasNoErrors()->assertSet('tab', 'batches')
            ->assertSee(__('Added. The new items are sent for review.'));

        $this->assertSame($before + 1, Listing::count());
        $this->assertSame('pending', Listing::latest('id')->first()->status->value);
    }

    public function test_a_buyer_registers_in_the_bot_and_requests_in_one_tap(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $from = ['id' => 777, 'first_name' => 'Dilshod', 'username' => 'dil', 'language_code' => 'ru'];

        // New in the bot: buying or selling?
        $this->webhook(['message' => ['chat' => ['id' => 777, 'type' => 'private'], 'from' => $from, 'text' => '/start']])->assertOk();
        $this->assertTrue($this->sent('role:buyer'));
        $this->webhook(['callback_query' => ['id' => 'c1', 'from' => $from, 'data' => 'role:buyer', 'message' => ['message_id' => 5, 'chat' => ['id' => 777]]]])->assertOk();
        $this->assertTrue($this->sent('request_contact'));

        // Shares their own phone: registered.
        $this->webhook(['message' => ['chat' => ['id' => 777, 'type' => 'private'], 'from' => $from,
            'contact' => ['user_id' => 777, 'phone_number' => '998 90 555 66 77', 'first_name' => 'Dilshod', 'last_name' => 'K']]])->assertOk();
        $buyer = TelegramBuyer::sole();
        $this->assertSame([777, '+998905556677', 'Dilshod K', 'ru'], [$buyer->telegram_id, $buyer->phone, $buyer->name, $buyer->locale]);

        // In the app the request form is filled in; the request lands in "My requests".
        $listing = $this->live();
        session(['tg_user' => ['id' => 777, 'username' => 'dil', 'name' => 'Dilshod']]);
        Livewire::test(QuoteRequestForm::class, ['listing' => $listing])
            ->assertSet('buyer_name', 'Dilshod K')->assertSet('buyer_phone', '+998905556677')
            ->set('quantity', 3)->call('submit')->assertHasNoErrors()->assertSet('sent', true);
        $this->assertSame(777, (int) QuoteRequest::sole()->buyer_telegram_id);
        $this->get(route('tg.requests'))->assertOk()->assertSee($listing->t('name'))->assertSee(QuoteStatus::New->label());

        // /start again: welcome back, no role question.
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 2]])]);
        $this->webhook(['message' => ['chat' => ['id' => 777, 'type' => 'private'], 'from' => $from, 'text' => '/start']])->assertOk();
        $this->assertFalse($this->sent('role:buyer'));
        $this->assertTrue($this->sent('Dilshod K'));
    }

    public function test_a_linked_seller_gets_their_stock_on_start(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $this->seller->forceFill(['telegram_chat_id' => '4242'])->save();
        $this->webhook(['message' => ['chat' => ['id' => 4242, 'type' => 'private'], 'from' => ['id' => 4242], 'text' => '/start']])->assertOk();
        $this->assertTrue($this->sent($this->seller->seller->name));
        $this->assertFalse($this->sent('role:buyer'));
    }

    public function test_someone_who_sells_is_not_registered_as_a_buyer(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $from = ['id' => 888, 'first_name' => 'S'];
        $this->webhook(['callback_query' => ['id' => 'c1', 'from' => $from, 'data' => 'role:seller', 'message' => ['message_id' => 5, 'chat' => ['id' => 888]]]]);
        $this->webhook(['message' => ['chat' => ['id' => 888, 'type' => 'private'], 'from' => $from,
            'contact' => ['user_id' => 888, 'phone_number' => '998900000000', 'first_name' => 'S']]]);
        $this->assertSame(0, TelegramBuyer::count());
    }
}
