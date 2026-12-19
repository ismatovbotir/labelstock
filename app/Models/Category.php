<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SaleMode;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Category extends Model
{
    use HasFactory, HasTranslations;

    /** @var list<string> */
    protected array $translatable = ['name', 'listing_prefix', 'seo_title', 'seo_description', 'seo_intro'];

    protected $fillable = ['parent_id', 'name', 'slug', 'listing_prefix', 'prefix_in_name', 'is_primary', 'sale_mode', 'requires_subscription', 'uses_items', 'default_class_code', 'default_package_code', 'is_active', 'sort', 'seo_title', 'seo_description', 'seo_intro'];

    protected static function booted(): void
    {
        // Names, tabs and filters of the Telegram web apps come from here: their cache goes stale.
        static::saved(fn () => \App\Support\TelegramCatalogCache::forgetAll());
        static::deleted(fn () => \App\Support\TelegramCatalogCache::forgetAll());
    }

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'uses_items' => 'boolean',
            'prefix_in_name' => 'boolean',
            'sale_mode' => SaleMode::class,
            'requires_subscription' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** MXIK code new listings start with: the category's own, else its parent's. */
    public function classCode(): ?string
    {
        return $this->default_class_code ?: $this->parent?->default_class_code ?: null;
    }

    /**
     * Default package code (soliq.uz): own, else the parent's. A package code belongs to an MXIK code, so a sub-category
     * with its own MXIK code doesn't borrow the parent's package code.
     */
    public function packageCode(): ?string
    {
        if ($this->default_package_code) {
            return $this->default_package_code;
        }

        return $this->default_class_code ? null : ($this->parent?->default_package_code ?: null);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** Sub-categories always sell the way their parent does. */
    public function saleMode(): SaleMode
    {
        return $this->parent_id ? ($this->parent?->sale_mode ?? SaleMode::Sale) : ($this->sale_mode ?? SaleMode::Sale);
    }

    /** Paid category: its listings are shown only while the seller's subscription is active. */
    public function requiresSubscription(): bool
    {
        return (bool) ($this->parent_id ? ($this->parent?->requires_subscription ?? true) : $this->requires_subscription);
    }

    /** Categories anyone may list in for free (labels), sub-categories following their parent. */
    public function scopeFreeToList(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->where(fn (Builder $top) => $top->whereNull('parent_id')->where('requires_subscription', false))
            ->orWhereHas('parent', fn (Builder $p) => $p->where('requires_subscription', false)));
    }

    /** Listings here are batches of global items (labels and their sub-categories). */
    public function usesItems(): bool
    {
        return (bool) ($this->parent_id ? ($this->parent?->uses_items ?? false) : $this->uses_items);
    }

    public function isStock(): bool
    {
        return $this->saleMode() === SaleMode::Stock;
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort')->orderBy('name');
    }

    /** Parent first, top-most first. Guards against loops. */
    public function ancestors(): Collection
    {
        $chain = collect();
        $seen = [$this->id];
        $node = $this->parent;
        while ($node && ! in_array($node->id, $seen, true) && $chain->count() < 5) {
            $chain->prepend($node);
            $seen[] = $node->id;
            $node = $node->parent;
        }

        return $chain;
    }

    /**
     * Every field a listing in this category has: the parent categories' attributes
     * (inherited, top-most first) followed by this category's own. Options loaded.
     *
     * @return Collection<int, Attribute>
     */
    public function fieldAttributes(): Collection
    {
        return $this->fieldsCache ??= $this->ancestors()->push($this)
            ->flatMap(fn (Category $c) => $c->attributes()->with('options')->get())
            ->values();
    }

    /** Fields that build the listing name: inherited ones first, each level in its name order. */
    public function nameFieldAttributes(): Collection
    {
        return $this->ancestors()->push($this)
            ->flatMap(fn (Category $c) => $this->fieldAttributes()
                ->where('category_id', $c->id)->where('in_name', true)
                ->sortBy([['name_order', 'asc'], ['id', 'asc']]))
            ->values();
    }

    /** Attribute codes used above or below this category (codes must stay unique along a branch). */
    public function relatedAttributeCodes(): array
    {
        $ids = $this->ancestors()->pluck('id')->merge($this->children()->pluck('id'))->all();

        return Attribute::whereIn('category_id', $ids)->pluck('code')->all();
    }

    private ?Collection $fieldsCache = null;

    public function attributes(): HasMany
    {
        return $this->hasMany(Attribute::class)->orderBy('sort')->orderBy('id');
    }

    /** Attributes that make up generated listing names, in name order. */
    public function nameAttributes(): HasMany
    {
        return $this->hasMany(Attribute::class)->where('in_name', true)->orderBy('name_order')->orderBy('id');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderByDesc('is_primary')->orderBy('sort')->orderBy('name');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** The word listing names start with: the prefix, else the category name; '' when switched off. */
    public function namePrefix(?string $locale = null): string
    {
        return $this->prefix_in_name === false ? '' : (string) ($this->t('listing_prefix', $locale) ?: $this->t('name', $locale));
    }

}
