<?php

namespace Tests\Feature\Storefront;

use App\Enums\QuoteSource;
use App\Livewire\Admin\Seller\CompanyProfile;
use App\Livewire\Storefront\QuoteRequestForm;
use App\Livewire\Telegram\Catalog as TelegramCatalog;
use App\Models\Listing;
use App\Models\QuoteRequest;
use App\Models\Seller;
use App\Services\ListingService;
use App\Support\TelegramWebAppData;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Feature\Admin\AdminTestCase;

/** Telegram web app: the LabelStock app, a seller's own app, signed web app data, connecting a seller's bot. */
class TelegramWebAppTest extends AdminTestCase
{
    private const SELLER_TOKEN = '123456789:AAHsellerOwnBotTokenForTests_abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.telegram.bot_token' => '987654321:AAHlabelStockMainBotToken_tests_xyz',
            'services.telegram.bot_username' => 'labelstock_test_bot',
        ]);
    }

    private function live(string $suffix, ?Seller $seller = null): Listing
    {
        $service = app(ListingService::class);
        $listing = $service->save($seller ?? $this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => $suffix, 'quantity' => 100, 'unit' => 'rolls',
            'price_on_request' => true,
        ], $this->labelValues());
        $service->approve($listing);

        return $listing->fresh();
    }

    private function initData(string $token, array $user = ['id' => 4242, 'first_name' => 'Aziz', 'username' => 'aziz_buyer'], ?int $authDate = null): string
    {
        return TelegramWebAppData::sign(['auth_date' => (string) ($authDate ?? time()), 'query_id' => 'Q1', 'user' => json_encode($user)], $token);
    }

    private function otherSeller(): Seller
    {
        return Seller::factory()->create();
    }

    public function test_labelstock_app_shows_every_seller_and_shop_app_only_one(): void
    {
        $mine = $this->live('Mine');
        $theirs = $this->live('Theirs', $this->otherSeller());

        $this->get(route('tg.home'))->assertOk()
            ->assertSee($mine->t('name'))->assertSee($theirs->t('name'))
            ->assertSee('telegram-web-app.js', false)
            ->assertSee('noindex,nofollow', false);

        $this->get(route('tg.shop', $this->seller->seller))->assertOk()
            ->assertSee($mine->t('name'))->assertDontSee($theirs->t('name'));

        // In a shop app another seller's listing doesn't open.
        $company = $this->seller->seller;
        $this->assertMatchesRegularExpression('/^[0-9a-z]{26}$/', $company->ulid);
        $this->assertSame(url('/tg/shop/'.$company->ulid), route('tg.shop', $company)); // the link carries the ulid, not the name
        // A link made with the company name (older bot menu buttons) moves to the ulid one.
        $this->get('/tg/shop/'.$company->slug.'?lang=ru')->assertRedirect(route('tg.shop', [$company, 'lang' => 'ru']));
        $this->get(route('tg.listing', ['slug' => $theirs->slug, 'shop' => $company->ulid]))->assertNotFound();
        $this->get(route('tg.listing', ['slug' => $mine->slug, 'shop' => $company->ulid]))->assertOk()->assertSee($mine->t('name'));
        $this->get(route('tg.listing', ['slug' => $theirs->slug]))->assertOk();
    }

    public function test_unverified_shop_is_not_found(): void
    {
        $pending = Seller::factory()->create(['status' => 'pending']);

        $this->get(route('tg.shop', $pending))->assertNotFound();
    }

    public function test_category_tabs_filter_the_catalog(): void
    {
        $label = $this->live('Tab');

        Livewire::test(TelegramCatalog::class)
            ->set('cat', $this->labels->slug)->assertSee($label->t('name'))
            ->set('cat', 'printers')->assertDontSee($label->t('name'));
    }

    public function test_signed_data_is_checked(): void
    {
        $token = config('services.telegram.bot_token');
        $data = $this->initData($token);

        $this->assertSame(4242, TelegramWebAppData::verify($data, $token)['id']);
        $this->assertNull(TelegramWebAppData::verify($data, self::SELLER_TOKEN));                // other bot
        $this->assertNull(TelegramWebAppData::verify(str_replace('Aziz', 'Bobur', $data), $token)); // tampered
        $this->assertNull(TelegramWebAppData::verify($this->initData($token, authDate: time() - 2 * 86400), $token)); // too old
    }

    public function test_request_from_labelstock_web_app_records_source_and_telegram_user(): void
    {
        $listing = $this->live('Q');

        Livewire::test(QuoteRequestForm::class, ['listing' => $listing])
            ->set('tgInitData', $this->initData(config('services.telegram.bot_token')))
            ->set('quantity', 5)->set('buyer_name', 'Aziz')->set('buyer_phone', '+998 93 111 22 33')
            ->call('submit')->assertSet('sent', true);

        $quote = QuoteRequest::sole();
        $this->assertSame(QuoteSource::LabelStockBot, $quote->source);
        $this->assertSame(4242, (int) $quote->buyer_telegram_id);
        $this->assertSame('aziz_buyer', $quote->buyer_telegram_username);
    }

    public function test_request_from_sellers_own_bot_is_marked_with_the_bot(): void
    {
        $seller = $this->seller->seller;
        $this->ownBot($seller, 's');
        $listing = $this->live('Shop');

        Livewire::test(QuoteRequestForm::class, ['listing' => $listing, 'shop' => $seller->ulid])
            ->set('tgInitData', $this->initData(self::SELLER_TOKEN))
            ->set('quantity', 5)->set('buyer_name', 'Aziz')->set('buyer_phone', '+998 93 111 22 33')
            ->call('submit')->assertSet('sent', true);

        $quote = QuoteRequest::sole();
        $this->assertSame(QuoteSource::SellerBot, $quote->source);
        $this->assertSame('etiket_shop_bot', $quote->source_ref);
    }

    public function test_forged_data_counts_as_website(): void
    {
        $listing = $this->live('Forged');

        Livewire::test(QuoteRequestForm::class, ['listing' => $listing])
            ->set('tgInitData', $this->initData('111:forged_token_not_ours'))
            ->set('quantity', 5)->set('buyer_name', 'X')->set('buyer_phone', '+998 93 111 22 33')
            ->call('submit');

        $quote = QuoteRequest::sole();
        $this->assertSame(QuoteSource::Website, $quote->source);
        $this->assertNull($quote->buyer_telegram_id);
    }

    public function test_verified_seller_connects_own_bot_and_token_is_encrypted(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['is_bot' => true, 'username' => 'etiket_shop_bot']])]);
        $this->actingAs($this->seller);

        Livewire::test(CompanyProfile::class)
            ->set('botToken', 'not a token')->call('connectBot')->assertHasErrors('botToken')
            ->set('botToken', self::SELLER_TOKEN)->call('connectBot')->assertHasNoErrors();

        $bot = $this->seller->seller->fresh()->bot;
        $this->assertSame('etiket_shop_bot', $bot->username);
        $this->assertSame(self::SELLER_TOKEN, $bot->token);
        $this->assertStringNotContainsString(self::SELLER_TOKEN, (string) \DB::table('telegram_bots')->where('id', $bot->id)->value('token'));
        $this->assertArrayNotHasKey('token', $bot->toArray());

        // Disconnecting keeps the row (its audience), forgets the token; reconnecting the same bot reuses it.
        Livewire::test(CompanyProfile::class)->call('disconnectBot');
        $this->assertNull($this->seller->seller->fresh()->bot);
        $this->assertNull($bot->fresh()->token);
        Livewire::test(CompanyProfile::class)->set('botToken', self::SELLER_TOKEN)->call('connectBot')->assertHasNoErrors();
        $this->assertSame($bot->id, $this->seller->seller->fresh()->bot->id);
        $this->assertSame(1, \App\Models\TelegramBot::where('kind', 'seller')->count());
    }

    public function test_main_bot_token_and_taken_bot_are_refused(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['is_bot' => true, 'username' => 'taken_bot']])]);
        $this->ownBot($this->otherSeller(), 'x', 'taken_bot', 'x');
        $this->actingAs($this->seller);

        Livewire::test(CompanyProfile::class)
            ->set('botToken', config('services.telegram.bot_token'))->call('connectBot')->assertHasErrors('botToken')
            ->set('botToken', self::SELLER_TOKEN)->call('connectBot')->assertHasErrors('botToken');

        $this->assertNull($this->seller->seller->fresh()->bot);
    }

    public function test_seller_bot_webhook_needs_its_secret_and_answers_with_the_catalog(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $seller = $this->seller->seller;
        $bot = $this->ownBot($seller, 'shop-secret');
        $update = ['message' => ['chat' => ['id' => 99, 'type' => 'private'], 'from' => ['id' => 99, 'first_name' => 'Ali', 'language_code' => 'ru'], 'text' => '/start qr-box']];

        $this->postJson(route('telegram.seller-webhook', $seller), $update, ['X-Telegram-Bot-Api-Secret-Token' => 'wrong'])->assertForbidden();
        $this->postJson(route('telegram.seller-webhook', $seller), $update, ['X-Telegram-Bot-Api-Secret-Token' => 'shop-secret'])->assertOk();

        Http::assertSent(fn ($r) => str_contains($r->url(), 'bot'.self::SELLER_TOKEN.'/sendMessage') && $r['chat_id'] === '99');

        // Counted in this seller's bot only, with the link it came from; blocking is recorded too.
        $member = \App\Models\TelegramBotUser::sole();
        $this->assertSame($bot->id, $member->telegram_bot_id);
        $this->assertSame('qr-box', $member->start_param);
        $this->assertNotNull($member->started_at);
        $this->assertSame('Ali', $member->user->first_name);
        $this->postJson(route('telegram.seller-webhook', $seller), ['my_chat_member' => ['chat' => ['id' => 99, 'type' => 'private'], 'from' => ['id' => 99],
            'new_chat_member' => ['status' => 'kicked']]], ['X-Telegram-Bot-Api-Secret-Token' => 'shop-secret'])->assertOk();
        $this->assertNotNull($member->fresh()->blocked_at);
        $this->assertSame(['users' => 1, 'reachable' => 0, 'active' => 1, 'new' => 1, 'blocked' => 1, 'app' => 0, 'requests' => 0], \App\Support\BotStats::forBot($bot));
    }

    private function ownBot(\App\Models\Seller $seller, string $secret, string $username = 'etiket_shop_bot', ?string $token = null): \App\Models\TelegramBot
    {
        return \App\Models\TelegramBot::create(['kind' => 'seller', 'seller_id' => $seller->id, 'username' => $username,
            'token' => $token ?? self::SELLER_TOKEN, 'secret' => $secret, 'connected_at' => now()]);
    }

    public function test_default_views_come_from_the_cache_and_changes_refresh_it(): void
    {
        $mine = $this->live('Cached');
        $company = $this->seller->seller;
        $this->ownBot($company, 's', 'etiket_shop_bot', '1:x');

        // Daily build: the LabelStock app and every seller bot, each language and tab.
        $this->artisan('telegram:catalog-cache')->assertSuccessful();
        app()->setLocale('uz');
        $snap = \App\Support\TelegramCatalogCache::remember(null, '', fn () => $this->fail('should be cached'));
        $this->assertContains($mine->id, $snap['ids']);
        $this->assertContains('labels', array_column($snap['tabs'], 'slug'));
        \App\Support\TelegramCatalogCache::remember($company->id, 'labels', fn () => $this->fail('shop tab should be cached'));

        $this->get(route('tg.home'))->assertOk()->assertSee($mine->t('name'));

        // An item changes: both apps go stale at once, so nobody sees the old view.
        $mine->update(['in_stock' => false, 'quantity' => 0]);
        $rebuilt = false;
        \App\Support\TelegramCatalogCache::remember(null, '', function () use (&$rebuilt) { $rebuilt = true; return ['ids' => [], 'tabs' => [], 'facets' => [], 'subcategories' => [], 'title' => '', 'total' => 0]; });
        $this->assertTrue($rebuilt);

        // The queued job rebuilds them in the background.
        (new \App\Jobs\RefreshTelegramCatalog($company->id))->handle();
        \App\Support\TelegramCatalogCache::remember($company->id, '', fn () => $this->fail('shop should be rebuilt'));
        $this->get(route('tg.shop', $company))->assertOk()->assertSee($mine->t('name'))->assertSee(__('Out of stock'));
    }

    public function test_the_job_is_queued_when_a_worker_runs(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        config(['queue.default' => 'database']);
        $listing = $this->live('Queued');
        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\RefreshTelegramCatalog::class, fn ($job) => $job->sellerId === $listing->seller_id);
    }

    public function test_shop_without_logo_shows_the_labelstock_mark(): void
    {
        $this->live('Logo');
        $company = $this->seller->seller;
        $this->get(route('tg.shop', $company))->assertOk()->assertSee('tg-head', false)->assertDontSee('tg-mono', false)->assertSee('<svg', false);
    }
}
