<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use App\Notifications\AdminAlert;
use Illuminate\Support\Facades\Notification;

/**
 * Sends every marketplace event to the super admins who linked Telegram (Tools → Telegram bot →
 * "Connect my chat"). The admin who caused the event doesn't get their own action back.
 */
final class AdminAlerts
{
    /**
     * @param  array<string, string|int|float>  $params
     * @param  array<string, string>  $translate
     */
    public function send(string $event, array $params = [], ?string $url = null, array $translate = []): void
    {
        $admins = User::query()
            ->where('role', Role::SuperAdmin->value)
            ->whereNotNull('telegram_chat_id')
            ->when(auth()->id(), fn ($q, $id) => $q->whereKeyNot($id))
            ->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new AdminAlert($event, $params, $url, $translate));
        }
    }

    public static function actor(): string
    {
        return (string) (auth()->user()?->name ?? 'system');
    }
}
