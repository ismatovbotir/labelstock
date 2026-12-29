<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Enums\AttributeType;
use App\Enums\SaleMode;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\LabelShape;
use App\Models\Listing;
use App\Support\LabelDrawing;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;

/**
 * Fields and validation shared by every listing form: the category's attributes,
 * the name suffix, stock and price. The name and slug are generated, never typed.
 */
trait ListingFields
{
    public ?int $category_id = null;

    /** @var array<int|string, mixed> attribute_id => value */
    public array $values = [];

    public string $name_suffix = '';

    /** soliq.uz product class code (MXIK / ИКПУ, 17 digits) and package code; optional. */
    public string $class_code = '';

    /** Roll goods: how the batch is sold (roll / box / whole batch), App\Support\SellTerms. */
    public string $sell_by = \App\Support\SellTerms::DEFAULT;

    public string $package_code = '';

    /** The seller's own code for this batch in their ERP / 1C / accounting system (optional, private). */
    public string $erp_code = '';

    public int|string $quantity = '';

    public string $unit = 'rolls';


    /** Price for the whole batch as typed: sets the price per unit (batch ÷ quantity). Not stored. */
    public string $batch_price = '';

    /** Brand / producer typed after picking "Other", by attribute id. @var array<int|string, string> */
    public array $otherTexts = [];

    /** The unit the batch was saved with (an older unit stays selectable while editing it). */
    #[\Livewire\Attributes\Locked]
    public ?string $originalUnit = null;

    /** Labels: the global item picked in step 1 (its item parameters are then locked). */
    public ?int $itemId = null;


    public bool $price_on_request = false;

    public float|string|null $price = null;

    public string $currency = 'UZS';

    /** @var array<string, string|float|null> the seller's own prices for other units (box, carton…), by unit */
    public array $unit_prices = [];

    public int|string|null $pcs_per_roll = null;

    public int|string|null $rolls_per_box = null;

    public int|string|null $pcs_per_box = null;

    public int|string|null $boxes_per_carton = null;



    public string $description = '';

    /** The form in steps: 1 what is it, 2 details, 3 quantity and price, 4 check and send. */
    public int $formStep = 1;

    /** Furthest step reached on a new item (steps up to it can be reopened). */
    public int $stepReached = 1;

    public const STEP_SPECS = 1;

    public const STEP_DETAILS = 2;

    public const STEP_AMOUNT = 3;

    public const STEP_CHECK = 4;

    /** Fields of the amount step (quantity, unit, packing, price, dates). */
    private const AMOUNT_KEYS = ['quantity', 'unit', 'price_on_request', 'price', 'currency', 'unit_prices',
        'pcs_per_roll', 'rolls_per_box', 'pcs_per_box', 'boxes_per_carton'];

    /** Editing an existing listing: every step opens directly (as tabs). */
    abstract protected function editingExisting(): bool;

    /** Step of an attribute; a dependent field (black mark step, colour code…) follows its parent. */
    public function stepOf(Attribute $attribute): int
    {
        $parent = \App\Support\DependentFields::parent($this->fields, $attribute->code);

        // Fields one option hides (core on fan-fold labels, liner colour) keep their own step.
        return ($parent && ! \App\Support\DependentFields::hiddenByOption($attribute->code) ? $parent : $attribute)->formStep();
    }

    /** @return \Illuminate\Support\Collection<int, Attribute> */
    public function fieldsOfStep(int $step): \Illuminate\Support\Collection
    {
        return $this->fields->filter(fn (Attribute $a) => $this->stepOf($a) === $step)->values();
    }

    /** The steps this category has (no "Details" step when every field is in step 1), with their titles. */
    #[Computed]
    public function steps(): array
    {
        $steps = [self::STEP_SPECS => __('What is it?')];
        if ($this->fieldsOfStep(self::STEP_DETAILS)->isNotEmpty()) {
            $steps[self::STEP_DETAILS] = __('Details');
        }

        return $steps + [self::STEP_AMOUNT => __('Quantity and price'), self::STEP_CHECK => __('Check and send')];
    }

    public function canOpenStep(int $step): bool
    {
        return isset($this->steps[$step]) && ($this->editingExisting() || $step <= $this->stepReached);
    }

    public function goStep(int $step): void
    {
        if ($this->canOpenStep($step)) {
            $this->formStep = $step;
        }
    }

