<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A banner the super admin designs (home page for now). Kinds: promo (free text + link), brand (a producer/brand option:
 * opens the catalog filtered by it) and seller (a verified company: opens its listings). Designs: a template drawn from a
 * theme and the texts, or an uploaded picture (desktop + optional phone version). Shown while active and inside its dates;
 * clicks go through /b/{id} to be counted.
 */
class Banner extends Model
{
    use HasTranslations;

    public const KINDS = ['promo', 'brand', 'seller'];

    public const DESIGNS = ['template', 'image'];

    /** Template themes: background, text, accent. "custom" uses the banner's own colours. */
    public const THEMES = [
        'ink' => ['#15181B', '#FFFFFF', '#E8531B'],
        'accent' => ['#E8531B', '#FFFFFF', '#15181B'],
        'paper' => ['#F5F4EF', '#15181B', '#E8531B'],
        'blue' => ['#1C5C8C', '#FFFFFF', '#F2C14E'],
        'custom' => null,
    ];

    /** Attributes whose options are brands: raw material and paper producers, ribbon brands, equipment brands
     * (printers, PDAs, scanners: `brand`; accessories: `acc_brand`). */
    public const BRAND_CODES = ['material_producer', 'paper_producer', 'ribbon_brand', 'brand', 'acc_brand'];

    protected array $translatable = ['title', 'text', 'button'];

    protected $fillable = ['placement', 'kind', 'design', 'theme', 'bg_color', 'fg_color', 'accent_color', 'url',
        'seller_id', 'brand_option_id', 'is_active', 'starts_at', 'ends_at', 'sort'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleted(function (Banner $banner): void {
            Storage::disk('public')->delete(array_filter([$banner->image_path, $banner->image_mobile_path]));
        });
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(AttributeOption::class, 'brand_option_id');
    }

    /** Active, inside its dates, in order. A seller banner needs a verified, unblocked seller. */
    public function scopeLive(Builder $query, string $placement = 'home'): void
    {
        $query->where('placement', $placement)->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->where(fn ($q) => $q->where('kind', '!=', 'seller')->orWhereHas('seller', fn ($s) => $s->verified()))
            ->orderBy('sort')->orderBy('id');
    }

    /** Running now / scheduled / ended / off, for the admin list. */
    public function state(): string
    {
        return match (true) {
            ! $this->is_active => 'off',
            $this->ends_at !== null && $this->ends_at->isPast() => 'ended',
            $this->starts_at !== null && $this->starts_at->isFuture() => 'scheduled',
            default => 'live',
        };
    }

    /** @return array{bg: string, fg: string, accent: string} */
    public function palette(): array
    {
        [$bg, $fg, $accent] = self::THEMES[$this->theme] ?? null
            ?? [$this->bg_color ?: '#15181B', $this->fg_color ?: '#FFFFFF', $this->accent_color ?: '#E8531B'];

        return ['bg' => $bg, 'fg' => $fg, 'accent' => $accent];
    }

    /** Where a click leads: the typed link, else the brand's filtered catalog or the seller's listings. */
    public function target(): ?string
    {
        if (filled($this->url)) {
            return $this->url;
        }
        if ($this->kind === 'brand' && ($name = trim((string) $this->brand?->value)) !== '') {
            // Every product of the brand, whatever the category (Zebra: printers, terminals, scanners, ribbons…).
            return lroute('catalog').'?'.http_build_query(['brand' => $name]);
        }
        if ($this->kind === 'seller' && $this->seller?->ulid) {
            return lroute('catalog').'?'.http_build_query(['company' => $this->seller->ulid]);
        }

        return null;
    }

    /** The counted link (/b/{id}), or null when the banner leads nowhere. */
    public function href(): ?string
    {
        return $this->target() !== null ? route('banner.go', $this) : null;
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    public function mobileUrl(): ?string
    {
        return $this->image_mobile_path ? Storage::disk('public')->url($this->image_mobile_path) : null;
    }

    /** The picture or logo shown in a template: the uploaded one, else the seller's logo. */
    public function logoUrl(): ?string
    {
        return $this->imageUrl() ?? ($this->kind === 'seller' ? $this->seller?->logoUrl() : null);
    }
}
