<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Contracts\CatalogTranslator;
use App\Enums\SaleMode;
use App\Livewire\Concerns\TranslatesWithClaude;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Categories extends Component
{
    use TranslatesWithClaude;

    public ?int $editingId = null;

    /** @var array<string, string> locale => name */
    public array $names = [];

    /** @var array<string, string> locale => listing-name prefix */
    public array $prefixes = [];

    public string $slug = '';

    /** Parent category: a sub-category inherits all of the parent's fields. */
    public ?int $parent_id = null;

    public bool $is_primary = false;

    /** stock = surplus lots with dates (labels); sale = regular sale. Sub-categories follow the parent. */
    public string $sale_mode = 'sale';

    /** Paid category: listings need the seller subscription (labels are free). */
    public bool $requires_subscription = true;

    /** Listings are batches of global items (labels). */
    public bool $uses_items = false;

    public bool $prefix_in_name = true;

    /** soliq.uz class code (MXIK) new listings in this category start with. */
    public string $default_class_code = '';

    public string $default_package_code = '';

    public bool $is_active = true;

    public int $sort = 0;

    public ?string $translateNotice = null;

    public function mount(): void
    {
        $this->authorize('manage-catalog');
        $this->names = self::blankTranslations();
        $this->prefixes = self::blankTranslations();
    }

    public function updatedNamesUz(string $value): void
    {
        if ($this->editingId === null) {
            $this->slug = Str::slug($value);
        }
    }

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->editingId = $category->id;
        $this->names = $category->translationsOf('name');
        $this->prefixes = $category->translationsOf('listing_prefix');
        $this->fill($category->only(['slug', 'is_primary', 'is_active', 'sort', 'parent_id']));
        $this->sale_mode = $category->sale_mode->value;
        $this->requires_subscription = $category->requires_subscription;
        $this->uses_items = $category->uses_items;
        $this->prefix_in_name = $category->prefix_in_name;
        $this->default_class_code = (string) $category->default_class_code;
        $this->default_package_code = (string) $category->default_package_code;
        $this->translateNotice = null;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->reset(['editingId', 'slug', 'parent_id', 'is_primary', 'sale_mode', 'requires_subscription', 'uses_items', 'prefix_in_name', 'default_class_code', 'default_package_code', 'is_active', 'sort', 'translateNotice']);
        $this->mount();
        $this->resetValidation();
    }

    public function translate(CatalogTranslator $translator): void
    {
        $filled = $this->fillMissingTranslations($translator, [
            'name' => ['values' => $this->names, 'context' => 'product category name (menu item)'],
            'prefix' => ['values' => $this->prefixes, 'context' => 'first word of generated listing titles in this category, singular noun'],
        ]);
        $this->names = $filled['name'];
        $this->prefixes = $filled['prefix'];
    }

    public function save(): void
    {
        $this->default_class_code = preg_replace('/\D+/', '', $this->default_class_code); // pasted with spaces or dashes
        $this->default_package_code = preg_replace('/\D+/', '', $this->default_package_code);
        $this->validate([
            'default_class_code' => ['nullable', 'digits:17'],
            'default_package_code' => ['nullable', 'digits_between:1,20'],
            'names.uz' => ['required', 'string', 'max:80'],
            'names.*' => ['nullable', 'string', 'max:80'],
            'prefixes.*' => ['nullable', 'string', 'max:40'],
            'slug' => ['required', 'alpha_dash', 'max:80', Rule::unique('categories', 'slug')->ignore($this->editingId)],
            'is_primary' => ['boolean'],
            'sale_mode' => ['required', Rule::enum(SaleMode::class)],
            'requires_subscription' => ['boolean'],
            'uses_items' => ['boolean'],
            'prefix_in_name' => ['boolean'],
            'is_active' => ['boolean'],
            'sort' => ['integer', 'min:0', 'max:9999'],
            // One level deep: a parent must itself be a top-level category, and a category with children can't become a child.
            'parent_id' => ['nullable', Rule::exists('categories', 'id')->whereNull('parent_id'), Rule::notIn(array_filter([$this->editingId]))],
        ]);
        if ($this->parent_id && $this->editingId && Category::where('parent_id', $this->editingId)->exists()) {
            $this->addError('parent_id', __('This category has sub-categories, so it can\'t have a parent.'));

            return;
        }

        $category = $this->editingId ? Category::findOrFail($this->editingId) : new Category;
        $category->fill(['slug' => $this->slug, 'parent_id' => $this->parent_id ?: null, 'is_primary' => $this->is_primary, 'sale_mode' => $this->sale_mode, 'requires_subscription' => $this->requires_subscription, 'uses_items' => $this->uses_items, 'prefix_in_name' => $this->prefix_in_name, 'default_class_code' => $this->default_class_code ?: null, 'default_package_code' => $this->default_package_code ?: null, 'is_active' => $this->is_active, 'sort' => $this->sort]);
        $category->setTranslations('name', $this->names);
        $category->setTranslations('listing_prefix', $this->prefixes);
        $category->listing_prefix = trim((string) $category->listing_prefix) ?: null;
        $category->save();

        session()->flash('status', __('Category “:name” saved. It appears in the sidebar.', ['name' => $category->t('name')]));
        $this->redirectRoute('admin.categories', navigate: true);
    }

    public function delete(int $id): void
    {
        $category = Category::findOrFail($id);
        if ($category->children()->exists()) {
            $this->addError('delete', __('“:name” has sub-categories. Move or delete them first.', ['name' => $category->t('name')]));

            return;
        }

        if ($category->listings()->exists()) {
            $this->addError('delete', __('“:name” has listings and can\'t be deleted. Deactivate it instead.', ['name' => $category->t('name')]));

            return;
        }

        $category->delete();
        session()->flash('status', __('Category deleted.'));
        $this->redirectRoute('admin.categories', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.admin.super.categories', [
            // Top-level categories, each followed by its sub-categories.
            'categories' => Category::whereNull('parent_id')->ordered()->withCount(['attributes', 'listings'])
                ->with(['children' => fn ($q) => $q->withCount(['attributes', 'listings'])])->get()
                ->flatMap(fn (Category $c) => collect([$c])->merge($c->children)),
            'parents' => Category::whereNull('parent_id')->when($this->editingId, fn ($q) => $q->whereKeyNot($this->editingId))->ordered()->get(),
            'locales' => config('labelstock.locales'),
            'saleModes' => SaleMode::cases(),
        ])->title(__('Categories'));
    }
}