    /** Check this step's fields, then move on. */
    public function nextStep(): void
    {
        $this->normalizeSizes();
        $this->normalizeTaxCodes();
        $this->syncUnit();
        $this->price_on_request = false; // older listings saved "on request" must get a price now
        $this->fillPriceFromOtherUnit();
        $this->dispatch('form-errors', count: 0);
        $rules = array_intersect_key($this->listingRules(), array_flip($this->stepKeys($this->formStep)));
        try {
            $this->validate($rules);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->dispatch('form-errors', count: count($e->errors()));
            throw $e;
        }
        $keys = array_keys($this->steps);
        $next = $keys[array_search($this->formStep, $keys, true) + 1] ?? self::STEP_CHECK;
        $this->formStep = $next;
        $this->stepReached = max($this->stepReached, $next);
        $this->dispatch('form-step');
    }

    public function previousStep(): void
    {
        $keys = array_keys($this->steps);
        $this->formStep = $keys[max(0, array_search($this->formStep, $keys, true) - 1)] ?? self::STEP_SPECS;
        $this->dispatch('form-step');
    }

    /** Rule keys checked in a step. @return list<string> */
    private function stepKeys(int $step): array
    {
        $all = array_keys($this->listingRules());
        if ($step === self::STEP_AMOUNT) {
            return array_values(array_filter($all, fn ($k) => in_array(explode('.', $k)[0], self::AMOUNT_KEYS, true)));
        }
        if (in_array($step, [self::STEP_SPECS, self::STEP_DETAILS], true)) {
            $ids = $this->fieldsOfStep($step)->pluck('id')->map(fn ($id) => (string) $id)->all();

            return array_values(array_filter($all, fn ($k) => ($step === self::STEP_SPECS && in_array($k, ['category_id', 'class_code', 'package_code', 'erp_code'], true))
                || (str_starts_with($k, 'values.') && in_array(explode('.', $k)[1] ?? '', $ids, true))));
        }

        return array_values(array_diff($all, $this->stepKeys(1), $this->stepKeys(2), $this->stepKeys(3)));
    }

    /** The first step with an error (after a full save). */
    private function stepOfErrors(array $errors): int
    {
        foreach (array_keys($this->steps) as $step) {
            if (array_intersect(array_keys($errors), $this->stepKeys($step))) {
                return $step;
            }
        }

        return $this->formStep;
    }

    protected function resetSteps(): void
    {
        $this->formStep = $this->stepReached = self::STEP_SPECS;
    }

    #[Computed]
    public function category(): ?Category
    {
        return $this->category_id
            ? Category::find($this->category_id)
            : null;
    }

    /** The category's fields, inherited ones included. */
    #[Computed]
    public function fields(): \Illuminate\Support\Collection
    {
        return $this->category?->fieldAttributes() ?? collect();
    }

    /** Surplus stock (labels: dates, rolls) or a regular sale (pieces, no dates). */
    #[Computed]
    public function isStock(): bool
    {
        return (bool) $this->category?->isStock();
    }

    /** @return list<string> */
    #[Computed]
    public function units(): array
    {
        return \App\Support\Units::for($this->category, $this->values);
    }

    /** Fan-fold labels: counted in stacks, no core or winding. Not cached: the values change within a request. */
    public function isFanfold(): bool
    {
        return \App\Support\SupplyForm::isFanfold($this->fields, $this->values);
    }

    /** Units the quantity may be counted in (labels: labels or rolls). @return list<string> */
    #[Computed]
    public function quantityUnits(): array
    {
        $units = \App\Support\Units::forQuantity($this->category, $this->values);
        // An older batch counted in boxes (or sets) keeps that unit when edited (switching it would change the amount).
        if ($this->editingExisting() && ! in_array($this->unit, $units, true) && in_array($this->unit, \App\Support\Units::all(), true)
            && $this->unit === $this->originalUnit && ! in_array($this->unit, ['rolls', 'stacks'], true)) {
            $units[] = $this->unit;
        }

        return $units;
    }

    /**
     * Units that get a price box. Labels and paper: every unit. Other categories: the quantity unit, plus the box
     * only when a box holds more than 1.
     *
     * @return list<string>
     */
    #[Computed]
    public function priceUnits(): array
    {
        if ($this->isStock) {
            return $this->units;
        }
        if ($this->singlePrice) {
            return [$this->unit];
        }
        $perBox = (int) (\App\Support\Units::wound($this->units) ? $this->rolls_per_box : $this->pcs_per_box);

        return array_values(array_filter($this->units, fn ($u) => $u === $this->unit || ($u === 'boxes' && $perBox > 1)));
    }

