<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttributeType;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\LabelShape;
use App\Models\Listing;
use App\Support\DependentFields;
use App\Support\SupplyForm;
use Illuminate\Support\Str;

/**
 * Builds a listing's display name and unique slug from the category's
 * "in name" attributes (in the order the super admin chose) plus the
 * seller's short name suffix. Sellers never type the name or slug.
 */
final class ListingNameBuilder
{
    private const SEPARATOR = ' · ';

    /**
     * @param  array<int|string, mixed>  $values  attribute_id => option id | number | text | label shape id
     * @param  string|null  $locale  null = current locale
     */
    public function name(Category $category, array $values, ?string $suffix, ?string $locale = null): string
    {
        $round = $this->chosenShape($category, $values)?->isRound() ?? false;

        $fields = $category->fieldAttributes();
        $parts = $category->nameFieldAttributes()
            // A field hidden by another one (the core of fan-fold labels) isn't part of the name.
            ->filter(fn (Attribute $attribute) => DependentFields::active($fields, $attribute, $values))
            // Labels come on a roll unless the name says fan-fold.
            ->reject(fn (Attribute $attribute) => $attribute->code === SupplyForm::CODE && ! SupplyForm::isFanfold($fields, $values))
            ->map(fn (Attribute $attribute): ?string => $this->formatValue($attribute, $values[$attribute->id] ?? null, $locale, $round))
            ->filter()
            ->values()
            ->all();

        $head = trim($category->namePrefix($locale).' '.array_shift($parts));
        $suffix = trim((string) $suffix);

        return implode(self::SEPARATOR, array_filter([$head, ...$parts, $suffix !== '' ? $suffix : null]));
    }

    /**
     * The name in every site language: [locale => name].
     *
     * @param  array<int|string, mixed>  $values
     * @return array<string, string>
     */
    public function names(Category $category, array $values, ?string $suffix): array
    {
        return collect(array_keys(config('labelstock.locales')))
            ->mapWithKeys(fn (string $locale) => [$locale => $this->name($category, $values, $suffix, $locale)])
            ->all();
    }

    /** A slug unique across listings; appends -2, -3… on collision. */
    /** The slug a name gives before any -2, -3 is added. */
    public function baseSlug(string $name): string
    {
        $base = Str::slug(strtr($name, ['×' => 'x', 'Ø' => 'd', '″' => 'in', '"' => 'in']));

        return $base !== '' ? Str::limit($base, 180, '') : 'listing';
    }

    /** Is the name's own slug already used by another listing? */
    public function slugTaken(string $name, ?int $ignoreListingId = null): bool
    {
        return Listing::query()->where('slug', $this->baseSlug($name))
            ->when($ignoreListingId, fn ($q) => $q->whereKeyNot($ignoreListingId))->exists();
    }

    public function uniqueSlug(string $name, ?int $ignoreListingId = null): string
    {
        $base = $this->baseSlug($name);

        $slug = $base;
        $n = 2;

        while (
            Listing::query()
                ->where('slug', $slug)
                ->when($ignoreListingId, fn ($q) => $q->whereKeyNot($ignoreListingId))
                ->exists()
        ) {
            $slug = "{$base}-{$n}";
            $n++;
        }

        return $slug;
    }

    /** One attribute value as buyers read it, e.g. "3″ (76 mm)" or "500 pcs". */
    public function formatValue(Attribute $attribute, mixed $value, ?string $locale, bool $round = false): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ($attribute->type) {
            AttributeType::Select => $attribute->options->firstWhere('id', (int) $value)?->t('value', $locale),
            AttributeType::Multi => collect((array) $value)->map(fn ($id) => $attribute->options->firstWhere('id', (int) $id)?->t('value', $locale))
                ->filter()->implode(', ') ?: null,
            AttributeType::Number => $attribute->code === 'gap' && (float) $value == 0.0
                ? __('No gap', [], $locale)
                : $this->number((float) $value).($attribute->unit ? ' '.__($attribute->unit, [], $locale) : ''),
            AttributeType::Text => trim((string) $value) ?: null,
            AttributeType::Shape => LabelShape::find((int) $value)?->t('name', $locale),
            AttributeType::Size => $this->size($value, $round),
        };
    }

    /** "58×40 mm", or "Ø40 mm" for round labels. */
    private function size(mixed $value, bool $round): ?string
    {
        if (! is_array($value) || blank($value['w'] ?? null)) {
            return null;
        }
        $w = $this->number((float) $value['w']);
        $h = $this->number((float) (blank($value['h'] ?? null) ? $value['w'] : $value['h']));

        return $round ? "Ø{$w} mm" : "{$w}×{$h} mm";
    }

    private function chosenShape(Category $category, array $values): ?LabelShape
    {
        $shapeAttr = $category->fieldAttributes()->firstWhere('type', AttributeType::Shape);

        return $shapeAttr && ! blank($values[$shapeAttr->id] ?? null) ? LabelShape::find((int) $values[$shapeAttr->id]) : null;
    }

    private function number(float $v): string
    {
        return rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.');
    }
}
