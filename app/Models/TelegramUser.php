<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

/**
 * A Telegram person who wrote to one of the bots or opened a web app (2026-12-18). Registered buyers (shared their phone
 * in the LabelStock bot) also have name, phone, company and registered_at.
 */
class TelegramUser extends Model
{
    use Notifiable;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['telegram_id' => 'integer', 'registered_at' => 'datetime'];
    }

    public function bots(): BelongsToMany
    {
        return $this->belongsToMany(TelegramBot::class, 'telegram_bot_users')->using(TelegramBotUser::class)
            ->withPivot(['started_at', 'start_param', 'app_opened_at', 'last_seen_at', 'blocked_at', 'messages'])->withTimestamps();
    }

    /** The requests this person sent from a web app. */
    public function quotes(): HasMany
    {
        return $this->hasMany(QuoteRequest::class, 'buyer_telegram_id', 'telegram_id');
    }

    /** Registered buyers (shared their phone in the LabelStock bot). */
    public function scopeBuyers(Builder $query): void
    {
        $query->whereNotNull('registered_at');
    }

    public function isBuyer(): bool
    {
        return $this->registered_at !== null;
    }

    public function displayName(): string
    {
        return $this->name ?: (trim($this->first_name.' '.$this->last_name) ?: ($this->username ? '@'.$this->username : '#'.$this->telegram_id));
    }

    /** Notifications go to the private chat (= the Telegram user id), through the LabelStock bot. */
    public function routeNotificationForTelegram(): string
    {
        return (string) $this->telegram_id;
    }
}