    /** Livewire trait hook: keep the unit valid for the category's sale mode. */
    /** The value a new form starts with for this field (set by the super admin in Parameters), or null. */
    protected function defaultFor(\App\Models\Attribute $attribute): mixed
    {
        return \App\Support\FieldDefaults::for($attribute);
    }

    public function renderingListingFields(): void
    {
        $this->syncUnit();
        // A picked item fixes its item parameters (the item is shared; changing them means another item).
        if ($this->itemId && ($item = $this->pickedItem)) {
            $this->values = app(\App\Services\ItemCatalog::class)->formValues($item) + $this->values;
        }
        // Multiple-choice fields bind checkboxes to a list; without one, Livewire binds them all to one boolean.
        foreach ($this->fields as $attribute) {
            if ($attribute->type === AttributeType::Multi && ! is_array($this->values[$attribute->id] ?? null)) {
                $this->values[$attribute->id] = [];
            }
            // Category defaults (one column, no gap; ribbons: black, ink out…) unless the seller says otherwise.
            // Editing keeps the listing's values, except a required field it lacks (label colour → White).
            if ((! $this->editingExisting() || $attribute->is_required) && ! array_key_exists($attribute->id, $this->values) && ($default = $this->defaultFor($attribute)) !== null) {
                $this->values[$attribute->id] = $default;
            }
        }
    }

    protected function syncUnit(): void
    {
        // Roll ↔ fan-fold: the quantity and an own price move between rolls and stacks.
        unset($this->units, $this->quantityUnits, $this->priceUnits);
        $this->unit = \App\Support\Units::swapWound($this->unit, $this->units);
        $this->unit_prices = collect($this->unit_prices)
            ->mapWithKeys(fn ($v, $u) => [\App\Support\Units::swapWound((string) $u, $this->units) => $v])->all();
        if (! in_array($this->unit, $this->quantityUnits, true)) {
            $this->unit = $this->quantityUnits[0];
        }
    }

    /**
     * Packing fields that apply, with their label: pieces per roll (unless the category has "labels per roll"),
     * rolls per box (roll goods) or pieces per box (other goods), boxes per carton.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function packingFields(): array
    {
        if ($this->singlePrice) {
            return [];
        }
        $units = $this->units;
        $rolls = \App\Support\Units::wound($units) !== null;
        $piece = collect($units)->first(fn ($u) => in_array($u, ['labels', 'price_tags', 'tags', 'pcs'], true));

        return array_filter([
            'pcs_per_roll' => $piece && $rolls && ! $this->fields->contains('code', 'labels_per_roll') ? __(':pieces per roll', ['pieces' => __($piece)]) : null,
            'rolls_per_box' => $rolls && in_array('boxes', $units, true) ? ($this->isFanfold() ? __('stacks per box') : __('rolls per box')) : null,
            'pcs_per_box' => ! $rolls && $piece && in_array('boxes', $units, true) ? __('pieces per box') : null,
            'boxes_per_carton' => in_array('boxes', $units, true) && in_array('cartons', $units, true) ? __('boxes per carton') : null,
        ]);
    }

    /** Only another unit's price typed (e.g. 1 label): the price per batch unit is worked out from it. */
    private function fillPriceFromOtherUnit(): void
    {
        if (! (is_numeric($this->price) && (float) $this->price > 0) && ($base = $this->basePrice()) !== null) {
            $this->price = round($base, 2);
        }
    }

    /** The seller typed the whole-batch price: the price per unit follows. */
    public function updatedBatchPrice(): void
    {
        $total = (float) str_replace([' ', ','], ['', '.'], $this->batch_price);
        if ($total > 0 && is_numeric($this->quantity) && (int) $this->quantity > 0) {
            $this->price = round($total / (int) $this->quantity, 2);
        }
    }

    /** A new price per unit or quantity: the batch box goes back to showing the worked-out total. */
    public function updatedPrice(): void
    {
        $this->batch_price = '';
    }

    public function updatedQuantity(): void
    {
        $this->batch_price = '';
    }

