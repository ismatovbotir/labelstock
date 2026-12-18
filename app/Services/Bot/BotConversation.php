<?php

declare(strict_types=1);

namespace App\Services\Bot;

use App\Contracts\BotAssistant;
use App\Models\BotQuestion;
use App\Models\Setting;
use App\Services\Telegram\TelegramClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * A free-text message to the LabelStock bot (not a command): the AI answers from LabelStock's knowledge (2026-12-18).
 * Switched on/off by the super admin, limited per chat and per day, every question logged (Tools → Bot AI).
 */
final class BotConversation
{
    public const ENABLED_KEY = 'bot.ai.enabled';

    private const HISTORY_TURNS = 6;     // messages kept (3 questions + 3 answers)

    public function __construct(private readonly BotAssistant $assistant, private readonly TelegramClient $telegram) {}

    public static function enabled(): bool
    {
        return (bool) Setting::get(self::ENABLED_KEY, true) && filled(config('labelstock.ai.model'));
    }

    /** @param  'seller'|'buyer'|'guest'  $role */
    public function reply(string $chatId, string $text, string $locale, string $role): void
    {
        $question = Str::limit(trim($text), (int) config('labelstock.ai.max_question', 1000), '…');
        $log = fn (string $status, ?BotAnswer $a = null) => BotQuestion::create([
            'chat_id' => $chatId, 'role' => $role, 'locale' => $locale, 'question' => $question, 'status' => $status,
            'answer' => $a?->text, 'searches' => $a?->searches ?: null, 'input_tokens' => $a?->inputTokens ?? 0,
            'output_tokens' => $a?->outputTokens ?? 0, 'cached_tokens' => $a?->cachedTokens ?? 0, 'error' => $a?->error ? Str::limit($a->error, 250) : null,
        ]);

        if (! self::enabled()) {
            $log('off');
            $this->telegram->sendMessage($chatId, e(__('I only understand the buttons and commands for now: /start opens the menu, /help explains.')));

            return;
        }

        $chatKey = 'bot-ai:'.$chatId;
        $dayKey = 'bot-ai:day:'.now()->format('Y-m-d');
        if (RateLimiter::tooManyAttempts($chatKey, (int) config('labelstock.ai.per_chat_per_day', 20))
            || (int) Cache::get($dayKey, 0) >= (int) config('labelstock.ai.per_day', 1000)) {
            $log('limited');
            $this->telegram->sendMessage($chatId, e(__('That’s all the questions I can answer today. Open the catalog or write to us: :contact', ['contact' => self::contact()])));

            return;
        }
        RateLimiter::hit($chatKey, 86400);
        Cache::add($dayKey, 0, now()->endOfDay());
        Cache::increment($dayKey);

        try {
            $this->telegram->sendChatAction($chatId);
        } catch (Throwable) {
            // "typing…" is only a nicety
        }

        $historyKey = 'bot-ai:history:'.$chatId;
        $history = Cache::get($historyKey, []);
        try {
            $answer = $this->assistant->answer($question, $history, $locale, $role);
        } catch (Throwable $e) {
            Log::warning('Bot AI crashed', ['message' => $e->getMessage()]);
            $answer = new BotAnswer(null, error: Str::limit($e->getMessage(), 200));
        }

        if (! $answer->ok()) {
            $log('failed', $answer);
            $this->telegram->sendMessage($chatId, e(__('Sorry, I can’t answer that right now. Try the catalog, or write to us: :contact', ['contact' => self::contact()])));

            return;
        }

        $log('answered', $answer);
        Cache::put($historyKey, array_slice([...$history, ['role' => 'user', 'content' => $question], ['role' => 'assistant', 'content' => $answer->text]], -self::HISTORY_TURNS), now()->addHours(2));
        $this->telegram->sendMessage($chatId, e(Str::limit($answer->text, 3500)));
    }

    private static function contact(): string
    {
        $c = config('labelstock.contacts');

        return ! empty($c['telegram']) ? '@'.ltrim((string) $c['telegram'], '@') : ((string) ($c['phone'] ?? '') ?: rtrim((string) config('app.url'), '/').'/contacts');
    }
}
