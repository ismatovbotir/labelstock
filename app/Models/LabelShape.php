<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ShapeType;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A label form from the super admin's library: rectangle, rounded, circle, oval or a
 * custom die-cut outline. It has no size; size, labels across and gap belong to the
 * listing. For custom shapes, width_mm × height_mm is the box the svg_path is drawn in.
 */
class LabelShape extends Model
{
    use HasFactory, HasTranslations;

    /** @var list<string> */
    protected array $translatable = ['name'];

    protected $fillable = ['name', 'slug', 'type', 'width_mm', 'height_mm', 'corner_radius_mm', 'svg_path', 'outline', 'is_active', 'sort'];

    protected static function booted(): void
    {
        // Names, tabs and filters of the Telegram web apps come from here: their cache goes stale.
        static::saved(fn () => \App\Support\TelegramCatalogCache::forgetAll());
        static::deleted(fn () => \App\Support\TelegramCatalogCache::forgetAll());
    }

    protected function casts(): array
    {
        return [
            'outline' => 'array',
            'type' => ShapeType::class,
            'width_mm' => 'float',
            'height_mm' => 'float',
            'corner_radius_mm' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort')->orderBy('name');
    }

    /** Name in the current language; falls back to the type name. */
    public function label(): string
    {
        return $this->t('name') ?: $this->type->label();
    }

    /** Round labels are named by diameter ("Ø40 mm"). */
    public function isRound(): bool
    {
        return $this->type === ShapeType::Circle;
    }

    /** Circles and squares have one size: as wide as they are high. */
    public function hasSingleSize(): bool
    {
        return in_array($this->type, [ShapeType::Circle, ShapeType::Square], true);
    }
}