    /** Packing from what the seller entered so far (labels per roll in step 2, packing in step 3). */
    private function enteredPacking(): \App\Support\Packing
    {
        $perRollAttr = $this->fields->firstWhere('code', 'labels_per_roll');
        $perRoll = $perRollAttr ? (int) ($this->values[$perRollAttr->id] ?? 0) : (int) $this->pcs_per_roll;

        return new \App\Support\Packing($perRoll ?: null, (int) $this->rolls_per_box ?: null, (int) $this->pcs_per_box ?: null, (int) $this->boxes_per_carton ?: null);
    }

    /**
     * Price per batch unit from what was typed: the price per unit itself, or else the first price typed for another
     * unit converted with the packing (1 label = 38 → 1 roll of 1 000 = 38 000). Null when nothing can be worked out.
     */
    public function basePrice(): ?float
    {
        if (is_numeric($this->price) && (float) $this->price > 0) {
            return (float) $this->price;
        }
        $packing = $this->enteredPacking();
        $rollGoods = \App\Support\Units::wound($this->units) !== null;
        foreach ($this->unit_prices as $u => $v) {
            if ($u !== $this->unit && is_numeric($v) && (float) $v > 0 && ($ratio = $packing->ratio($u, $this->unit, $rollGoods))) {
                return (float) $v / $ratio; // $ratio batch units in one $u
            }
        }

        return null;
    }

    /**
     * Placeholder of each other unit's price box: the suggested price and how it is worked out
     * ("≈ 456 000 · 1 box = 12 rolls"), or what to fill in to get one ("fill rolls per box above").
     *
     * @return array<string, string> unit => placeholder
     */
    #[Computed]
    public function priceHints(): array
    {
        $packing = $this->enteredPacking();
        $rollGoods = \App\Support\Units::wound($this->units) !== null;
        $price = $this->basePrice();
        // 1 000 / 0.5 / 2.25: decimals only below 10, trailing zeros trimmed only after the point.
        $fmt = fn (float $n) => $n < 10 && floor($n) != $n ? rtrim(rtrim(number_format($n, 2, '.', ' '), '0'), '.') : number_format($n, 0, '.', ' ');
        $perRollAttr = $this->fields->firstWhere('code', 'labels_per_roll');
        $perRollLabel = $perRollAttr ? \App\Support\SupplyForm::fieldName($perRollAttr, $this->isFanfold()) : __(':pieces per roll', ['pieces' => __('labels')]);
        $hints = [];
        foreach ($this->priceUnits as $u) {
            if ($u === $this->unit) {
                // The main box empty but another price typed: show what it works out to.
                if (! (is_numeric($this->price) && (float) $this->price > 0) && $price !== null) {
                    $hints[$u] = '≈ '.\App\Support\Packing::money($price, $this->currency);
                }

                continue;
            }
            $ratio = $packing->ratio($u, $this->unit, $rollGoods); // how many batch units in one $u
            if ($ratio === null) {
                // Name the missing link between the two units.
                $levels = [$u, $this->unit];
                $hints[$u] = match (true) {
                    count(array_intersect($levels, ['labels', 'price_tags', 'tags', 'pcs'])) > 0 && $rollGoods && ! $packing->perRoll => __('fill “:field” (step 2) for a suggestion', ['field' => $perRollLabel]),
                    in_array('cartons', $levels, true) && ! $packing->boxesPerCarton => __('fill boxes per carton above for a suggestion'),
                    $rollGoods && ! $packing->rollsPerBox => $this->isFanfold() ? __('fill stacks per box above for a suggestion') : __('fill rolls per box above for a suggestion'),
                    default => __('fill the packing above for a suggestion'),
                };

                continue;
            }
            $relation = $ratio >= 1
                ? __('1 :big = :n :small', ['big' => __('unit.'.$u), 'n' => $fmt($ratio), 'small' => __($this->unit)])
                : __('1 :big = :n :small', ['big' => __('unit.'.$this->unit), 'n' => $fmt(1 / $ratio), 'small' => __($u)]);
            $hints[$u] = $price !== null ? '≈ '.\App\Support\Packing::money($price * $ratio, $this->currency).' · '.$relation : $relation;
        }

        return $hints;
    }

