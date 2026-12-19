<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use App\Notifications\AdminAlert;
use Illuminate\Support\Facades\Notification;

/**
 * Sends every marketplace event to the super admins who linked Telegram (Tools → Telegram bot →
 * "Connect my chat") and to the Telegram ids in TELEGRAM_ADMIN_IDS (.env). Each chat gets it once; the admin who
 * caused the event doesn't get their own action back.
 */
final class AdminAlerts
{
    /**
     * @param  array<string, string|int|float>  $params
     * @param  array<string, string>  $translate
     */
    public function send(string $event, array $params = [], ?string $url = null, array $translate = [], ?int $sellerId = null): void
    {
        $admins = User::query()
            ->where('role', Role::SuperAdmin->value)
            ->whereNotNull('telegram_chat_id')
            ->when(auth()->id(), fn ($q, $id) => $q->whereKeyNot($id))
            ->get();

        $alert = new AdminAlert($event, $params, $url, $translate, $sellerId);
        if ($admins->isNotEmpty()) {
            Notification::send($admins, $alert);
        }

        // Ids from .env that aren't already a linked admin's chat, nor the chat of whoever did the action.
        $skip = $admins->pluck('telegram_chat_id')->push(auth()->user()?->telegram_chat_id)->filter()->map(fn ($id) => (string) $id);
        foreach (self::envIds()->diff($skip) as $chatId) {
            Notification::route('telegram', $chatId)->notify($alert);
        }
    }

    /** @return \Illuminate\Support\Collection<int, string> TELEGRAM_ADMIN_IDS */
    public static function envIds(): \Illuminate\Support\Collection
    {
        return collect((array) config('services.telegram.admin_ids'))
            ->map(fn ($id) => (string) $id)->filter(fn ($id) => preg_match('/^-?\d+$/', $id))->unique()->values();
    }

    public static function actor(): string
    {
        return (string) (auth()->user()?->name ?? 'system');
    }
}
