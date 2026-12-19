<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ListingStatus;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Listing extends Model
{
    use HasFactory, HasTranslations;

    /** @var list<string> */
    protected array $translatable = ['name'];

    /** name, slug and status are set by the app, never mass-assigned from input. */
    protected $fillable = [
        'category_id', 'item_id', 'name_suffix', 'class_code', 'package_code', 'erp_code', 'quantity', 'in_stock', 'unit', 'sell_by',
        'price', 'currency', 'price_on_request', 'description',
        'unit_prices', 'pcs_per_roll', 'rolls_per_box', 'pcs_per_box', 'boxes_per_carton',
    ];

    /** Attribute values as the listing form holds them: attribute_id => value (a list of option ids for multiple choice). */
    /** Names typed next to an "Other" option (brand / producer), by attribute id. @return array<int, string> */
    public function otherTexts(): array
    {
        return $this->values->filter(fn ($v) => $v->attribute_option_id && filled($v->value_text))
            ->mapWithKeys(fn ($v) => [$v->attribute_id => $v->value_text])->all();
    }

    public function formValues(): array
    {
        $out = [];
        foreach ($this->values as $v) {
            if ($v->attribute?->type === \App\Enums\AttributeType::Multi) {
                $out[$v->attribute_id][] = $v->attribute_option_id;
            } else {
                $out[$v->attribute_id] = $v->formValue();
            }
        }

        return $out;
    }

    /**
     * Price per unit (the seller's own prices for box, carton… or worked out from the packing) and the batch total.
     *
     * @return array{units: array<string, array{price: float, own: bool}>, batch: ?float}
     */
    public function priceTable(): array
    {
        if ($this->price_on_request || $this->price === null) {
            return ['units' => [], 'batch' => null];
        }
        $values = $this->formValues();
        // Equipment: one sell price, no batch total (the quantity is for information).
        if (! $this->category?->isStock() && ! \App\Support\SellTerms::applies($this->category, $values)) {
            return ['units' => [$this->unit => ['price' => (float) $this->price, 'own' => true]], 'batch' => null];
        }

        return \App\Support\Packing::of($this)->prices((float) $this->price, $this->unit, (int) $this->quantity,
            \App\Support\Units::for($this->category, $values), $this->unit_prices ?? []);
    }

    protected static function booted(): void
    {
        // Batch number (2026-12-18): a ULID, set once, printed on box labels and used in their QR link.
        static::creating(function (Listing $l): void {
            $l->ulid ??= (string) \Illuminate\Support\Str::ulid();
        });
        static::replicating(function (Listing $copy): void {
            $copy->ulid = (string) \Illuminate\Support\Str::ulid(); // a copy is a new batch
        });
        // Telegram web apps: the LabelStock app and this seller's shop show it.
        static::saved(fn (Listing $l) => \App\Jobs\RefreshTelegramCatalog::after($l->seller_id));
        static::deleted(fn (Listing $l) => \App\Jobs\RefreshTelegramCatalog::after($l->seller_id));
    }

    protected function casts(): array
    {
        return [
            'status' => ListingStatus::class,
            'price' => 'decimal:2',
            'unit_prices' => 'array',
            'price_on_request' => 'boolean',
            'in_stock' => 'boolean',
            'is_featured' => 'boolean',
            'specs' => 'array',
            'featured_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'active_until' => 'datetime',
            'reminded_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Labels: the global item this batch is a lot of. */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** Accessories: the device models this part fits, confirmed by the super admin (2026-12-18). */
    public function fits(): HasMany
    {
        return $this->hasMany(PartFit::class)->orderBy('brand')->orderBy('model');
    }

    public function values(): HasMany
    {
        return $this->hasMany(ListingAttributeValue::class);
    }

    public function quoteRequests(): HasMany
    {
        return $this->hasMany(QuoteRequest::class);
    }

    /** Pictures from the site gallery, chosen by the super admin (sale-mode categories only). */
    public function images(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(GalleryImage::class)->withPivot('position')->orderBy('gallery_image_listing.position');
    }

    /** Label batches have a publication lifetime; other categories don't. */
    public function hasLifetime(): bool
    {
        return (bool) $this->category?->isStock();
    }

    /** Live or lapsed label batch the seller can extend by another period. */
    public function canBeProlonged(): bool
    {
        return $this->hasLifetime() && in_array($this->status, [ListingStatus::Approved, ListingStatus::Expired], true);
    }

    public function scopeStatus(Builder $query, ListingStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /**
     * What buyers may see: approved, not expired, from a verified seller, and either
     * in a free category (labels) or from a seller with an active subscription.
     */
    public function scopeVisibleOnStorefront(Builder $query): void
    {
        $query->where('status', ListingStatus::Approved->value)
            ->where(fn (Builder $q) => $q->whereNull('active_until')->orWhere('active_until', '>', now()))
            ->whereHas('seller', fn (Builder $q) => $q->verified())
            ->where(fn (Builder $q) => $q
                ->whereHas('category', fn (Builder $c) => $c->freeToList())
                ->orWhereHas('seller', fn (Builder $s) => $s->visibleOnStorefront()));
    }
}
