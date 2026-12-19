<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Seller extends Model
{
    use HasFactory;

    protected $hidden = ['offer_token_hash'];

    protected $fillable = ['name', 'slug', 'email', 'phone', 'country_id', 'region_id', 'city_id', 'city_other', 'status', 'inn', 'vat_payer', 'mobile_phone', 'address', 'about', 'website', 'telegram', 'brand'];

    /** The INN was confirmed by the business register (hippo.uz): verified without the super admin. */
    public function verifyByRegistry(\App\Support\Company\CompanyInfo $info): void
    {
        $this->forceFill([
            'status' => 'verified',
            'verified_at' => now(),
            'verified_by' => null,
            'vat_payer' => $info->vatPayer ?? $this->vat_payer,
            'verification_note' => 'hippo.uz',
        ])->save();
        $this->tellVerified();
    }

    /** The company's staff who linked Telegram hear that it is verified. */
    public function tellVerified(): void
    {
        $this->users()->whereNotNull('telegram_chat_id')->get()
            ->each(fn (User $user) => $user->notify(new \App\Notifications\SellerVerified($this)));
    }

    /**
     * The super admin accepts the company (admin panel or the "Confirm" button in Telegram): verified now, by whom, with the VAT
     * status (null keeps the known one). Other admins are told. Returns false when it was already verified.
     */
    public function verifyByAdmin(?User $admin, string $actor, ?bool $vatPayer = null, ?string $note = null, ?string $inn = null): bool
    {
        if ($this->status === 'verified') {
            return false;
        }
        $this->forceFill([
            'inn' => $inn ?? $this->inn,
            'vat_payer' => $vatPayer ?? $this->vat_payer,
            'status' => 'verified',
            'verified_at' => now(),
            'verified_by' => $admin?->id,
            'verification_note' => $note,
        ])->save();

        app(\App\Services\AdminAlerts::class)->send('seller_verified', [
            'seller' => $this->name, 'inn' => (string) $this->inn, 'actor' => $actor,
        ], route('admin.sellers'), ['vat' => $this->vat_payer === null ? 'VAT status unknown' : ($this->vat_payer ? 'VAT payer' : 'not a VAT payer')]);
        $this->tellVerified();

        return true;
    }

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'paid_until' => 'datetime',
            'vat_payer' => 'boolean',
            'verified_at' => 'datetime',
            'profile_completed_at' => 'datetime',
            'quick_offer' => 'boolean',
        ];
    }

    /** By its public id (ulid), or by its old slug for links made before ulids. */
    public static function findForShop(?string $key): ?self
    {
        if ($key === null || $key === '') {
            return null;
        }

        return static::where('ulid', strtolower($key))->first() ?? static::where('slug', $key)->first();
    }

    protected static function booted(): void
    {
        // Name, logo, verification or paid period change what the web apps show.
        static::updated(fn (Seller $seller) => $seller->wasChanged(['name', 'logo_path', 'status', 'verified_at', 'paid_until'])
            && \App\Jobs\RefreshTelegramCatalog::after($seller->id));
        static::created(function (Seller $seller): void {
            if ($seller->status === 'pending') {
                // With the company's details and a "Confirm" button (App\Support\SellerCard), built when it is sent.
                app(\App\Services\AdminAlerts::class)->send('seller_pending', ['seller' => $seller->name], route('admin.sellers'), sellerId: $seller->id);
            }
        });

        static::creating(function (Seller $seller): void {
            // Permanent public id for links (the web app /tg/shop/{ulid}); the name and slug may change.
            $seller->ulid ??= strtolower((string) \Illuminate\Support\Str::ulid());
            // No free period yet: it starts with the first approved batch in a paid category (startTrial).
        });
    }

    public function country(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function region(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function city(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** The city in the given (or current) language: the listed one, else the one the seller typed. */
    public function cityName(?string $locale = null): ?string
    {
        return $this->city?->t('name', $locale) ?? ($this->city_other ?: null);
    }

    /** "Urgut, Samarqand viloyati"; a region's centre (Samarqand, Toshkent) stands alone. */
    public function location(?string $locale = null): ?string
    {
        $city = $this->cityName($locale);
        $region = $this->region?->t('name', $locale);
        if ($city === null || $region === null || $this->city?->is_center) {
            return $city ?? $region;
        }

        return $city.', '.$region;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function quoteRequests(): HasMany
    {
        return $this->hasMany(QuoteRequest::class)->latest();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class)->latest('period_end');
    }

    public function hasActiveSubscription(): bool
    {
        return $this->paid_until !== null && $this->paid_until->isFuture();
    }

    /**
     * Start the free period (3 months) when the seller's first batch in a paid category is published. Only once, and
     * not for a seller who already has a paid period. Returns whether it started now.
     */
    public function startTrial(): bool
    {
        if ($this->trial_ends_at !== null || $this->paid_until !== null) {
            return false;
        }
        $end = now()->addMonths((int) config('labelstock.subscription.trial_months'));

        return $this->forceFill(['trial_ends_at' => $end, 'paid_until' => $end])->save();
    }

    public function isOnTrial(): bool
    {
        return $this->hasActiveSubscription()
            && $this->trial_ends_at !== null
            && $this->paid_until->equalTo($this->trial_ends_at);
    }

    /** not_started (free period not used yet) | trial | active | expired */
    public function subscriptionState(): string
    {
        return match (true) {
            $this->paid_until === null && $this->trial_ends_at === null => 'not_started',
            ! $this->hasActiveSubscription() => 'expired',
            $this->isOnTrial() => 'trial',
            default => 'active',
        };
    }

    /** Sellers whose listings may appear on the storefront. */
    /** Verified and paid: all of the seller's listings can be shown. */
    public function scopeVisibleOnStorefront(Builder $query): void
    {
        $query->verified()->where('paid_until', '>', now());
    }

    /** Checked and accepted by the super admin (INN and VAT status recorded). Not pending, not blocked. */
    public function scopeVerified(Builder $query): void
    {
        $query->where('status', 'verified');
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->logo_path) : null;
    }

    /** Sellers fill in their company profile before the rest of the cabinet opens. */
    public function hasCompleteProfile(): bool
    {
        return $this->profile_completed_at !== null;
    }

    /** The seller's own Telegram bot that is connected now (older, disconnected ones keep their rows). */
    public function bot(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(TelegramBot::class)->where('kind', TelegramBot::SELLER)->whereNull('disconnected_at')->latest('id');
    }

    public function hasOwnBot(): bool
    {
        return (bool) $this->bot?->isConnected();
    }

    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }

    public function verifier(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