    /** Live conversion for the price tool: price per each unit and for the whole batch. */
    #[Computed]
    public function pricePreview(): ?array
    {
        $base = $this->basePrice();
        if ($base === null) {
            return null;
        }

        return $this->enteredPacking()->prices($base, $this->unit, (int) $this->quantity, $this->priceUnits, $this->unit_prices);
    }

    #[Computed]
    public function shapes(): Collection
    {
        return LabelShape::active()->get();
    }

    protected function fillListingFields(Listing $listing): void
    {
        $this->itemId = $listing->item_id;
        $this->fill($listing->only(['category_id', 'quantity', 'unit', 'price_on_request', 'currency', 'pcs_per_roll', 'rolls_per_box', 'pcs_per_box', 'boxes_per_carton']));
        $this->unit_prices = $listing->unit_prices ?? [];
        $this->originalUnit = $listing->unit;
        $this->otherTexts = $listing->otherTexts();
        $this->name_suffix = (string) $listing->name_suffix;
        $this->class_code = (string) $listing->class_code;
        $this->sell_by = $listing->sell_by ?? \App\Support\SellTerms::DEFAULT;
        $this->package_code = (string) $listing->package_code;
        $this->erp_code = (string) $listing->erp_code;
        $this->price = $listing->price;
        $this->description = (string) $listing->description;
        $this->values = $listing->loadMissing('values.attribute')->formValues();
        $this->resetSteps();
    }

    /** Empty the form but keep the category. */
    protected function resetListingFields(): void
    {
        $this->reset(['values', 'name_suffix', 'class_code', 'sell_by', 'package_code', 'erp_code', 'quantity', 'unit', 'itemId', 'batch_price', 'price_on_request', 'price', 'currency', 'description', 'unit_prices', 'pcs_per_roll', 'rolls_per_box', 'pcs_per_box', 'boxes_per_carton']);
        $this->resetSteps();
        $this->resetValidation();
        $this->applyCategoryDefaults();
    }

    /** A new form starts with the category's class code (MXIK), set by the super admin; the seller may change it. */
    protected function applyCategoryDefaults(): void
    {
        unset($this->category);
        $this->class_code = (string) $this->category?->classCode();
        $this->package_code = (string) $this->category?->packageCode();
    }

    /** Keep only the digits of the soliq.uz codes (sellers paste them with spaces or dashes). */
    protected function normalizeTaxCodes(): void
    {
        $this->class_code = preg_replace('/\D+/', '', $this->class_code);
        $this->package_code = preg_replace('/\D+/', '', $this->package_code);
        $this->erp_code = trim(preg_replace('/\s+/', ' ', $this->erp_code));
    }

    /** Validated listing data: [fields, attribute values]. */
    protected function validatedListing(array $extraRules = []): array
    {
        $this->normalizeSizes();
        $this->normalizeTaxCodes();
        $this->syncUnit();
        $this->fillPriceFromOtherUnit();
        foreach (['pcs_per_roll', 'rolls_per_box', 'pcs_per_box', 'boxes_per_carton'] as $f) {
            if ($this->{$f} === '' || ! array_key_exists($f, $this->packingFields)) {
                $this->{$f} = null;
            }
        }
        // Own prices only for the other units of this category, and only real numbers.
        $this->unit_prices = collect($this->unit_prices)
            ->filter(fn ($v, $u) => $u !== $this->unit && in_array($u, $this->priceUnits, true) && is_numeric($v) && (float) $v > 0)
            ->map(fn ($v) => (float) $v)->all();
        $this->dispatch('form-errors', count: 0);
        try {
            $data = $this->validate($this->listingRules() + $extraRules);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Long forms: open the step with the first problem instead of a Save button that seems to do nothing.
            $this->formStep = $this->stepOfErrors($e->errors());
            $this->dispatch('form-errors', count: count($e->errors()));
            throw $e;
        }
        $data['price_on_request'] = false;
        if (! $this->sellsByTerms) {
            $data['sell_by'] = null; // equipment and the like: no roll / box / batch choice
        }
        if ($this->singlePrice) {
            $data['unit_prices'] = null;                  // one sell price only
            $data['pcs_per_box'] = $data['rolls_per_box'] = $data['pcs_per_roll'] = $data['boxes_per_carton'] = null;
        }
        $data['unit_prices'] = ($data['unit_prices'] ?? []) ?: null;
        // Names typed next to "Other": kept only while "Other" is the choice.
        $data['values']['_other'] = collect($this->otherTexts)
            ->filter(fn ($text, $id) => filled($text) && ($a = $this->fields->firstWhere('id', (int) $id))
                && \App\Support\Brands::otherOption($a)?->id === (int) ($data['values'][$id] ?? 0))
            ->map(fn ($text) => mb_substr(trim((string) $text), 0, 80))->all();

        return [collect($data)->except(['values', ...array_keys($extraRules)])->all(), $data['values'] ?? [], $data];
    }

