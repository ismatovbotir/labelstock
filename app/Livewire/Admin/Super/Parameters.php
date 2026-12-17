<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Models\Category;
use App\Models\ListingAttributeValue;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Super admin: every category's parameters with their values in one list, searchable, each linked to its editor. */
#[Layout('components.layouts.admin')]
#[Title('Parameters')]
class Parameters extends Component
{
    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'c')]
    public string $categorySlug = '';

    public function mount(): void
    {
        $this->authorize('manage-catalog');
    }

    public function render(): View
    {
        $all = Category::with(['attributes' => fn ($q) => $q->orderBy('sort')->with('options'), 'parent'])
            ->orderByRaw('coalesce(parent_id, id), parent_id is not null, sort')->get();

        // How many listings use each option, to see which values matter.
        $used = ListingAttributeValue::query()->whereNotNull('attribute_option_id')
            ->selectRaw('attribute_option_id, count(distinct listing_id) as n')->groupBy('attribute_option_id')
            ->pluck('n', 'attribute_option_id');

        $needle = mb_strtolower(trim($this->search));
        $matches = fn (?string ...$texts) => $needle === '' || collect($texts)->contains(fn ($t) => str_contains(mb_strtolower((string) $t), $needle));
        $texts = fn ($model, string $field) => [$model->getRawOriginal($field), ...array_values((array) $model->{$field.'_i18n'})];

        $categories = $all
            ->filter(fn (Category $c) => $this->categorySlug === '' || $c->slug === $this->categorySlug || $c->parent?->slug === $this->categorySlug)
            ->map(function (Category $c) use ($matches, $texts) {
                $attributes = $c->attributes->filter(fn ($a) => $matches($a->code, ...$texts($a, 'name'))
                    || $a->options->contains(fn ($o) => $matches(...$texts($o, 'value'))));

                return ['category' => $c, 'attributes' => $attributes];
            })
            ->filter(fn ($row) => $row['attributes']->isNotEmpty() || ($needle === '' && $this->categorySlug !== ''))
            ->values();

        return view('livewire.admin.super.parameters', [
            'categories' => $categories,
            'tops' => $all->whereNull('parent_id'),
            'used' => $used,
            'total' => $categories->sum(fn ($r) => $r['attributes']->count()),
        ]);
    }
}
