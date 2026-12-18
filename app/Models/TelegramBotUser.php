<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** One person in one bot (2026-12-18): when they started it, from which link, last seen, blocked. */
class TelegramBotUser extends Pivot
{
    protected $table = 'telegram_bot_users';

    public $incrementing = true;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'app_opened_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'blocked_at' => 'datetime',
            'messages' => 'integer',
        ];
    }

    public function bot(): BelongsTo
    {
        return $this->belongsTo(TelegramBot::class, 'telegram_bot_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(TelegramUser::class, 'telegram_user_id');
    }

    /** People this bot may message: they started it and haven't blocked it. */
    public function scopeReachable(Builder $query): void
    {
        $query->whereNotNull('started_at')->whereNull('blocked_at');
    }
}
