<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A global item (labels): what the label is (size, shape, material, colour, adhesive, liner), shared by every
 * seller's batches with the same values. Batches (listings) carry the rest: core, per roll, quantity, price.
 * Created with a seller's first batch as "pending" and approved together with it.
 */
class Item extends Model
{
    use HasTranslations;

    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    /** @var list<string> */
    protected array $translatable = ['name'];

    protected $fillable = ['category_id', 'key', 'values', 'status', 'created_by_seller_id'];

    protected function casts(): array
    {
        return ['values' => 'array', 'approved_at' => 'datetime'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /** The seller whose batch created the item. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Seller::class, 'created_by_seller_id');
    }

    public function isApproved(): bool
    {
        return $this->status === self::APPROVED;
    }
}
