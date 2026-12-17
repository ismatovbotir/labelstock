<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Attribute;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingAttributeValue;
use Illuminate\Support\Facades\Cache;

/**
 * The home page's "find by spec" panel: the sizes, cores, materials and paper widths that live batches actually have,
 * each with its count and a link to the filtered catalog. Only real stock is offered (no empty results). Cached 5 min.
 */
final class HomeFinder
{
    /** @return list<array{key: string, label: string, chips: list<array{label: string, count: int, url: string}>}> */
    public function tabs(): array
    {
        return Cache::remember('home.finder.'.app()->getLocale(), 300, fn () => array_values(array_filter([
            $this->sizes(),
            $this->options('labels', 'core', __('Core')),
            $this->options('labels', 'material', __('Material')),
            $this->numbers('thermal-paper', 'paper_width', __('Paper width'), 'mm'),
        ])));
    }

    private function category(string $slug): ?Category
    {
        return Category::whereNull('parent_id')->where('slug', $slug)->where('is_active', true)->first();
    }

    /** Live batches of the category and its sub-categories. */
    private function live(Category $category)
    {
        $ids = Category::where('id', $category->id)->orWhere('parent_id', $category->id)->pluck('id');

        return Listing::visibleOnStorefront()->whereIn('category_id', $ids)->select('listings.id');
    }

    private function attribute(Category $category, string $code): ?Attribute
    {
        return Attribute::where('category_id', $category->id)->where('code', $code)->first();
    }

    private function sizes(): ?array
    {
        $category = $this->category('labels');
        $attribute = $category ? $this->attribute($category, 'size') : null;
        if (! $attribute) {
            return null;
        }
        $chips = ListingAttributeValue::where('attribute_id', $attribute->id)->whereIn('listing_id', $this->live($category))
            ->whereNotNull('value_number')
            ->selectRaw('value_number as w, value_number_2 as h, count(*) as c')->groupBy('value_number', 'value_number_2')
            ->orderByDesc('c')->orderBy('value_number')->limit(10)->get()
            ->map(function ($row) use ($category) {
                $w = $this->num($row->w);
                $h = $this->num($row->h ?? $row->w);

                return [
                    'label' => $w === $h && $row->h === null ? "Ø{$w}" : "{$w}×{$h}",
                    'count' => (int) $row->c,
                    'url' => lroute('catalog.category', $category).'?'.http_build_query(['r' => [
                        'size_w' => ['min' => $w, 'max' => $w], 'size_h' => ['min' => $h, 'max' => $h],
                    ]]),
                ];
            })->all();

        return $chips ? ['key' => 'size', 'label' => __('Label size, mm'), 'chips' => $chips] : null;
    }

    private function options(string $slug, string $code, string $label): ?array
    {
        $category = $this->category($slug);
        $attribute = $category ? $this->attribute($category, $code) : null;
        if (! $attribute) {
            return null;
        }
        $counts = ListingAttributeValue::where('attribute_id', $attribute->id)->whereIn('listing_id', $this->live($category))
            ->whereNotNull('attribute_option_id')->groupBy('attribute_option_id')
            ->selectRaw('attribute_option_id as k, count(*) as c')->pluck('c', 'k');
        $chips = $attribute->options()->orderBy('sort')->get()
            ->filter(fn ($o) => ($counts[$o->id] ?? 0) > 0)
            ->sortByDesc(fn ($o) => $counts[$o->id])
            ->map(fn ($o) => [
                'label' => $o->t('value'),
                'count' => (int) $counts[$o->id],
                'url' => lroute('catalog.category', $category).'?'.http_build_query(['f' => [$code => [$o->id]]]),
            ])->values()->all();

        return $chips ? ['key' => $code, 'label' => $label, 'chips' => $chips] : null;
    }

    private function numbers(string $slug, string $code, string $label, string $unit): ?array
    {
        $category = $this->category($slug);
        $attribute = $category ? $this->attribute($category, $code) : null;
        if (! $attribute) {
            return null;
        }
        $chips = ListingAttributeValue::where('attribute_id', $attribute->id)->whereIn('listing_id', $this->live($category))
            ->whereNotNull('value_number')->selectRaw('value_number as v, count(*) as c')->groupBy('value_number')
            ->orderByDesc('c')->orderBy('value_number')->limit(10)->get()
            ->map(fn ($row) => [
                'label' => $this->num($row->v).' '.__($unit),
                'count' => (int) $row->c,
                'url' => lroute('catalog.category', $category).'?'.http_build_query(['r' => [$code => ['min' => $this->num($row->v), 'max' => $this->num($row->v)]]]),
            ])->all();

        return $chips ? ['key' => $code, 'label' => $label, 'chips' => $chips] : null;
    }

    private function num(mixed $v): string
    {
        return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    }
}
