<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Super\TelegramBot;
use App\Models\Seller;
use App\Models\User;
use App\Notifications\TelegramAnnouncement;
use App\Services\Telegram\BotProfile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

class TelegramBotAdminTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.telegram.bot_token' => 'TEST:TOKEN',
            'services.telegram.bot_username' => 'labelstock_test_bot',
        ]);
    }

    private function fakeTelegram(): void
    {
        Http::fake([
            '*/getMe' => Http::response(['ok' => true, 'result' => ['id' => 1, 'first_name' => 'LabelStock', 'username' => 'labelstock_test_bot']]),
            '*/getWebhookInfo' => Http::response(['ok' => true, 'result' => ['url' => 'https://labelstock.uz/telegram/webhook', 'pending_update_count' => 0]]),
            '*' => Http::response(['ok' => true, 'result' => true]),
        ]);
    }

    public function test_only_super_admin_opens_the_page(): void
    {
        $this->fakeTelegram();
        $this->actingAs($this->seller)->get('/admin/telegram')->assertForbidden();
        $this->actingAs($this->super)->withSession(['locale' => 'en'])->get('/admin/telegram')->assertOk()->assertSee('Telegram bot');
    }

    public function test_status_shows_bot_and_webhook(): void
    {
        $this->fakeTelegram();

        Livewire::actingAs($this->super)->test(TelegramBot::class)
            ->call('loadStatus')
            ->assertSet('bot.username', 'labelstock_test_bot')
            ->assertSee('https://labelstock.uz/telegram/webhook');
    }

    public function test_telegram_errors_are_shown_not_thrown(): void
    {
        Http::fake(['*' => Http::response(['ok' => false, 'description' => 'Unauthorized'], 401)]);

        Livewire::actingAs($this->super)->test(TelegramBot::class)
            ->call('loadStatus')
            ->assertHasErrors('telegram')
            ->assertSee('Unauthorized');
    }

    public function test_set_webhook_uses_https_and_a_unique_address(): void
    {
        $this->fakeTelegram();

        Livewire::actingAs($this->super)->test(TelegramBot::class)
            ->set('webhookUrl', 'http://insecure.test')->call('setWebhook')->assertHasErrors('webhookUrl')
            ->set('webhookUrl', 'https://labelstock.uz/')->call('setWebhook')->assertHasNoErrors();

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/setWebhook')
            && $r['url'] === 'https://labelstock.uz/telegram/webhook/'.\App\Support\TelegramWebhook::key()
            && $r['secret_token'] === \App\Support\TelegramWebhook::key());

        // The key comes from the bot token: another token, another address; old addresses and wrong headers are refused.
        $key = \App\Support\TelegramWebhook::key();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{40}$/', $key);
        $this->postJson('/telegram/webhook/'.$key, [], ['X-Telegram-Bot-Api-Secret-Token' => 'wrong'])->assertForbidden();
        $this->postJson('/telegram/webhook/'.str_repeat('0', 40), [], ['X-Telegram-Bot-Api-Secret-Token' => $key])->assertForbidden();
        $this->postJson('/telegram/webhook', [])->assertNotFound();
        config(['services.telegram.bot_token' => '999:OTHER']);
        $this->assertNotSame($key, \App\Support\TelegramWebhook::key());
    }

    public function test_profile_texts_are_saved_and_published_per_language(): void
    {
        $this->fakeTelegram();

        Livewire::actingAs($this->super)->test(TelegramBot::class)
            ->set('description.uz', 'Sotuvchilar uchun bot')
            ->set('description.ru', 'Бот для продавцов')
            ->set('shortDescription.uz', 'Narx so\'rovlari')
            ->call('saveProfile')->assertHasNoErrors();

        $this->assertSame('Бот для продавцов', app(BotProfile::class)->texts()['description']['ru']);

        // Russian gets its own text; Chinese falls back to Uzbek; commands in every language + default.
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/setMyDescription') && ($r['language_code'] ?? null) === 'ru' && $r['description'] === 'Бот для продавцов');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/setMyDescription') && ($r['language_code'] ?? null) === 'zh' && $r['description'] === 'Sotuvchilar uchun bot');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/setMyCommands') && ! isset($r['language_code']) && $r['commands'][0]['command'] === 'start');
        Http::assertSentCount(15); // (default + 4 languages) × 3 calls
    }

    public function test_short_description_is_limited_to_120_chars(): void
    {
        Livewire::actingAs($this->super)->test(TelegramBot::class)
            ->set('shortDescription.en', str_repeat('x', 121))
            ->call('saveProfile')->assertHasErrors('shortDescription.en');
    }

    public function test_announcement_goes_to_the_chosen_audience(): void
    {
        Notification::fake();
        $this->seller->forceFill(['telegram_chat_id' => '1'])->save();
        $this->seller->seller->startTrial();                                                // paid (free period)
        $lapsed = User::factory()->forSeller(Seller::factory()->create())->create();
        $lapsed->seller->forceFill(['paid_until' => now()->subDay()])->save();
        $lapsed->forceFill(['telegram_chat_id' => '2'])->save();                           // unpaid
        User::factory()->forSeller(Seller::factory()->create())->create();                 // no Telegram
        $this->super->forceFill(['telegram_chat_id' => '3'])->save();                      // admin

        Livewire::actingAs($this->super)->test(TelegramBot::class)
            ->set('audience', 'paid')->set('announcement', 'Yangi qoidalar')->call('sendAnnouncement')->assertHasNoErrors();
        Notification::assertSentTo($this->seller, TelegramAnnouncement::class);
        Notification::assertNotSentTo([$lapsed, $this->super], TelegramAnnouncement::class);

        // Buyers / everyone: people who started the LabelStock bot and haven't blocked it.
        $bot = \App\Models\TelegramBot::main();
        $buyer = \App\Services\Telegram\TelegramAudience::message($bot, ['id' => 501, 'first_name' => 'B'])->user;
        $buyer->forceFill(['registered_at' => now()])->save();
        $visitor = \App\Services\Telegram\TelegramAudience::message($bot, ['id' => 502, 'first_name' => 'V'])->user;
        $gone = \App\Services\Telegram\TelegramAudience::message($bot, ['id' => 503, 'first_name' => 'G'])->user;
        \App\Services\Telegram\TelegramAudience::blocked($bot, 503);
        $appOnly = \App\Services\Telegram\TelegramAudience::appOpened($bot, ['id' => 504])->user;   // never wrote: unreachable

        Livewire::actingAs($this->super)->test(TelegramBot::class)
            ->set('audience', 'buyers')->set('announcement', 'Yangi partiyalar')->call('sendAnnouncement');
        Notification::assertSentTo($buyer, TelegramAnnouncement::class);
        Notification::assertNotSentTo([$visitor, $gone, $appOnly], TelegramAnnouncement::class);

        Livewire::actingAs($this->super)->test(TelegramBot::class)
            ->set('audience', 'all')->set('announcement', 'Texnik ishlar')->call('sendAnnouncement');
        Notification::assertSentTo($visitor, TelegramAnnouncement::class);
        Notification::assertNotSentTo([$gone, $appOnly], TelegramAnnouncement::class);
        $this->actingAs($this->super)->get(route('admin.telegram'))->assertOk()->assertSee(trans('Bots and their users', [], 'uz'));
    }

    public function test_admin_can_disconnect_a_user_and_send_a_test_to_the_admin_ids(): void
    {
        $this->fakeTelegram();
        config(['services.telegram.admin_ids' => ['3']]);
        $this->seller->forceFill(['telegram_chat_id' => '1', 'telegram_linked_at' => now()])->save();

        Livewire::actingAs($this->super)->test(TelegramBot::class)
            ->call('disconnect', $this->seller->id)
            ->call('sendTest');

        $this->assertNull($this->seller->fresh()->telegram_chat_id);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/sendMessage') && $r['chat_id'] === '3');
    }

    public function test_help_command_replies(): void
    {
        $this->fakeTelegram();
        $this->postJson(\App\Support\TelegramWebhook::path(), ['message' => ['chat' => ['id' => 42, 'type' => 'private'], 'text' => '/help']],
            ['X-Telegram-Bot-Api-Secret-Token' => \App\Support\TelegramWebhook::key()])->assertOk();

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/sendMessage') && $r['chat_id'] === '42');
    }
}
