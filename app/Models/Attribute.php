<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AttributeType;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attribute extends Model
{
    use HasFactory, HasTranslations;

    /** @var list<string> */
    protected array $translatable = ['name'];

    protected $fillable = [
        'category_id', 'name', 'code', 'type', 'unit',
        'is_required', 'is_filterable', 'in_name', 'name_order', 'sort', 'form_step', 'default_value', 'role',
    ];

    /** Codes asked in step 1 ("What is it?") by default, besides name parts, required fields, size and shape. */
    public const STEP_ONE_CODES = ['labels_across', 'gap', 'material', 'core', 'label_color', 'label_color_code'];

    /** Step of the seller's form: 1 = what is it (identifies the batch), 2 = details. Set by the super admin or automatic. */
    public const ROLE_ITEM = 'item';

    public const ROLE_BATCH = 'batch';

    /** Identifies the global item (labels: size, shape, material, colour, adhesive, liner) rather than this lot. */
    public function isItemField(): bool
    {
        return $this->role === self::ROLE_ITEM && (bool) $this->category?->usesItems();
    }

    public function formStep(): int
    {
        if ($this->isItemField()) {
            return 1;
        }
        if (in_array($this->form_step, [1, 2], true)) {
            return $this->form_step;
        }

        return $this->in_name || $this->is_required || in_array($this->type, [AttributeType::Size, AttributeType::Shape], true)
            || in_array($this->code, self::STEP_ONE_CODES, true) ? 1 : 2;
    }

    protected static function booted(): void
    {
        // Names, tabs and filters of the Telegram web apps come from here: their cache goes stale.
        static::saved(fn () => \App\Support\TelegramCatalogCache::forgetAll());
        static::deleted(fn () => \App\Support\TelegramCatalogCache::forgetAll());
    }

    protected function casts(): array
    {
        return [
            'type' => AttributeType::class,
            'is_required' => 'boolean',
            'is_filterable' => 'boolean',
            'in_name' => 'boolean',
            'form_step' => 'integer',
            'default_value' => 'json',
            'name_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(AttributeOption::class)->orderBy('sort')->orderBy('id');
    }
}
