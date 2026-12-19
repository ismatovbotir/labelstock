<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Thin wrapper over the Telegram Bot API (https://core.telegram.org/bots/api). */
class TelegramClient
{
    /** The telegram_bots row this client speaks as (null = work it out: the LabelStock bot when it's its token). */
    private ?int $botId = null;

    public function __construct(private readonly ?string $token) {}

    public function forBot(int $botId): static
    {
        $this->botId = $botId;

        return $this;
    }

    public function isConfigured(): bool
    {
        return filled($this->token);
    }

    /**
     * @param  array<string, mixed>|null  $replyMarkup
     * @return array<string, mixed>
     */
    public function sendMessage(string $chatId, string $html, ?array $replyMarkup = null): array
    {
        try {
            $result = $this->call('sendMessage', array_filter([
            'chat_id' => $chatId,
            'text' => $html,
            'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
            'reply_markup' => $replyMarkup,
            ], fn ($v) => $v !== null));
        } catch (RequestException $e) {
            $this->log($chatId, $html, $e->response->status() === 403 ? 'blocked' : 'failed', null,
                (string) $e->response->json('description', $e->getMessage()));
            throw $e;
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $this->log($chatId, $html, 'failed', null, 'Connection: '.$e->getMessage());
            throw $e;
        }
        $this->log($chatId, $html, 'sent', isset($result['message_id']) ? (int) $result['message_id'] : null);

        return $result;
    }

    /** Monitoring (2026-12-18): every outgoing message, kept 30 days. Never breaks sending. */
    private function log(string $chatId, string $html, string $status, ?int $messageId, ?string $error = null): void
    {
        try {
            if ($this->botId === null && $this->token !== null && $this->token === config('services.telegram.bot_token')) {
                $this->botId = \App\Models\TelegramBot::main()->id;
            }
            \App\Models\TelegramMessage::create([
                'telegram_bot_id' => $this->botId,
                'chat_id' => mb_substr($chatId, 0, 32),
                'text' => \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)), 500),
                'status' => $status,
                'message_id' => $messageId,
                'error' => $error !== null ? mb_substr($error, 0, 250) : null,
            ]);
        } catch (\Throwable) {
            // Logging must never stop a message.
        }
    }

    /**
     * Send a file: a local path is uploaded (multipart), anything else is a Telegram file_id sent again.
     * Logged in Monitoring like messages ("📄 file name").
     *
     * @return array<string, mixed> the sent message (document.file_id inside)
     */
    public function sendDocument(string $chatId, string $file, string $filename, ?string $captionHtml = null, ?array $replyMarkup = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('TELEGRAM_BOT_TOKEN is not set.');
        }
        $params = array_filter(['chat_id' => $chatId, 'caption' => $captionHtml, 'parse_mode' => $captionHtml ? 'HTML' : null,
            'reply_markup' => $replyMarkup ? json_encode($replyMarkup) : null], fn ($v) => $v !== null);
        $http = Http::baseUrl("https://api.telegram.org/bot{$this->token}/")->acceptJson()->timeout(60);
        $log = '📄 '.$filename.($captionHtml ? ' · '.$captionHtml : '');
        try {
            $response = is_file($file)
                ? $http->attach('document', fopen($file, 'r'), $filename)->post('sendDocument', $params)->throw()
                : $http->asJson()->post('sendDocument', $params + ['document' => $file])->throw();
        } catch (RequestException $e) {
            $this->log($chatId, $log, $e->response->status() === 403 ? 'blocked' : 'failed', null, (string) $e->response->json('description', $e->getMessage()));
            throw $e;
        }
        $result = (array) $response->json('result');
        $this->log($chatId, $log, 'sent', isset($result['message_id']) ? (int) $result['message_id'] : null);

        return $result;
    }

    /** Forward a message (photo, file, voice…) from one chat to another, as it is. */
    public function forwardMessage(string $toChatId, string $fromChatId, int $messageId): array
    {
        return $this->call('forwardMessage', ['chat_id' => $toChatId, 'from_chat_id' => $fromChatId, 'message_id' => $messageId]);
    }

    /** Copy a message (photo, file, voice…) to another chat without the "forwarded from" line. */
    public function copyMessage(string $toChatId, string $fromChatId, int $messageId): array
    {
        return $this->call('copyMessage', ['chat_id' => $toChatId, 'from_chat_id' => $fromChatId, 'message_id' => $messageId]);
    }

    /** "typing…" in the chat while an answer is being prepared. */
    public function sendChatAction(string $chatId, string $action = 'typing'): void
    {
        $this->call('sendChatAction', ['chat_id' => $chatId, 'action' => $action]);
    }

    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null): void
    {
        $this->call('answerCallbackQuery', array_filter(['callback_query_id' => $callbackQueryId, 'text' => $text]));
    }

    /** Replace a sent message's text (HTML) and buttons (empty array removes them). */
    public function editMessageText(string $chatId, int $messageId, string $html, array $inlineKeyboard = []): void
    {
        $this->call('editMessageText', [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $html,
            'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
            'reply_markup' => ['inline_keyboard' => $inlineKeyboard],
        ]);
    }

    /** Replace a sent message's buttons (empty array removes them). */
    public function editReplyMarkup(string $chatId, int $messageId, array $inlineKeyboard): void
    {
        $this->call('editMessageReplyMarkup', [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'reply_markup' => ['inline_keyboard' => $inlineKeyboard],
        ]);
    }

    /** @return array<string, mixed> the bot's own account: id, username, first_name… */
    public function getMe(): array
    {
        return $this->call('getMe', []);
    }

    /** @return array<string, mixed> url, pending_update_count, last_error_date, last_error_message… */
    public function getWebhookInfo(): array
    {
        return $this->call('getWebhookInfo', []);
    }

    public function deleteWebhook(): void
    {
        $this->call('deleteWebhook', []);
    }

    /**
     * The command menu shown next to the message box.
     *
     * @param  list<array{command: string, description: string}>  $commands
     * @param  string|null  $languageCode  null = default for every language without its own list
     */
    public function setMyCommands(array $commands, ?string $languageCode = null): void
    {
        $this->call('setMyCommands', array_filter(['commands' => $commands, 'language_code' => $languageCode]));
    }

    /** Text on the empty chat screen ("What can this bot do?"), up to 512 chars. */
    public function setMyDescription(string $description, ?string $languageCode = null): void
    {
        $this->call('setMyDescription', array_filter(['description' => $description, 'language_code' => $languageCode]) + ['description' => '']);
    }

    /** Text on the bot's profile page and in shared links, up to 120 chars. */
    public function setMyShortDescription(string $short, ?string $languageCode = null): void
    {
        $this->call('setMyShortDescription', array_filter(['short_description' => $short, 'language_code' => $languageCode]) + ['short_description' => '']);
    }

    /** The button next to the message field opens a web app (or goes back to the command list). */
    public function setMenuButton(?string $text, ?string $url): void
    {
        $this->call('setChatMenuButton', ['menu_button' => $url
            ? ['type' => 'web_app', 'text' => $text, 'web_app' => ['url' => $url]]
            : ['type' => 'commands']]);
    }

    public function setWebhook(string $url, string $secret): void
    {
        $this->call('setWebhook', [
            'url' => $url,
            'secret_token' => $secret,
            'allowed_updates' => ['message', 'callback_query', 'my_chat_member'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     *
     * @throws RequestException when Telegram answers with an error (e.g. 403: user blocked the bot)
     */
    private function call(string $method, array $params): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('TELEGRAM_BOT_TOKEN is not set.');
        }

        /** @var Response $response */
        $response = Http::baseUrl("https://api.telegram.org/bot{$this->token}/")
            ->asJson()->acceptJson()->timeout(10)
            ->post($method, $params)
            ->throw();

        return (array) $response->json('result');
    }
}
