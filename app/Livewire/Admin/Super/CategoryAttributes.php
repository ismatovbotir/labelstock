<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Contracts\CatalogTranslator;
use App\Enums\AttributeType;
use App\Livewire\Concerns\TranslatesWithClaude;
use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\Category;
use App\Models\Concerns\HasTranslations;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** One category's page: its attributes, their options (in every language) and the listing-name pattern. */
#[Layout('components.layouts.admin')]
class CategoryAttributes extends Component
{
    use TranslatesWithClaude;

    public Category $category;

    public ?int $editingId = null;

    /** @var array<string, string> locale => attribute name */
    public array $names = [];

    public string $code = '';

    public string $type = 'select';

    public string $unit = '';

    /** @var list<array<string, mixed>> each: ['id' => ?int, 'uz' => .., 'en' => .., 'ru' => .., 'zh' => ..] */
    public array $optionRows = [];

    public bool $is_required = false;

    public bool $is_filterable = true;

    public bool $in_name = false;

    /**
     * Value new listing forms start with. Select: the option's Uzbek text; multiple choice: a list of them;
     * number / text: the value. '' or [] = no default.
     */
    public string|array $defaultValue = '';

    /** Step of the seller's form: '' = automatic, '1' = what is it, '2' = details. */
    public string $form_step = '';

    /** item = identifies the global item (labels); batch = this lot only. */
    public string $role = 'batch';

    public ?string $translateNotice = null;

    public function mount(Category $category): void
    {
        $this->authorize('manage-catalog');
        $this->category = $category;
        $this->resetForm();
        // Opened from the Parameters overview: go straight to that parameter's editor.
        if (($id = request()->integer('edit')) && ($attribute = $category->attributes()->find($id))) {
            $this->edit($attribute);
        }
    }

    public function updatedNamesUz(string $value): void
    {
        if ($this->editingId === null) {
            $this->code = Str::slug(Str::ascii($value), '_');
        }
    }

    public function addOption(): void
    {
        $this->optionRows[] = ['id' => null, ...self::blankTranslations()];
    }

    public function removeOption(int $index): void
    {
        unset($this->optionRows[$index]);
        $this->optionRows = array_values($this->optionRows);
    }

    public function edit(Attribute $attribute): void
    {
        abort_unless($attribute->category_id === $this->category->id, 404);

        $this->editingId = $attribute->id;
        $this->names = $attribute->translationsOf('name');
        $this->code = $attribute->code;
        $this->type = $attribute->type->value;
        $this->unit = (string) $attribute->unit;
        $this->optionRows = $attribute->options
            ->map(fn (AttributeOption $o) => ['id' => $o->id, ...$o->translationsOf('value')])
            ->all() ?: [['id' => null, ...self::blankTranslations()]];
        $this->is_required = $attribute->is_required;
        $this->is_filterable = $attribute->is_filterable;
        $this->in_name = $attribute->in_name;
        $this->form_step = (string) ($attribute->form_step ?? '');
        $this->role = $attribute->role ?: 'batch';
        $default = \App\Support\FieldDefaults::for($attribute);
        $this->defaultValue = match (true) {
            $default === null => $attribute->type === AttributeType::Multi ? [] : '',
            $attribute->type === AttributeType::Select => (string) $attribute->options->firstWhere('id', $default)?->getRawOriginal('value'),
            $attribute->type === AttributeType::Multi => $attribute->options->whereIn('id', $default)->map(fn ($o) => $o->getRawOriginal('value'))->values()->all(),
            default => (string) $default,
        };
        $this->translateNotice = null;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->resetValidation();
    }

    public function translate(CatalogTranslator $translator): void
    {
        $category = $this->category->t('name', 'en') ?? $this->category->name;
        $fields = ['name' => ['values' => $this->names, 'context' => "attribute (field label) for products in category \"{$category}\""]];

        if (AttributeType::tryFrom($this->type)?->hasOptions()) {
            $attr = $this->names['en'] ?: $this->names['uz'];
            foreach ($this->optionRows as $i => $row) {
                $fields["opt{$i}"] = [
                    'values' => collect($row)->except('id')->all(),
                    'context' => "dropdown option of attribute \"{$attr}\" in category \"{$category}\"",
                ];
            }
        }

        $filled = $this->fillMissingTranslations($translator, $fields);
        $this->names = $filled['name'];

        foreach ($this->optionRows as $i => $row) {
            if (isset($filled["opt{$i}"])) {
                $this->optionRows[$i] = ['id' => $row['id'], ...$filled["opt{$i}"]];
            }
        }
    }

