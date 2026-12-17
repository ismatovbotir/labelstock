<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "Goes well with": listings of `category` (only those with `whenOption`, if set) show listings of
 * `targetCategory` (only those with `targetOption`, if set). Managed by the super admin (Tools → Related categories).
 */
class CategoryLink extends Model
{
    protected $fillable = ['category_id', 'when_option_id', 'target_category_id', 'target_option_id', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function whenOption(): BelongsTo
    {
        return $this->belongsTo(AttributeOption::class, 'when_option_id');
    }

    public function targetCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'target_category_id');
    }

    public function targetOption(): BelongsTo
    {
        return $this->belongsTo(AttributeOption::class, 'target_option_id');
    }

    /** Active links that apply to a listing (its category or the parent; its option values). */
    public static function forListing(Listing $listing): Collection
    {
        $categoryIds = array_filter([$listing->category_id, $listing->category?->parent_id]);
        $optionIds = $listing->values->pluck('attribute_option_id')->filter()->all();

        return static::query()->where('is_active', true)->whereIn('category_id', $categoryIds)
            ->where(fn ($q) => $q->whereNull('when_option_id')->orWhereIn('when_option_id', $optionIds))
            ->with(['targetCategory', 'targetOption.attribute'])->orderBy('sort')->orderBy('id')->get()
            ->filter(fn (CategoryLink $l) => $l->targetCategory?->is_active)->values();
    }

    /** "Printers · Thermal transfer" */
    public function targetLabel(): string
    {
        return trim($this->targetCategory?->t('name').($this->targetOption ? ' · '.$this->targetOption->t('value') : ''));
    }
}
