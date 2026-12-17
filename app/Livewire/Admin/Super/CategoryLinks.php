<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Enums\AttributeType;
use App\Models\Category;
use App\Models\CategoryLink;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Super admin: related categories ("goes well with"). E.g. on thermal transfer label pages show ribbons and
 * thermal transfer printers. Each rule: source category (+ optional option) → target category (+ optional option).
 */
#[Layout('components.layouts.admin')]
class CategoryLinks extends Component
{
    public string $category_id = '';

    public string $when_option_id = '';

    public string $target_category_id = '';

    public string $target_option_id = '';

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('manage-catalog');
    }

    public function updatedCategoryId(): void
    {
        $this->when_option_id = '';
    }

    public function updatedTargetCategoryId(): void
    {
        $this->target_option_id = '';
    }

    public function add(): void
    {
        $this->authorize('manage-catalog');
        $this->validate([
            'category_id' => ['required', Rule::exists('categories', 'id')],
            'target_category_id' => ['required', Rule::exists('categories', 'id'), 'different:category_id'],
            'when_option_id' => ['nullable', Rule::in($this->optionGroups($this->category_id)->flatMap(fn ($g) => array_keys($g['options']))->all())],
            'target_option_id' => ['nullable', Rule::in($this->optionGroups($this->target_category_id)->flatMap(fn ($g) => array_keys($g['options']))->all())],
        ], [], ['category_id' => __('On pages of'), 'target_category_id' => __('Show')]);

        $data = [
            'category_id' => (int) $this->category_id,
            'when_option_id' => $this->when_option_id !== '' ? (int) $this->when_option_id : null,
            'target_category_id' => (int) $this->target_category_id,
            'target_option_id' => $this->target_option_id !== '' ? (int) $this->target_option_id : null,
        ];
        if (CategoryLink::where($data)->exists()) {
            $this->addError('target_category_id', __('This link already exists.'));

            return;
        }
        CategoryLink::create($data + ['sort' => (int) CategoryLink::max('sort') + 1]);
        $this->reset(['when_option_id', 'target_category_id', 'target_option_id']);
        $this->notice = __('Link added.');
    }

    public function toggle(int $id): void
    {
        $this->authorize('manage-catalog');
        $link = CategoryLink::findOrFail($id);
        $link->update(['is_active' => ! $link->is_active]);
    }

    public function delete(int $id): void
    {
        $this->authorize('manage-catalog');
        CategoryLink::findOrFail($id)->delete();
        $this->notice = __('Link deleted.');
    }

    /**
     * Choice fields of a category (its own and inherited) with their options, for "only when / only with".
     *
     * @return Collection<int, array{label: string, options: array<int, string>}>
     */
    private function optionGroups(string|int|null $categoryId): Collection
    {
        $category = $categoryId ? Category::find($categoryId) : null;

        return ($category?->fieldAttributes() ?? collect())
            ->filter(fn ($a) => in_array($a->type, [AttributeType::Select, AttributeType::Multi], true) && $a->options->isNotEmpty())
            ->map(fn ($a) => ['label' => $a->t('name'), 'options' => $a->options->mapWithKeys(fn ($o) => [$o->id => $o->t('value')])->all()])
            ->values();
    }

    public function render(): View
    {
        $categories = Category::query()->whereNull('parent_id')->ordered()->with('children')->get();

        return view('livewire.admin.super.category-links', [
            'categories' => $categories,
            'whenGroups' => $this->optionGroups($this->category_id),
            'targetGroups' => $this->optionGroups($this->target_category_id),
            'links' => CategoryLink::with(['category', 'whenOption.attribute', 'targetCategory', 'targetOption.attribute'])
                ->orderBy('category_id')->orderBy('sort')->get()->groupBy('category_id'),
        ])->title(__('Related categories'));
    }
}