    public function save(): void
    {
        $isSelect = (bool) AttributeType::tryFrom($this->type)?->hasOptions();

        $this->validate([
            'names.uz' => ['required', 'string', 'max:60'],
            'names.*' => ['nullable', 'string', 'max:60'],
            'code' => [
                'required', 'alpha_dash', 'max:60',
                Rule::unique('attributes', 'code')->where('category_id', $this->category->id)->ignore($this->editingId),
                // A sub-category inherits its parent's fields, so codes must not repeat along the branch.
                Rule::notIn($this->category->relatedAttributeCodes()),
            ],
            'type' => ['required', Rule::enum(AttributeType::class)],
            'unit' => ['nullable', 'string', 'max:20'],
            'optionRows' => [Rule::requiredIf($isSelect), 'array'],
            'optionRows.*.uz' => [Rule::requiredIf($isSelect), 'nullable', 'string', 'max:120', 'distinct'],
            ...collect(HasTranslations::otherLocales())->mapWithKeys(fn ($l) => ["optionRows.*.{$l}" => ['nullable', 'string', 'max:120']])->all(),
            'is_required' => ['boolean'],
            'is_filterable' => ['boolean'],
            'in_name' => ['boolean'],
            'form_step' => ['nullable', 'in:1,2'],
            'role' => ['required', 'in:item,batch'],
            'defaultValue' => match ($this->type) {
                'number' => ['nullable', 'numeric'],
                'text' => ['nullable', 'string', 'max:120'],
                'multiselect' => ['array'],
                default => ['nullable'],
            },
        ], attributes: ['optionRows.*.uz' => __('Option')]);

        DB::transaction(function () use ($isSelect): void {
            $attribute = $this->editingId
                ? $this->category->attributes()->findOrFail($this->editingId)
                : new Attribute(['category_id' => $this->category->id, 'sort' => $this->category->attributes()->max('sort') + 1]);

            $wasInName = (bool) $attribute->in_name;
            $attribute->fill([
                'code' => $this->code,
                'type' => $this->type,
                'unit' => $this->unit ?: null,
                'is_required' => $this->is_required,
                'is_filterable' => $this->is_filterable,
                'in_name' => $this->in_name,
                'form_step' => $this->form_step === '' ? null : (int) $this->form_step,
                'role' => $this->category->usesItems() ? $this->role : 'batch',
            ]);
            $attribute->setTranslations('name', $this->names);

            if ($attribute->in_name && ! $wasInName) {
                $attribute->name_order = (int) $this->category->attributes()->max('name_order') + 1;
            } elseif (! $attribute->in_name) {
                $attribute->name_order = null;
            }

            $attribute->save();

            $isSelect ? $this->syncOptions($attribute) : $attribute->options()->delete();
            $attribute->default_value = $this->defaultToStore($attribute);
            $attribute->save();
            $this->normalizeNameOrder();
        });

        session()->flash('status', __('Attribute saved.'));
        $this->redirectRoute('admin.categories.attributes', $this->category, navigate: true);
    }

    public function delete(Attribute $attribute): void
    {
        abort_unless($attribute->category_id === $this->category->id, 404);

        $attribute->delete();
        $this->normalizeNameOrder();
        session()->flash('status', __('Attribute “:name” deleted.', ['name' => $attribute->t('name')]));
        $this->redirectRoute('admin.categories.attributes', $this->category, navigate: true);
    }

    /** Move an attribute one step earlier (-1) or later (+1) in the generated name. */
    public function moveInName(int $attributeId, int $direction): void
    {
        $ordered = $this->category->nameAttributes()->get()->values();
        $i = $ordered->search(fn (Attribute $a) => $a->id === $attributeId);
        $j = $i === false ? false : $i + ($direction < 0 ? -1 : 1);

        if ($i === false || ! isset($ordered[$j])) {
            return;
        }

        DB::transaction(function () use ($ordered, $i, $j): void {
            [$a, $b] = [$ordered[$i], $ordered[$j]];
            [$a->name_order, $b->name_order] = [$b->name_order, $a->name_order];
            $a->save();
            $b->save();
        });

        $this->category->unsetRelation('nameAttributes');
    }

    /** Keep option ids (listings reference them): update kept rows, create new, delete removed. */
    /** What goes into attributes.default_value for the value chosen in the form. */
    private function defaultToStore(Attribute $attribute): mixed
    {
        $byText = fn (string $uz) => $attribute->options()->get()->first(fn ($o) => $o->getRawOriginal('value') === trim($uz))?->id;

        return match ($attribute->type) {
            AttributeType::Select => is_string($this->defaultValue) && $this->defaultValue !== '' ? $byText($this->defaultValue) : null,
            AttributeType::Multi => array_values(array_filter(array_map($byText, (array) $this->defaultValue))) ?: null,
            AttributeType::Number => is_string($this->defaultValue) && is_numeric($this->defaultValue) ? $this->defaultValue + 0 : null,
            AttributeType::Text => is_string($this->defaultValue) && trim($this->defaultValue) !== '' ? trim($this->defaultValue) : null,
            default => null,
        };
    }

    private function syncOptions(Attribute $attribute): void
    {
        $rows = collect($this->optionRows)->filter(fn ($r) => trim((string) ($r['uz'] ?? '')) !== '')->values();
        $keepIds = $rows->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();

        $attribute->options()->whereNotIn('id', $keepIds)->delete();

        foreach ($rows as $sort => $row) {
            $option = $row['id'] ? $attribute->options()->findOrNew((int) $row['id']) : new AttributeOption;
            $option->attribute_id = $attribute->id;
            $option->sort = $sort;
            $option->setTranslations('value', collect($row)->except('id')->map(fn ($v) => trim((string) $v))->all());
            $option->save();
        }
    }

    private function normalizeNameOrder(): void
    {
        $this->category->nameAttributes()->get()->values()
            ->each(fn (Attribute $a, int $i) => $a->name_order !== $i + 1 && $a->update(['name_order' => $i + 1]));
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'code', 'type', 'unit', 'is_required', 'is_filterable', 'in_name', 'form_step', 'role', 'defaultValue', 'translateNotice']);
        $this->names = self::blankTranslations();
        $this->optionRows = [['id' => null, ...self::blankTranslations()]];
    }

    public function render(): View
    {
        $attributes = $this->category->attributes()->with('options')->get();
        $nameParts = $attributes->where('in_name', true)->sortBy('name_order')->values();

        return view('livewire.admin.super.category-attributes', [
            'fieldList' => $attributes,
            'nameParts' => $nameParts,
            'inherited' => $this->category->fieldAttributes()->where('category_id', '!=', $this->category->id)->values(),
            'namePattern' => $this->category->nameFieldAttributes(),
            'parent' => $this->category->parent,
            'types' => AttributeType::cases(),
            'listingsCount' => $this->category->listings()->count(),
            'locales' => config('labelstock.locales'),
        ])->title($this->category->t('name'));
    }
}
