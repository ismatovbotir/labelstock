<?php

declare(strict_types=1);

namespace App\Livewire\Storefront\Concerns;

use App\Enums\AttributeType;
use App\Models\Attribute;
use App\Models\Category;
use App\Services\QuickOffer;
use App\Support\Packing;
use App\Support\Units;
use Illuminate\Validation\Rule;

/**
 * Items of a quick offer, entered one at a time: the seller fills the form ($draft) and presses "Add"; the item
 * joins the list ($lines) and the form empties for the next one (category, unit and price mode stay).
 *
 * Each draft picks one of the free categories (labels and their sub-categories, thermal paper…) and fills that
 * category's key fields (required ones and the ones in the listing name), quantity, unit, packing, price, note.
 *
 * An item: ['category' => id, 'values' => [attribute id => value], 'quantity', 'unit', 'per_roll', 'per_box',
 * 'price' (of the whole batch, required), 'note'].
 */
trait EditsOfferLines
{
    public const MAX_LINES = 20;

    /** Items added so far. @var list<array<string, mixed>> */
    public array $lines = [];

    /** The item being filled in. @var array<string, mixed> */
    public array $draft = [];

    protected function blankLine(int|string|null $category = null): array
    {
        $category = $this->lineCategory($category) ?? QuickOffer::freeCategories()->first();

        return ['category' => (string) $category?->id, 'values' => $this->lineDefaults($category), 'quantity' => '', 'unit' => Units::forQuantity($category)[0],
            'per_roll' => '', 'per_box' => '', 'price' => '', 'note' => ''];
    }

    /** Starting values of a line: the super admin's defaults for its quick fields (label colour White…). */
    protected function lineDefaults(?Category $category): array
    {
        return $category ? QuickOffer::quickFields($category)
            ->mapWithKeys(fn ($a) => [$a->id => $a->type === AttributeType::Shape ? QuickOffer::defaultShapeId() : \App\Support\FieldDefaults::for($a)])
            ->filter(fn ($v) => $v !== null)->all() : [];
    }

    protected function startDraft(): void
    {
        $this->draft = $this->blankLine();
    }

    /** Check the form, add it to the list and empty it for the next item. */
    public function addLine(): void
    {
        if (count($this->lines) >= self::MAX_LINES) {
            $this->addError('draft', __('Up to :count items in one offer.', ['count' => self::MAX_LINES]));

            return;
        }
        // "1 500 000", "1,500,000" → 1500000; "58,5" → 58.5
        foreach (['quantity', 'price', 'per_roll', 'per_box'] as $k) {
            $this->draft[$k] = self::cleanNumber($this->draft[$k] ?? '');
        }
        foreach ($this->draft['values'] ?? [] as $id => $v) {
            if (is_array($v) && isset($v['w'])) {
                $this->draft['values'][$id] = ['w' => self::cleanNumber($v['w'] ?? ''), 'h' => self::cleanNumber($v['h'] ?? '')];
            }
        }
        $this->validate($this->rulesFor('draft', $this->draft), [], $this->attributesFor('draft', $this->draft));

        $this->lines[] = $this->draft;
        $next = $this->blankLine($this->draft['category']);
        $next['unit'] = $this->draft['unit']; // usually repeats
        $this->draft = $next;
        $this->resetValidation();
        $this->dispatch('offer-line-added');
    }

    public static function cleanNumber(mixed $v): string
    {
        $v = preg_replace('/[\s\x{00A0}\x{202F}\']+/u', '', (string) $v);
        if (preg_match('/^\d{1,3}(,\d{3})+$/', $v)) {
            return str_replace(',', '', $v); // thousands separators
        }

        return str_replace(',', '.', $v);
    }

    public function removeLine(int $i): void
    {
        unset($this->lines[$i]);
        $this->lines = array_values($this->lines);
    }

    /** Back into the form to change it. */
    public function editLine(int $i): void
    {
        if (! isset($this->lines[$i])) {
            return;
        }
        $line = $this->lines[$i];
        $this->removeLine($i);
        $this->draft = $line;
        $this->resetValidation();
    }