    /**
     * How long the batch stays on the storefront: its own life (label batches: 1 month from approval, or the date set
     * when live) and the seller's paid period (paid categories are hidden once it ends).
     *
     * @return array{life: ?\Carbon\CarbonInterface, lifeFromApproval: bool, paidUntil: ?\Carbon\CarbonInterface, paidCategory: bool, until: ?\Carbon\CarbonInterface}
     */
    public function lifetimeInfo(?\App\Models\Listing $listing = null): array
    {
        $months = (int) config('labelstock.listing_lifetime.months', 1);
        $live = $listing?->active_until && $listing->active_until->isFuture();
        $life = $this->isStock ? ($live ? $listing->active_until : now()->addMonths($months)) : null;
        $seller = $listing?->seller ?? auth()->user()?->seller;
        $paidCategory = (bool) $this->category?->requiresSubscription();
        $paidUntil = $seller?->paid_until;
        $until = $paidCategory && $paidUntil ? ($life ? $life->min($paidUntil) : $paidUntil) : $life;

        // Paid category, free period not used yet: approval of this batch starts it.
        $trialStarts = $paidCategory && $seller && $seller->paid_until === null && $seller->trial_ends_at === null;

        return ['life' => $life, 'lifeFromApproval' => ! $live, 'paidUntil' => $paidUntil, 'paidCategory' => $paidCategory, 'until' => $until,
            'trialStarts' => $trialStarts];
    }

    /** The picked item, if it still belongs to this category and the seller may use it. */
    #[Computed]
    public function pickedItem(): ?\App\Models\Item
    {
        return $this->itemId && $this->category?->usesItems() ? $this->itemQuery()->find($this->itemId) : null;
    }

    /** Global items matching the item values filled so far (step 1). @return \Illuminate\Support\Collection<int, \App\Models\Item> */
    public function itemMatches(): \Illuminate\Support\Collection
    {
        return $this->category ? app(\App\Services\ItemCatalog::class)->matches($this->category, $this->values, auth()->user()?->seller) : collect();
    }

    /** Every required item parameter is filled: a new item would be created if nothing matches exactly. */
    public function itemKey(): ?string
    {
        return $this->category ? app(\App\Services\ItemCatalog::class)->key($this->category, $this->values) : null;
    }

    public function pickItem(int $id): void
    {
        $item = $this->itemQuery()->findOrFail($id);
        $this->itemId = $item->id;
        $this->values = app(\App\Services\ItemCatalog::class)->formValues($item) + $this->values;
        unset($this->pickedItem);
    }

    /** Choose another item: the values stay, now editable. */
    public function unpickItem(): void
    {
        $this->itemId = null;
        unset($this->pickedItem);
    }

    private function itemQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $seller = auth()->user()?->seller;

