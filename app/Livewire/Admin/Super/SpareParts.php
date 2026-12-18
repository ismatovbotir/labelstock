<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Enums\ListingStatus;
use App\Models\Category;
use App\Models\Listing;
use App\Models\PartFit;
use App\Support\DeviceModels;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Spare parts (super admin, 2026-12-18): sellers list accessories (a battery, a printhead…); here the super admin confirms
 * which device models each one fits. Buyers then see "Fits" on the part and "Spare parts" on every listing of that model.
 */
#[Layout('components.layouts.admin')]
class SpareParts extends Component
{
    use WithPagination;

    #[Url]
    public string $show = 'todo'; // todo (no match yet) / matched / all

    #[Url]
    public string $q = '';

    /** The part being matched. */
    public ?int $open = null;

    public string $find = '';

    /** @var array{category_id: int|string|null, brand: string, model: string} a model not on the site yet */
    public array $manual = ['category_id' => null, 'brand' => '', 'model' => ''];

    public function updating(string $name): void
    {
        if (in_array($name, ['show', 'q'], true)) {
            $this->resetPage();
        }
    }

    public function toggle(int $id): void
    {
        $this->open = $this->open === $id ? null : $id;
        $this->find = '';
        $this->manual = ['category_id' => null, 'brand' => '', 'model' => ''];
    }

    public function link(string $key): void
    {
        $model = DeviceModels::all()->firstWhere('key', $key);
        if ($model && $this->open) {
            $this->save($model['category_id'], $model['brand'], $model['model']);
        }
    }

    public function addManual(): void
    {
        $this->validate([
            'manual.category_id' => ['required', 'in:'.$this->devices()->pluck('id')->implode(',')],
            'manual.brand' => ['required', 'string', 'max:60'],
            'manual.model' => ['required', 'string', 'max:80'],
        ], [], ['manual.category_id' => __('Device'), 'manual.brand' => __('Brand'), 'manual.model' => __('Model')]);
        $this->save((int) $this->manual['category_id'], trim($this->manual['brand']), trim($this->manual['model']));
        $this->manual['model'] = '';
    }

    public function unlink(int $fitId): void
    {
        PartFit::whereKey($fitId)->delete();
    }

    private function save(int $categoryId, string $brand, string $model): void
    {
        $part = $this->parts()->findOrFail($this->open);
        PartFit::firstOrCreate(
            ['listing_id' => $part->id, 'model_key' => DeviceModels::key($brand, $model)],
            ['category_id' => $categoryId, 'brand' => $brand, 'model' => $model, 'confirmed_by' => auth()->id()],
        );
    }

    private function devices()
    {
        return Category::whereNull('parent_id')->whereIn('slug', DeviceModels::DEVICES)->orderBy('sort')->get();
    }

    private function parts()
    {
        $root = Category::whereNull('parent_id')->where('slug', DeviceModels::PARTS)->first();
        $ids = $root ? $root->children()->pluck('id')->push($root->id) : collect([0]);

        return Listing::whereIn('category_id', $ids)->whereNotIn('status', [ListingStatus::Draft]);
    }

    public function render(): View
    {
        $parts = $this->parts()
            ->when($this->show === 'todo', fn ($q) => $q->whereDoesntHave('fits'))
            ->when($this->show === 'matched', fn ($q) => $q->whereHas('fits'))
            ->when(trim($this->q) !== '', fn ($q) => $q->where('name', 'like', '%'.trim($this->q).'%'))
            ->with(['seller', 'fits', 'values.attribute.options'])
            ->latest('id')->paginate(20);

        $suggest = collect();
        $found = collect();
        if ($this->open && ($part = $parts->firstWhere('id', $this->open) ?? $this->parts()->with('fits', 'values.attribute')->find($this->open))) {
            $linked = $part->fits->pluck('model_key')->all();
            $models = DeviceModels::all()->reject(fn ($m) => in_array($m['key'], $linked, true));
            // Suggested: models whose name appears in the part's name, model or description ("battery for DT50").
            $text = mb_strtolower($part->name.' '.$part->values->pluck('value_text')->filter()->implode(' '));
            $flat = preg_replace('/[\s\-_.\/]+/u', '', $text);
            $suggest = $models->filter(fn ($m) => mb_strlen($m['model']) >= 2
                && str_contains($flat, preg_replace('/[\s\-_.\/]+/u', '', mb_strtolower($m['model']))))->take(12)->values();
            $find = trim($this->find);
            $found = $find === '' ? collect() : $models->filter(fn ($m) => str_contains(mb_strtolower($m['brand'].' '.$m['model']), mb_strtolower($find)))->take(20)->values();
        }

        return view('livewire.admin.super.spare-parts', [
            'parts' => $parts,
            'suggest' => $suggest,
            'found' => $found,
            'devices' => $this->devices(),
            'counts' => ['todo' => (clone $this->parts())->whereDoesntHave('fits')->count(), 'matched' => (clone $this->parts())->whereHas('fits')->count()],
        ])->title(__('Spare parts'));
    }
}