    /** Has the seller typed anything into the form? */
    protected function draftStarted(): bool
    {
        // Preset values (label colour White…) alone don't make a started item.
        $defaults = $this->lineDefaults($this->lineCategory($this->draft['category'] ?? null));
        $typed = collect($this->draft['values'] ?? [])->reject(fn ($v, $id) => array_key_exists($id, $defaults) && (string) $defaults[$id] === (string) $v);

        return $typed->flatten()->filter(fn ($v) => filled($v))->isNotEmpty()
            || filled($this->draft['quantity'] ?? null) || filled($this->draft['price'] ?? null);
    }

    /** On send: a filled-in form counts as an item too (checked like "Add", which throws if it isn't valid). */
    protected function takeDraft(): void
    {
        if ($this->draftStarted()) {
            $this->addLine();
        }
    }

    /** A new category empties the form's fields; a new purpose (thermal paper) can change the units. */
    public function updatedDraft(mixed $value, ?string $key = null): void
    {
        if ($key === 'category') {
            $this->draft['values'] = $this->lineDefaults($this->lineCategory($this->draft['category'] ?? null));
        }
        $units = Units::forQuantity($this->lineCategory($this->draft['category'] ?? null), $this->draft['values'] ?? []);
        $this->draft['unit'] = Units::swapWound((string) ($this->draft['unit'] ?? ''), $units);
        if (! in_array($this->draft['unit'], $units, true)) {
            $this->draft['unit'] = $units[0];
        }
    }

    protected function lineCategory(int|string|null $id): ?Category
    {
        return $id ? QuickOffer::freeCategories()->firstWhere('id', (int) $id) : null;
    }

    /** Rules for the list on send (every item was checked when added; checked again here). */
    protected function lineRules(): array
    {
        $rules = ['lines' => ['required', 'array', 'min:1', 'max:'.self::MAX_LINES]];
        foreach ($this->lines as $i => $line) {
            $rules += $this->rulesFor("lines.$i", $line);
        }

        return $rules;
    }

    protected function rulesFor(string $prefix, array $line): array
    {
        $category = $this->lineCategory($line['category'] ?? null);
        $rules = [
            "$prefix.category" => ['required', Rule::in(QuickOffer::freeCategories()->pluck('id')->map(fn ($id) => (string) $id)->all())],
            "$prefix.quantity" => ['required', 'integer', 'min:1', 'max:10000000'],
            "$prefix.unit" => ['required', Rule::in(Units::forQuantity($category, $line['values'] ?? []))],
            // The price of the whole batch, always (no "price on request" in a quick offer).
            "$prefix.price" => ['required', 'numeric', 'min:1', 'max:100000000000'],
            "$prefix.per_roll" => ['nullable', 'integer', 'min:1', 'max:1000000'],
            "$prefix.per_box" => ['nullable', 'integer', 'min:1', 'max:1000000'],
            "$prefix.note" => ['nullable', 'string', 'max:60'],
        ];
        $fields = $category ? QuickOffer::quickFields($category) : collect();
        foreach ($fields as $a) {
            if (! \App\Support\DependentFields::active($fields, $a, $line['values'] ?? [])) {
                continue;
            }
            $rules += \App\Support\DependentFields::parentCode($a->code) && ! \App\Support\DependentFields::hiddenByOption($a->code)
                ? ["$prefix.values.{$a->id}" => ['required', 'string', 'max:40', 'regex:/^[\pL\pN #.\-\/·]+$/u']] // shown only when needed
                : $this->quickFieldRules("$prefix.values.{$a->id}", $a);
        }

        return $rules;
    }

    private function quickFieldRules(string $key, Attribute $a): array
    {
        $need = $a->is_required ? 'required' : 'nullable';

        return match ($a->type) {
            AttributeType::Size => [
                "$key.w" => [$need, 'numeric', 'min:5', 'max:1000'],
                "$key.h" => ['nullable', 'numeric', 'min:5', 'max:1000'],
            ],
            AttributeType::Select => [$key => [$need, 'integer', Rule::in($a->options->pluck('id')->all())]],
            AttributeType::Shape => [$key => ['nullable', 'integer', Rule::in(\App\Models\LabelShape::active()->pluck('id')->all())]],
            AttributeType::Number => [$key => [$need, 'numeric', 'min:0', 'max:100000000']],
            default => [$key => [$need, 'string', 'max:120']],
        };
    }