        return \App\Models\Item::query()->where('category_id', $this->category_id)
            ->where(fn ($q) => $q->where('status', \App\Models\Item::APPROVED)
                ->when($seller, fn ($q) => $q->orWhere('created_by_seller_id', $seller->id))
                ->when($this->editingExisting(), fn ($q) => $q->orWhereKey($this->itemId)));
    }

    /** A round shape has one size: the diameter. */
    private function normalizeSizes(): void
    {
        $attributes = $this->fields;
        $shapeAttr = $attributes->firstWhere('type', AttributeType::Shape);
        $shape = $shapeAttr ? LabelShape::find((int) ($this->values[$shapeAttr->id] ?? 0)) : null;

        foreach ($attributes->where('type', AttributeType::Size)->where('code', 'size') as $size) {
            if ($shape?->hasSingleSize() && is_array($this->values[$size->id] ?? null)) {
                $this->values[$size->id]['h'] = $this->values[$size->id]['w'] ?? null;
            }
        }
    }

    /** The chosen shape (for the live drawing and the diameter-only size field). */
    #[Computed]
    public function chosenShape(): ?LabelShape
    {
        $shapeAttr = $this->fields->firstWhere('type', AttributeType::Shape);

        return $shapeAttr ? $this->shapes->firstWhere('id', (int) ($this->values[$shapeAttr->id] ?? 0)) : null;
    }

    /**
     * Data for the live roll drawing: size, labels across and gap (attribute codes
     * "size", "labels_across", "gap"). Null until a size is entered.
     *
     * @return array{shape: ?LabelShape, w: float, h: float, across: int, gap: float, caption: string}|null
     */
    /** The category has a live drawing: labels (size), thermal paper (paper width) or ribbons (ribbon type). */
    #[Computed]
    public function hasDrawing(): bool
    {
        return $this->fields->contains(fn ($a) => $a->type === \App\Enums\AttributeType::Size || in_array($a->code, ['paper_width', 'ribbon_type'], true));
    }

    /** Live ribbon roll pictures (ribbons only), null until a width is entered. */
    #[Computed]
    public function ribbonPreview(): ?array
    {
        return \App\Support\RibbonDrawing::build($this->fields, $this->values);
    }

    /** Live thermal paper roll picture (thermal paper only), null until a width is entered. */
    #[Computed]
    public function paperPreview(): ?array
    {
        return \App\Support\PaperDrawing::build($this->fields, $this->values);
    }

    #[Computed]
    public function layoutPreview(): ?array
    {
        return LabelDrawing::build($this->fields, $this->values, $this->chosenShape);
    }

    /** Roll goods (labels, paper, ribbons) ask how the batch is sold. */
    #[Computed]
    public function sellsByTerms(): bool
    {
        return \App\Support\SellTerms::applies($this->category, $this->values);
    }

    /**
     * Equipment (printers, scanners, PDAs, accessories: no surplus lots, no rolls): one sell price per piece; the
     * quantity is only for information (decided 2026-12-18). No batch total, no box price, no packing.
     */
    #[Computed]
    public function singlePrice(): bool
    {
        return ! $this->isStock && ! $this->sellsByTerms;
    }

    /** Placeholder of a number field worked out from another one: a ribbon's core width = the ribbon width. */
    public function numberPlaceholder(Attribute $attribute): ?string
    {
        $from = ['core_width' => 'width'][$attribute->code] ?? null;
        $source = $from ? $this->fields->firstWhere('code', $from) : null;
        $value = $source ? ($this->values[$source->id] ?? null) : null;

        return is_numeric($value) && $value > 0 ? rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.') : null;
    }

    /** False for a dependent field whose parent is empty (e.g. black mark step with no black mark). */
    public function showsField(Attribute $attribute): bool
    {
        return ! \App\Support\DependentFields::derived($this->fields, $attribute->code)
            && \App\Support\DependentFields::active($this->fields, $attribute, $this->values);
    }

    /** @return array<string, mixed> */
    protected function listingRules(): array
    {
        $rules = [
            'category_id' => ['required', Rule::exists('categories', 'id')->where('is_active', true)],
            'name_suffix' => ['nullable', 'string', 'max:60'],
            'class_code' => ['nullable', 'digits:17'],
            'package_code' => ['nullable', 'digits_between:1,20'],
            'erp_code' => ['nullable', 'string', 'max:64'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000000'],
            'unit' => ['required', Rule::in($this->quantityUnits)],
            // Every batch has a price (decided 2026-12-15: no "price on request" in the seller's form).
            'price_on_request' => ['boolean'],
            'price' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', Rule::in(['UZS', 'USD'])],
            'unit_prices' => ['array'],
            'unit_prices.*' => ['nullable', 'numeric', 'min:0', 'max:100000000000'],
            'pcs_per_roll' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'rolls_per_box' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'pcs_per_box' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'boxes_per_carton' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'values' => ['array'],
            'sell_by' => $this->sellsByTerms ? ['required', Rule::in(\App\Support\SellTerms::OPTIONS)] : ['nullable'],
        ];

        foreach ($this->fields as $attribute) {
            if ($attribute->type === AttributeType::Size) {
                $required = $attribute->is_required ? 'required' : 'nullable';
                $rules["values.{$attribute->id}"] = [$required, 'array'];
                $rules["values.{$attribute->id}.w"] = [$required, 'numeric', 'min:1', 'max:2000'];
                $rules["values.{$attribute->id}.h"] = ["required_with:values.{$attribute->id}.w", 'nullable', 'numeric', 'min:1', 'max:2000'];

                continue;
            }
            $rules["values.{$attribute->id}"] = $this->valueRules($attribute);
            if ($attribute->type === AttributeType::Select && ($other = \App\Support\Brands::otherOption($attribute))) {
                $rules["values.{$attribute->id}"][] = function ($key, $value, $fail) use ($attribute, $other) {
                    if ((int) $value === $other->id && blank($this->otherTexts[$attribute->id] ?? null)) {
                        $fail(__('Type the name for “:field”.', ['field' => $attribute->t('name')]));
                    }
                };
            }
            if ($attribute->type === AttributeType::Multi) {
                $rules["values.{$attribute->id}.*"] = ['integer', Rule::exists('attribute_options', 'id')->where('attribute_id', $attribute->id)];
            }
        }
        // A ribbon's core is at least as wide as the ribbon on it.
        $coreWidth = $this->fields->firstWhere('code', 'core_width');
        $ribbonWidth = $this->fields->firstWhere('code', 'width');
        if ($coreWidth && $ribbonWidth) {
            $rules["values.{$coreWidth->id}"][] = function ($key, $value, $fail) use ($ribbonWidth) {
                $w = $this->values[$ribbonWidth->id] ?? null;
                if (is_numeric($value) && is_numeric($w) && (float) $value < (float) $w) {
                    $fail(__('The core can\'t be narrower than the ribbon (:w mm).', ['w' => rtrim(rtrim(number_format((float) $w, 1, '.', ''), '0'), '.')]));
                }
            };
        }

        return $rules;
    }

    /** @return list<mixed> */
    private function valueRules(Attribute $attribute): array
    {
        $base = [$attribute->is_required ? 'required' : 'nullable'];
        if (\App\Support\DependentFields::derived($this->fields, $attribute->code)) {
            return ['nullable', 'numeric']; // set from the label height on save
        }
        if (! \App\Support\DependentFields::active($this->fields, $attribute, $this->values) && \App\Support\DependentFields::hiddenByOption($attribute->code)) {
            return ['nullable']; // hidden (core on fan-fold labels): not asked, dropped on save
        }
        // A black mark's step and height (and the like) are required once the black mark is chosen.
        if (! \App\Support\DependentFields::hiddenByOption($attribute->code)
            && $parent = \App\Support\DependentFields::parent($this->fields, $attribute->code)) {
            $option = \App\Support\DependentFields::requiredOption($parent, $attribute->code);
            $base = ['nullable', $option ? "required_if:values.{$parent->id},{$option}" : "required_with:values.{$parent->id}"];
        }

        return [...$base, ...match ($attribute->type) {
            AttributeType::Select => [Rule::exists('attribute_options', 'id')->where('attribute_id', $attribute->id)],
            AttributeType::Multi => ['array'],
            AttributeType::Shape => [Rule::exists('label_shapes', 'id')->where('is_active', true)],
            AttributeType::Number => ['numeric', 'min:0', 'max:1000000000'],
            AttributeType::Text => $attribute->code === 'label_color_code'
                ? ['string', 'max:40', 'regex:/^[\pL\pN #.\-\/·]+$/u']
                : ['string', $attribute->code === 'description' ? 'max:255' : 'max:120'],
            AttributeType::Size => ['array'],
        }];
    }

    /** Plain-language messages for the rules sellers hit most. */
    protected function messages(): array
    {
        return [
            'price.required' => __('Enter the price per unit.'),
            'price.gt' => __('Enter the price per unit.'),
            'quantity.required' => __('Enter how many you have.'),
            'values.*.required' => __('Fill in :attribute.'),
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'quantity' => __('Quantity'), 'price' => __('Price'),
            'unit' => __('Unit'), 'name_suffix' => __('Name suffix'),
            'class_code' => __('Class code (MXIK)'), 'package_code' => __('Package code'), 'erp_code' => __('Code in your ERP / 1C'),
        ] + $this->fields
            ->flatMap(fn (Attribute $a) => [
                "values.{$a->id}" => \App\Support\SupplyForm::fieldName($a, $this->isFanfold()),
                "values.{$a->id}.w" => $a->t('name').' ('.__('width').')',
                "values.{$a->id}.h" => $a->t('name').' ('.__('height').')',
            ])
            ->all();
    }
}
