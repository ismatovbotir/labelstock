<?php

declare(strict_types=1);

namespace Tests\Feature\Telegram;

use App\Models\Seller;
use App\Notifications\AdminAlert;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Admin\AdminTestCase;

/** A new company's alert in Telegram shows its details and a "Confirm" button that verifies it from the bot. */
class VerifySellerInBotTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telegram.bot_token' => '987654321:AAHlabelStockMainBotToken_tests_xyz', 'services.telegram.admin_ids' => ['700', '701']]);
    }

    private function newSeller(array $attrs = []): Seller
    {
        Notification::fake();

        return Seller::factory()->create($attrs + ['status' => 'pending', 'name' => 'Yangi Etiket MCHJ', 'inn' => '305111222',
            'mobile_phone' => '+998901112233', 'address' => 'Chilonzor 9', 'about' => 'We print thermal labels.', 'vat_payer' => null]);
    }

    private function press(string $data, int $from = 700)
    {
        return $this->postJson(\App\Support\TelegramWebhook::path(), ['update_id' => 1, 'callback_query' => ['id' => 'cb', 'from' => ['id' => $from, 'first_name' => 'Botir'],
            'data' => $data, 'message' => ['message_id' => 12, 'chat' => ['id' => $from]]]],
            ['X-Telegram-Bot-Api-Secret-Token' => \App\Support\TelegramWebhook::key()]);
    }

    public function test_the_alert_shows_the_company_and_confirm_buttons(): void
    {
        $seller = $this->newSeller();
        Notification::assertSentOnDemand(AdminAlert::class, function (AdminAlert $n) use ($seller) {
            $msg = $n->toTelegram(new \stdClass);
            $data = collect($msg['buttons'])->flatten(1)->pluck('callback_data');

            return $n->sellerId === $seller->id
                && str_contains($msg['text'], '305111222') && str_contains($msg['text'], '+998901112233') && str_contains($msg['text'], 'We print thermal labels.')
                && $data->contains("seller:verify:{$seller->id}:yes") && $data->contains("seller:verify:{$seller->id}:no");
        });

        // VAT known from the register: one button. Already verified by hippo.uz before the alert went out: none.
        $seller->forceFill(['vat_payer' => true])->save();
        $this->assertSame(["seller:verify:{$seller->id}:keep"], collect(\App\Support\SellerCard::buttons($seller))->flatten(1)->pluck('callback_data')->all());
        $seller->forceFill(['status' => 'verified'])->save();
        $this->assertSame([], \App\Support\SellerCard::buttons($seller));
    }

    public function test_an_admin_confirms_the_company_from_the_bot(): void
    {
        $seller = $this->newSeller();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);

        $this->press("seller:verify:{$seller->id}:no")->assertOk();

        $seller->refresh();
        $this->assertSame('verified', $seller->status);
        $this->assertFalse($seller->vat_payer);
        $this->assertNotNull($seller->verified_at);
        $this->assertSame('Telegram: Botir', $seller->verification_note);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/editMessageText') && str_contains($r['text'], 'Botir') && $r['reply_markup'] === ['inline_keyboard' => []]);
        // The admin who pressed Accept (700, from .env) isn't told about their own action; another admin is.
        Notification::assertSentOnDemand(AdminAlert::class, fn (AdminAlert $n, $ch, $to) => $n->event === 'seller_verified' && $to->routes['telegram'] === '701');

        Notification::assertSentOnDemandTimes(AdminAlert::class, 3); // pending → 700 and 701, verified → 701 only

        // A second press changes nothing.
        $this->press("seller:verify:{$seller->id}:yes")->assertOk();
        $this->assertFalse($seller->fresh()->vat_payer);
    }

    public function test_a_linked_super_admin_is_recorded_as_the_verifier(): void
    {
        $seller = $this->newSeller(['vat_payer' => true]);
        $this->super->forceFill(['telegram_chat_id' => '800'])->save();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);

        $this->press("seller:verify:{$seller->id}:keep", 800)->assertOk();

        $this->assertSame($this->super->id, $seller->fresh()->verified_by);
        $this->assertTrue($seller->fresh()->vat_payer);
    }

    public function test_others_cannot_confirm(): void
    {
        $seller = $this->newSeller();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);

        $this->press("seller:verify:{$seller->id}:yes", 999)->assertOk();

        $this->assertSame('pending', $seller->fresh()->status);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/answerCallbackQuery'));
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/editMessageText'));
    }

    public function test_the_seller_hears_that_the_company_is_verified(): void
    {
        $seller = $this->newSeller(['vat_payer' => true]);
        $linked = \App\Models\User::factory()->forSeller($seller)->create(['telegram_chat_id' => '4242', 'locale' => 'ru']);
        $unlinked = \App\Models\User::factory()->forSeller($seller)->create();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);

        $this->press("seller:verify:{$seller->id}:keep")->assertOk();

        Notification::assertSentTo($linked, \App\Notifications\SellerVerified::class, function ($n) use ($linked) {
            app()->setLocale('ru');
            $text = $n->toTelegram($linked)['text'];

            return str_contains($text, 'Yangi Etiket MCHJ') && str_contains($text, 'Плательщик НДС');
        });
        Notification::assertNotSentTo($unlinked, \App\Notifications\SellerVerified::class);

        // Pressed again: nothing more.
        $this->press("seller:verify:{$seller->id}:keep")->assertOk();
        Notification::assertSentToTimes($linked, \App\Notifications\SellerVerified::class, 1);
    }

    public function test_the_bot_speaks_the_language_picked_in_the_bot(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        // Admin 700 (from .env) picked Russian in the bot.
        $this->postJson(\App\Support\TelegramWebhook::path(), ['update_id' => 1, 'callback_query' => ['id' => 'l', 'from' => ['id' => 700],
            'data' => 'lang:ru', 'message' => ['message_id' => 1, 'chat' => ['id' => 700]]]], ['X-Telegram-Bot-Api-Secret-Token' => \App\Support\TelegramWebhook::key()]);

        $seller = Seller::factory()->create(['status' => 'pending', 'name' => 'Til MCHJ', 'vat_payer' => true]);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/sendMessage') && $r['chat_id'] === '700'
            && str_contains($r['text'], 'Til MCHJ') && str_contains(json_encode($r['reply_markup'], JSON_UNESCAPED_UNICODE), 'Принять'));

        // The seller's site language is English, but in the bot they picked Uzbek: the bot writes Uzbek.
        $login = \App\Models\User::factory()->forSeller($seller)->create(['telegram_chat_id' => '4343', 'locale' => 'en']);
        \App\Models\TelegramUser::create(['telegram_id' => 4343, 'locale' => 'uz']);
        $this->press("seller:verify:{$seller->id}:keep")->assertOk();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/sendMessage') && $r['chat_id'] === '4343' && str_contains($r['text'], 'Kompaniyangiz tasdiqlandi'));
    }
}
