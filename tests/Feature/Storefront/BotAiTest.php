<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Contracts\BotAssistant;
use App\Enums\QuoteStatus;
use App\Livewire\Admin\Super\BotAi;
use App\Models\BotQuestion;
use App\Models\Listing;
use App\Models\QuoteRequest;
use App\Models\Setting;
use App\Models\TelegramUser;
use App\Notifications\QuoteStatusForBuyer;
use App\Services\Bot\BotAnswer;
use App\Services\Bot\BotConversation;
use App\Services\ListingService;
use App\Support\BotKnowledge;
use App\Support\BotStockSearch;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Admin\AdminTestCase;

/** Free-text messages to the LabelStock bot are answered by the AI from LabelStock's knowledge (2026-12-18). */
class BotAiTest extends AdminTestCase
{
    /** @var list<array{question: string, history: array, locale: string, role: string}> */
    private array $asked = [];

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.telegram.bot_token' => '123:TEST',
            'labelstock.ai.per_chat_per_day' => 2,
        ]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $test = $this;
        $this->app->instance(BotAssistant::class, new class($test) implements BotAssistant
        {
            public function __construct(private $test) {}

            public function answer(string $question, array $history, string $locale, string $role): BotAnswer
            {
                $this->test->record(compact('question', 'history', 'locale', 'role'));

                return str_contains($question, 'boom')
                    ? new BotAnswer(null, error: 'api: overloaded')
                    : new BotAnswer('Answer <b>to</b>: '.$question, ['58x40'], 900, 80, 700);
            }
        });
    }

    public function record(array $call): void
    {
        $this->asked[] = $call;
    }

    private function say(string $text, int $chat = 555, string $lang = 'ru')
    {
        return $this->postJson(\App\Support\TelegramWebhook::path(), ['update_id' => 1, 'message' => [
            'chat' => ['id' => $chat, 'type' => 'private'], 'from' => ['id' => $chat, 'language_code' => $lang], 'text' => $text,
        ]], ['X-Telegram-Bot-Api-Secret-Token' => \App\Support\TelegramWebhook::key()])->assertOk();
    }

    private function sentText(): string
    {
        return Http::recorded()->filter(fn ($p) => str_ends_with($p[0]->url(), '/sendMessage'))
            ->map(fn ($p) => $p[0]->data()['text'])->implode("\n");
    }

    public function test_a_question_is_answered_logged_and_remembered_for_the_next_one(): void
    {
        $this->say('Есть этикетки 58x40?');
        $this->assertCount(1, $this->asked);
        $this->assertSame('ru', $this->asked[0]['locale']);
        $this->assertSame('guest', $this->asked[0]['role']);
        // Sent escaped: the AI's text can never inject Telegram HTML.
        $this->assertStringContainsString('Answer &lt;b&gt;to&lt;/b&gt;: Есть этикетки 58x40?', $this->sentText());

        // Counted in the LabelStock bot's audience: it may write to this person now.
        $member = \App\Models\TelegramBotUser::sole();
        $this->assertSame(\App\Models\TelegramBot::main()->id, $member->telegram_bot_id);
        $this->assertSame(555, $member->user->telegram_id);
        $this->assertNotNull($member->started_at);

        $row = BotQuestion::sole();
        $this->assertSame('answered', $row->status);
        $this->assertSame(['58x40'], $row->searches);
        $this->assertSame(700, $row->cached_tokens);

        $this->say('А 76 мм?');
        $this->assertCount(2, $this->asked[1]['history']);              // the first question and its answer
        $this->assertSame('user', $this->asked[1]['history'][0]['role']);
    }

    public function test_commands_never_reach_the_ai_and_buyers_and_sellers_are_known(): void
    {
        $this->say('/help');
        $this->assertSame([], $this->asked);

        TelegramUser::create(['registered_at' => now(), 'telegram_id' => 556, 'name' => 'B', 'phone' => '+998901112233', 'locale' => 'uz']);
        $this->say('salom', 556, 'ru');
        $this->assertSame('buyer', $this->asked[0]['role']);
        $this->assertSame('uz', $this->asked[0]['locale']);              // the language they registered with

        $this->seller->forceFill(['telegram_chat_id' => '557'])->save();
        $this->say('hi', 557, 'en');
        $this->assertSame('seller', $this->asked[1]['role']);
    }

    public function test_the_answer_follows_the_language_the_question_is_typed_in(): void
    {
        // A buyer registered in Uzbek writes in Russian, English and Chinese: each answer follows the question.
        config(['labelstock.ai.per_chat_per_day' => 10]);
        TelegramUser::create(['registered_at' => now(), 'telegram_id' => 558, 'name' => 'B', 'phone' => '+998901112234', 'locale' => 'uz']);
        $this->say('Сколько стоит рулон 58x40?', 558);
        $this->say('How much is a roll of 58x40 labels?', 558);
        $this->say('58x40 标签多少钱？', 558);
        $this->say('58x40 etiketka bormi?', 558);
        $this->say('58x40', 558);                                         // no clue in the text: the chat's language
        $this->assertSame(['ru', 'en', 'zh', 'uz', 'uz'], array_column($this->asked, 'locale'));

        $this->assertSame('uz', \App\Support\TextLanguage::detect('Салом, қанча туради?'));
        $this->assertSame('uz', \App\Support\TextLanguage::detect('Narxi qancha, yetkazib berasizlarmi?'));
    }

    public function test_daily_limit_failures_and_switching_off(): void
    {
        $this->say('one');
        $this->say('two');
        $this->say('three');                                              // over the limit of 2
        $this->assertCount(2, $this->asked);
        $this->assertSame('limited', BotQuestion::latest('id')->first()->status);

        $this->say('boom', 600);
        $this->assertSame('failed', BotQuestion::latest('id')->first()->status);
        $this->assertStringContainsString('api: overloaded', BotQuestion::latest('id')->first()->error);

        Setting::put(BotConversation::ENABLED_KEY, false);
        $this->say('anyone?', 601);
        $this->assertSame('off', BotQuestion::latest('id')->first()->status);
        $this->assertCount(3, $this->asked);
    }

    public function test_knowledge_has_the_help_faq_and_admin_notes_but_not_the_admin_side(): void
    {
        Setting::put(BotKnowledge::NOTES_KEY, 'Delivery in Tashkent: next day.');
        BotKnowledge::forget();
        $text = BotKnowledge::text();
        $this->assertStringContainsString('Delivery in Tashkent: next day.', $text);
        $this->assertStringContainsString('Is LabelStock free?', $text);
        $this->assertStringContainsString('Batch life', $text);
        foreach (['Moderation', 'super admin', 'Tools →', 'Claude'] as $secret) {
            $this->assertStringNotContainsStringIgnoringCase($secret, $text);
        }
    }

    public function test_stock_search_finds_live_batches_only(): void
    {
        $service = app(ListingService::class);
        $live = $service->save($this->seller->seller, ['category_id' => $this->labels->id, 'name_suffix' => 'AI', 'quantity' => 10, 'unit' => 'rolls', 'price' => 30000], $this->labelValues());
        $service->approve($live);
        $draft = $service->save($this->seller->seller, ['category_id' => $this->labels->id, 'name_suffix' => 'Draft', 'quantity' => 10, 'unit' => 'rolls', 'price' => 1], $this->labelValues());

        $size = explode(' · ', Listing::find($live->id)->name)[0];         // e.g. "Etiketka 58×40 mm"
        preg_match('/\d+×\d+/u', $size, $m);
        $found = BotStockSearch::run(str_replace('×', 'x', $m[0]), 'en');
        $names = collect($found['results'])->pluck('name')->implode('|');
        $this->assertStringContainsString('AI', $names);
        $this->assertStringNotContainsString('Draft', $names);
        $this->assertStringContainsString('/en/listings/', $found['results'][0]['link']);
    }

    public function test_the_buyer_hears_about_a_status_change_in_the_bot(): void
    {
        Notification::fake();
        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, ['category_id' => $this->labels->id, 'name_suffix' => 'Q', 'quantity' => 10, 'unit' => 'rolls', 'price' => 30000], $this->labelValues());
        $service->approve($listing);
        TelegramUser::create(['registered_at' => now(), 'telegram_id' => 777, 'name' => 'B', 'phone' => '+998901112233', 'locale' => 'ru']);
        $quote = (new QuoteRequest)->forceFill(['listing_id' => $listing->id, 'seller_id' => $listing->seller_id, 'buyer_name' => 'B',
            'buyer_phone' => '+998901112233', 'quantity' => 1, 'buyer_telegram_id' => 777, 'status' => QuoteStatus::New, 'locale' => 'uz']);
        $quote->save();
        $quote->moveTo(QuoteStatus::InProgress);

        Notification::assertSentOnDemand(QuoteStatusForBuyer::class, fn ($n, $channels, $notifiable) => $notifiable->routes['telegram'] === '777' && $n->locale === 'ru');
    }

    public function test_the_admin_page_switches_and_teaches(): void
    {
        BotQuestion::create(['chat_id' => '1', 'role' => 'guest', 'locale' => 'uz', 'question' => 'Qancha turadi?', 'answer' => 'Narx sotuvchida.', 'status' => 'answered', 'input_tokens' => 1000, 'output_tokens' => 100]);
        $this->actingAs($this->super)->get(route('admin.bot-ai'))->assertOk()->assertSee('Qancha turadi?');
        $this->actingAs($this->seller)->get(route('admin.bot-ai'))->assertForbidden();

        Livewire::actingAs($this->super)->test(BotAi::class)
            ->set('notes', 'Office open 9–18.')->call('saveNotes')
            ->set('enabled', false);
        $this->assertFalse((bool) Setting::get(BotConversation::ENABLED_KEY));
        $this->assertStringContainsString('Office open 9–18.', BotKnowledge::text());
    }
}
