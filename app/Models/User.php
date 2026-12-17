<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
        'telegram_link_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'telegram_link_expires_at' => 'datetime',
            'telegram_linked_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    /** Language for notifications (Telegram); set when the user switches the site language. */
    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    /** Telegram chat that receives this user's notifications, once linked. */
    public function routeNotificationForTelegram(): ?string
    {
        return $this->telegram_chat_id;
    }

    public function hasTelegram(): bool
    {
        return $this->telegram_chat_id !== null;
    }

    /** A seller login, with or without a company yet (a new sign-up adds the company on the Company page). */
    public function hasSellerRole(): bool
    {
        return $this->role === Role::Seller;
    }

    public function isSeller(): bool
    {
        return $this->role === Role::Seller && $this->seller_id !== null;
    }
}