    protected function lineAttributes(): array
    {
        $names = [];
        foreach ($this->lines as $i => $line) {
            $names += $this->attributesFor("lines.$i", $line);
        }

        return $names;
    }

    protected function attributesFor(string $prefix, array $line): array
    {
        $names = ["$prefix.quantity" => __('Quantity'), "$prefix.price" => __('Price for the whole batch'), "$prefix.unit" => __('Unit'),
            "$prefix.category" => __('Category'), "$prefix.per_roll" => Units::wound(Units::for($this->lineCategory($line['category'] ?? null), $line['values'] ?? [])) === 'stacks' ? __('In a stack') : __('In a roll'), "$prefix.per_box" => __('In a box')];
        foreach (($category = $this->lineCategory($line['category'] ?? null)) ? QuickOffer::quickFields($category) : [] as $a) {
            $names["$prefix.values.{$a->id}"] = $names["$prefix.values.{$a->id}.w"] = $a->t('name');
        }

        return $names;
    }

    /** One added item as short text for the list. */
    protected function lineSummary(array $line): array
    {
        $category = $this->lineCategory($line['category'] ?? null);
        $parts = [];
        $fields = $category ? QuickOffer::quickFields($category) : collect();
        foreach ($fields as $a) {
            $v = $line['values'][$a->id] ?? null;
            if (! \App\Support\DependentFields::active($fields, $a, $line['values'] ?? [])) {
                continue;
            }
            $parts[] = match ($a->type) {
                AttributeType::Shape => $category ? QuickOffer::lineShape($category, $line)?->label() : null,
                AttributeType::Size => is_array($v) && filled($v['w'] ?? null)
                    ? ($category && QuickOffer::lineShape($category, $line)?->isRound() ? 'Ø'.$v['w']
                        : $v['w'].(filled($v['h'] ?? null) && ! ($category && QuickOffer::lineShape($category, $line)?->hasSingleSize()) ? '×'.$v['h'] : '')).' mm' : null,
                AttributeType::Select => filled($v) ? $a->options->firstWhere('id', (int) $v)?->t('value') : null,
                default => filled($v) ? trim($v.' '.($a->unit ? __($a->unit) : '')) : null,
            };
        }
        $unitPrice = QuickOffer::unitPrice($line);

        return [
            'category' => $category?->t('name'),
            'specs' => implode(' · ', array_filter($parts)),
            'amount' => number_format((int) $line['quantity'], 0, '.', ' ').' '.__($line['unit'])
                .(filled($line['per_roll'] ?? null) ? ' · '.(Units::wound(Units::for($category, $line['values'] ?? [])) === 'stacks' ? __('In a stack') : __('In a roll')).': '.$line['per_roll'] : '')
                .(filled($line['per_box'] ?? null) ? ' · '.__('In a box').': '.$line['per_box'] : ''),
            'price' => $unitPrice ? Packing::money((float) $line['price'], 'UZS').' UZS '.__('for all')
                .' (≈ '.Packing::money($unitPrice, 'UZS').' '.__('per :unit', ['unit' => __('unit.'.$line['unit'])]).')' : '',
            'note' => $line['note'] ?? '',
        ];
    }

    /** What the item partial needs: the free categories, each one's quick fields, and the list as text. */
    protected function lineOptions(): array
    {
        $categories = QuickOffer::freeCategories();

        return [
            'lineCategories' => $categories,
            'lineFields' => $categories->mapWithKeys(fn (Category $c) => [$c->id => QuickOffer::quickFields($c)]),
            'lineShapes' => \App\Models\LabelShape::active()->get(),
            'summaries' => array_map(fn ($l) => $this->lineSummary($l), $this->lines),
        ];
    }
}
