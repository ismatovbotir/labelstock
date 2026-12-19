<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use App\Models\User;
use App\Services\Telegram\TelegramClient;
use Illuminate\Http\Client\RequestException;
use Illuminate\Notifications\Notification;

/** Notification channel "telegram": the notification's toTelegram() returns ['text' => html, 'buttons' => [[...]]]. */
class TelegramChannel
{
    public function __construct(private readonly TelegramClient $telegram) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $chatId = $notifiable->routeNotificationFor('telegram', $notification);

        if (! $chatId || ! $this->telegram->isConfigured() || ! method_exists($notification, 'toTelegram')) {
            return;
        }

        // In the language picked in the bot (BotLocale), else the login's: also for the TELEGRAM_ADMIN_IDS chats.
        $locale = \App\Support\BotLocale::for((string) $chatId, $notifiable instanceof User ? $notifiable : null);
        $previous = app()->getLocale();
        app()->setLocale($locale);
        try {
            $message = $notification->toTelegram($notifiable);
        } finally {
            app()->setLocale($previous);
        }

        try {
            $this->telegram->sendMessage(
                (string) $chatId,
                $message['text'],
                empty($message['buttons']) ? null : ['inline_keyboard' => $message['buttons']],
            );
        } catch (RequestException $e) {
            // 403 = the user blocked the bot or deleted the chat: unlink instead of retrying forever.
            if ($e->response->status() === 403) {
                \App\Services\Telegram\TelegramAudience::blocked(\App\Models\TelegramBot::main(), (string) $chatId);
                if ($notifiable instanceof User) {
                    $notifiable->forceFill(['telegram_chat_id' => null])->save();
                }

                return;
            }

            throw $e;
        }
    }
}
