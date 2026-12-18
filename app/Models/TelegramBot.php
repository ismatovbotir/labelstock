<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A Telegram bot (2026-12-18): the LabelStock bot (kind main, keys in .env) or a seller's own bot (token encrypted here).
 * A disconnected seller bot keeps its row, so its audience and history stay.
 */
class TelegramBot extends Model
{
    public const MAIN = 'main';

    public const SELLER = 'seller';

    protected $guarded = ['id'];

    protected $hidden = ['token', 'secret'];

    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'secret' => 'encrypted',
            'telegram_id' => 'integer',
            'connected_at' => 'datetime',
            'disconnected_at' => 'datetime',
        ];
    }

    /** The LabelStock bot's row, created on first use; its username follows TELEGRAM_BOT_USERNAME. */
    public static function main(): self
    {
        $username = ltrim((string) config('services.telegram.bot_username'), '@') ?: null;
        $bot = static::firstOrCreate(['kind' => self::MAIN], ['username' => $username, 'connected_at' => now()]);
        if ($username && $bot->username !== $username) {
            $bot->forceFill(['username' => $username])->save();
        }

        return $bot;
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(TelegramBotUser::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(TelegramUser::class, 'telegram_bot_users')->using(TelegramBotUser::class)
            ->withPivot(['started_at', 'start_param', 'app_opened_at', 'last_seen_at', 'blocked_at', 'messages'])->withTimestamps();
    }

    public function scopeConnected(Builder $query): void
    {
        $query->whereNull('disconnected_at');
    }

    public function isMain(): bool
    {
        return $this->kind === self::MAIN;
    }

    /** A seller bot that still works: has its token and isn't disconnected. */
    public function isConnected(): bool
    {
        return $this->isMain() || ($this->disconnected_at === null && $this->token !== null);
    }

    /** The client that speaks as this bot. */
    public function client(): \App\Services\Telegram\TelegramClient
    {
        return $this->isMain() ? app(\App\Services\Telegram\TelegramClient::class) : (new \App\Services\Telegram\TelegramClient($this->token))->forBot($this->id);
    }
}
