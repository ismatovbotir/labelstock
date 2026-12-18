<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Enums\QuoteStatus;
use App\Livewire\Storefront\QuoteRequestForm;
use App\Livewire\Telegram\SellerApp;
use App\Models\Listing;
use App\Models\QuoteRequest;
use App\Models\TelegramUser;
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
        return $this->postJson(\App\Support\TelegramWebhook::path(), ['update_id' => 1] + $update, ['X-Telegram-Bot-Api-Secret-Token' => \App\Support\TelegramWebhook::key()]);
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

        // New in the bot: first the language, then the mobile number.
        $this->webhook(['message' => ['chat' => ['id' => 777, 'type' => 'private'], 'from' => $from, 'text' => '/start']])->assertOk();
        $this->assertTrue($this->sent('lang:uz'));
        $this->assertFalse($this->sent('request_contact'));
        $this->webhook(['callback_query' => ['id' => 'c1', 'from' => $from, 'data' => 'lang:ru', 'message' => ['message_id' => 5, 'chat' => ['id' => 777]]]])->assertOk();
        $this->assertTrue($this->sent('request_contact'));

        // Shares their own phone: registered.
        $this->webhook(['message' => ['chat' => ['id' => 777, 'type' => 'private'], 'from' => $from,
            'contact' => ['user_id' => 777, 'phone_number' => '998 90 555 66 77', 'first_name' => 'Dilshod', 'last_name' => 'K']]])->assertOk();
        $buyer = TelegramUser::buyers()->sole();
        $this->assertSame([777, '+998905556677', 'Dilshod K', 'ru'], [$buyer->telegram_id, $buyer->phone, $buyer->name, $buyer->locale]);

        // In the app the request form is filled in; the request lands in "My requests".
        $listing = $this->live();
        session(['tg_user' => ['id' => 777, 'username' => 'dil', 'name' => 'Dilshod']]);
        Livewire::test(QuoteRequestForm::class, ['listing' => $listing])
            ->assertSet('buyer_name', 'Dilshod K')->assertSet('buyer_phone', '+998905556677')
            ->set('quantity', 3)->call('submit')->assertHasNoErrors()->assertSet('sent', true);
        $this->assertSame(777, (int) QuoteRequest::sole()->buyer_telegram_id);
        $this->get(route('tg.requests'))->assertOk()->assertSee($listing->t('name'))->assertSee(QuoteStatus::New->label());

        // /start again: welcome back, no language question.
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 2]])]);
        $this->webhook(['message' => ['chat' => ['id' => 777, 'type' => 'private'], 'from' => $from, 'text' => '/start']])->assertOk();
        $this->assertFalse($this->sent('lang:uz'));
        $this->assertTrue($this->sent('Dilshod K'));
    }

    public function test_a_linked_seller_gets_their_stock_on_start(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $this->seller->forceFill(['telegram_chat_id' => '4242'])->save();
        $this->webhook(['message' => ['chat' => ['id' => 4242, 'type' => 'private'], 'from' => ['id' => 4242], 'text' => '/start']])->assertOk();
        $this->assertTrue($this->sent($this->seller->seller->name));
        $this->assertFalse($this->sent('lang:uz'));
    }

    public function test_a_company_phone_links_the_seller_instead_of_registering_a_buyer(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $this->seller->seller->forceFill(['mobile_phone' => '+998901234567'])->save();
        $from = ['id' => 888, 'first_name' => 'S'];
        $this->webhook(['message' => ['chat' => ['id' => 888, 'type' => 'private'], 'from' => $from, 'text' => '/start']]);
        $this->webhook(['callback_query' => ['id' => 'c1', 'from' => $from, 'data' => 'lang:uz', 'message' => ['message_id' => 5, 'chat' => ['id' => 888]]]]);
        $this->webhook(['message' => ['chat' => ['id' => 888, 'type' => 'private'], 'from' => $from,
            'contact' => ['user_id' => 888, 'phone_number' => '998901234567', 'first_name' => 'S']]]);

        $this->assertSame('888', $this->seller->fresh()->telegram_chat_id);
        $this->assertSame('uz', $this->seller->fresh()->locale);
        $this->assertSame(0, TelegramUser::buyers()->count());
    }

    public function test_an_admin_is_recognised_by_their_telegram_id(): void
    {
        config(['services.telegram.admin_ids' => ['4100']]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $this->webhook(['message' => ['chat' => ['id' => 4100, 'type' => 'private'], 'from' => ['id' => 4100, 'first_name' => 'A'], 'text' => '/start']])->assertOk();
        $this->assertTrue($this->sent('LabelStock admin'));
        $this->assertFalse($this->sent('lang:uz'));                    // not asked to register
    }

    public function test_photos_files_and_voice_are_forwarded_to_the_admins(): void
    {
        config(['services.telegram.admin_ids' => ['4100', '4200']]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        TelegramUser::create(['registered_at' => now(), 'telegram_id' => 901, 'name' => 'Dilshod K', 'phone' => '+998905556677', 'locale' => 'ru']);
        $this->webhook(['message' => ['message_id' => 33, 'chat' => ['id' => 901, 'type' => 'private'], 'from' => ['id' => 901, 'first_name' => 'Dilshod', 'username' => 'dil'],
            'photo' => [['file_id' => 'abc', 'width' => 90, 'height' => 90]], 'caption' => 'вот такие']])->assertOk();

        $forwards = Http::recorded()->filter(fn ($p) => str_ends_with($p[0]->url(), '/forwardMessage'))->map(fn ($p) => $p[0]->data())->values();
        $this->assertSame(['4100', '4200'], $forwards->pluck('chat_id')->all());
        $this->assertSame([901, 33], [(int) $forwards[0]['from_chat_id'], $forwards[0]['message_id']]);
        $this->assertTrue($this->sent('Dilshod K'));                   // who sent it, before the forward
        $this->assertTrue($this->sent('+998905556677'));

        // An admin's own photo isn't bounced back to the admins.
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 2]])]);
        $this->webhook(['message' => ['message_id' => 34, 'chat' => ['id' => 4100, 'type' => 'private'], 'from' => ['id' => 4100], 'photo' => [['file_id' => 'x']]]]);
        $this->assertFalse(Http::recorded()->contains(fn ($p) => str_ends_with($p[0]->url(), '/forwardMessage')));
    }

    public function test_an_admin_replies_from_the_bot_and_the_person_answers_back(): void
    {
        config(['services.telegram.admin_ids' => ['4100']]);
        TelegramUser::create(['registered_at' => now(), 'telegram_id' => 901, 'name' => 'Dilshod K', 'phone' => '+998905556677', 'locale' => 'ru']);
        // One fake for the whole test (a later Http::fake would not replace it); the team's answer gets id 777.
        $calls = 0;
        $answerId = null;
        Http::fake(['api.telegram.org/*' => function ($request) use (&$calls, &$answerId) {
            $id = 100 + ++$calls;
            if (str_contains((string) ($request->data()['text'] ?? ''), 'Пришлите')) {
                $id = $answerId = 777;
            }

            return Http::response(['ok' => true, 'result' => ['message_id' => $id]]);
        }]);

        // The person sends a photo: the admin gets the "who" line (#101) and the forward (#102).
        $this->webhook(['message' => ['message_id' => 33, 'chat' => ['id' => 901, 'type' => 'private'], 'from' => ['id' => 901], 'photo' => [['file_id' => 'abc']]]]);

        // The admin replies to the forwarded photo with text: it reaches the person, signed by the team, in their language.
        $this->webhook(['message' => ['message_id' => 50, 'chat' => ['id' => 4100, 'type' => 'private'], 'from' => ['id' => 4100],
            'text' => 'Пришлите размер, пожалуйста', 'reply_to_message' => ['message_id' => 102]]])->assertOk();
        $toUser = Http::recorded()->map(fn ($p) => $p[0]->data())->first(fn ($d) => ($d['chat_id'] ?? '') === '901' && str_contains($d['text'] ?? '', 'Пришлите'));
        $this->assertStringContainsString('Пришлите размер', $toUser['text']);
        $this->assertStringContainsString(trans('LabelStock team', [], 'ru'), $toUser['text']);
        $this->assertTrue($this->sent('Dilshod K'));                     // "✓ Sent to Dilshod K" for the admin
        $this->assertNotNull($answerId);

        // A photo reply is copied as it is.
        $this->webhook(['message' => ['message_id' => 51, 'chat' => ['id' => 4100, 'type' => 'private'], 'from' => ['id' => 4100],
            'photo' => [['file_id' => 'p']], 'reply_to_message' => ['message_id' => 101]]])->assertOk();
        $this->assertTrue(Http::recorded()->contains(fn ($p) => str_ends_with($p[0]->url(), '/copyMessage') && $p[0]->data()['chat_id'] === '901'));

        // The person replies to the team's answer with text: it goes to the admins, not to the AI.
        $this->webhook(['message' => ['message_id' => 34, 'chat' => ['id' => 901, 'type' => 'private'], 'from' => ['id' => 901],
            'text' => '58x40, 3000 рулонов', 'reply_to_message' => ['message_id' => $answerId]]])->assertOk();
        $this->assertTrue(Http::recorded()->contains(fn ($p) => str_ends_with($p[0]->url(), '/forwardMessage') && $p[0]->data()['chat_id'] === '4100'));
        $this->assertSame(0, \App\Models\BotQuestion::count());
    }
}
