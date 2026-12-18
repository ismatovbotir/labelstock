<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A buyer who registered in the LabelStock bot by sharing their phone (2026-12-18). */
class TelegramBuyer extends Model
{
    protected $fillable = ['telegram_id', 'username', 'name', 'phone', 'company', 'locale'];

    protected function casts(): array
    {
        return ['telegram_id' => 'integer'];
    }

    /** The requests this buyer sent from the web app. */
    public function quotes(): HasMany
    {
        return $this->hasMany(QuoteRequest::class, 'buyer_telegram_id', 'telegram_id');
    }
}
