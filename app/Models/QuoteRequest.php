<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QuoteStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A buyer asking a seller for a price on one listing (no cart / checkout at launch). */
class QuoteRequest extends Model
{
    use HasFactory;

    /** listing_id, seller_id, locale and status are set by the app. */
    protected $fillable = ['buyer_name', 'buyer_company', 'buyer_phone', 'buyer_email', 'quantity', 'unit', 'message', 'buyer_telegram_id', 'buyer_telegram_username'];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'source' => \App\Enums\QuoteSource::class,
            'quantity' => 'integer',
            'answered_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'followed_up_at' => 'datetime',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', QuoteStatus::openValues());
    }

    public function scopeStatus(Builder $query, QuoteStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /** Move the lead; the first move off "new" records when the seller first responded. */
    public function moveTo(QuoteStatus $status): void
    {
        if ($status === $this->status) {
            return;
        }

        $this->forceFill([
            'status' => $status,
            'status_changed_at' => now(),
            'answered_at' => $this->answered_at ?? ($status !== QuoteStatus::New ? now() : null),
            'followed_up_at' => null,
        ])->save();

        $this->loadMissing('listing', 'seller');
        // A buyer who sent it from the LabelStock bot hears about it there, in their own language (2026-12-18).
        if ($this->buyer_telegram_id && filled(config('services.telegram.bot_token'))) {
            $buyer = \App\Models\TelegramBuyer::where('telegram_id', $this->buyer_telegram_id)->first();
            \Illuminate\Support\Facades\Notification::route('telegram', (string) $this->buyer_telegram_id)
                ->notify((new \App\Notifications\QuoteStatusForBuyer($this))->locale($buyer?->locale ?? $this->locale ?? config('app.locale')));
        }
        app(\App\Services\AdminAlerts::class)->send('quote_status', [
            'buyer' => $this->buyer_name, 'seller' => $this->seller?->name ?? '—',
            'listing' => $this->listing?->name ?? '—', 'actor' => \App\Services\AdminAlerts::actor(),
        ], null, ['status' => $status->icon().' '.$status->label()]);
    }

    /** "🌐 LabelStock website", "📱 Your Telegram bot @x_bot"… in the current language. */
    public function sourceLabel(): string
    {
        $source = $this->source ?? \App\Enums\QuoteSource::Website;

        return $source->icon().' '.$source->label($this->source_ref);
    }

    /** Telegram buttons for the statuses this lead can move to. @return list<list<array<string, string>>> */
    public function statusButtons(): array
    {
        if (! $this->status->isOpen()) {
            return [];
        }

        return [array_map(fn (QuoteStatus $s) => [
            'text' => $s->icon().' '.$s->label(), 'callback_data' => "quote:status:{$this->id}:{$s->value}",
        ], $this->status->next())];
    }

    /** What was asked: "12 rolls", "3 boxes" or "Whole batch (100 rolls)". */
    public function amountText(): string
    {
        $unit = $this->unit ?? $this->listing?->unit ?? 'pcs';
        if ($unit === 'batch') {
            return __('Whole batch').($this->listing ? ' ('.number_format((int) $this->listing->quantity, 0, '.', ' ').' '.__($this->listing->unit).')' : '');
        }

        return number_format((int) $this->quantity, 0, '.', ' ').' '.__($unit);
    }
}
