<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Contracts\CatalogTranslator;
use App\Enums\ShapeType;
use App\Livewire\Concerns\TranslatesWithClaude;
use App\Models\Concerns\HasTranslations;
use App\Models\LabelShape;
use App\Models\ListingAttributeValue;
use App\Support\ShapeOutline;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Super-admin-only library of label shapes (forms, no sizes). Sellers pick a shape
 * and give the size, labels across and gap on each listing.
 */
#[Layout('components.layouts.admin')]
class LabelShapes extends Component
{
    use TranslatesWithClaude;

    /** Only path commands and numbers: no markup can get into the SVG. */
    private const SVG_PATH_PATTERN = '/^[MmLlHhVvCcSsQqTtAaZz0-9\s,.\-eE]+$/';

    public ?int $editingId = null;

    /** @var array<string, string> locale => name */
    public array $names = [];

    public string $type = 'rectangle';

    /** Rounded corners, in mm. */
    public float|string $corner_radius_mm = 2;

    /** Custom die-cut: outline and the box it is drawn in (sets the proportions). */
    public string $svg_path = '';

    /**
     * Outline drawn in the visual editor (points with corner radius, round holes).
     * When set, svg_path is built from it; null = the path was typed by hand.
     *
     * @var array{points: list<array{x: float, y: float, r: float}>, holes: list<array{x: float, y: float, d: float}>}|null
     */
    public ?array $outline = null;

    public float|string $path_width = 60;

    public float|string $path_height = 40;

    public bool $is_active = true;

    public ?string $translateNotice = null;

    public function mount(): void
    {
        $this->authorize('manage-catalog');
        $this->names = self::blankTranslations();
    }

    public function edit(LabelShape $shape): void
    {
        $this->editingId = $shape->id;
        $this->names = $shape->translationsOf('name');
        $this->type = $shape->type->value;
        $this->corner_radius_mm = $shape->corner_radius_mm ?? 2;
        $this->svg_path = (string) $shape->svg_path;
        $this->outline = $shape->outline;
        $this->path_width = $shape->width_mm ?? 60;
        $this->path_height = $shape->height_mm ?? 40;
        $this->is_active = $shape->is_active;
        $this->translateNotice = null;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->reset();
        $this->names = self::blankTranslations();
        $this->resetValidation();
    }

    public function translate(CatalogTranslator $translator): void
    {
        $this->names = $this->fillMissingTranslations($translator, [
            'name' => ['values' => $this->names, 'context' => 'Name of a label shape (die-cut form) in a label shape library'],
        ])['name'];
    }

    public function save(): void
    {
        $custom = $this->type === ShapeType::Custom->value;
        $default = HasTranslations::defaultLocale();

        // The editor's outline is the source of truth: build the path from it on the server.
        $drawn = $custom && ! empty($this->outline['points']);
        if ($drawn) {
            $this->validate([
                'outline.points' => ['array', 'min:3', 'max:300'],
                'outline.points.*.x' => ['required', 'numeric', 'min:-1000', 'max:3000'],
                'outline.points.*.y' => ['required', 'numeric', 'min:-1000', 'max:3000'],
                'outline.points.*.r' => ['nullable', 'numeric', 'min:0', 'max:1000'],
                'outline.holes' => ['nullable', 'array', 'max:50'],
                'outline.holes.*.x' => ['required', 'numeric'],
                'outline.holes.*.y' => ['required', 'numeric'],
                'outline.holes.*.d' => ['required', 'numeric', 'min:0.1', 'max:1000'],
            ], attributes: ['outline.points' => __('Outline')]);
            $this->outline = ShapeOutline::normalize($this->outline);
            $this->svg_path = ShapeOutline::toPath($this->outline);
        }

        $rules = [
            'type' => ['required', Rule::enum(ShapeType::class)],
            'corner_radius_mm' => [Rule::requiredIf($this->type === ShapeType::Rounded->value), 'nullable', 'numeric', 'min:0.1', 'max:50'],
            'svg_path' => [Rule::requiredIf($custom), 'nullable', 'string', 'max:5000', 'regex:'.self::SVG_PATH_PATTERN],
            'path_width' => [Rule::requiredIf($custom), 'nullable', 'numeric', 'min:1', 'max:2000'],
            'path_height' => [Rule::requiredIf($custom), 'nullable', 'numeric', 'min:1', 'max:2000'],
            'is_active' => ['boolean'],
        ];
        foreach (array_keys(config('labelstock.locales')) as $locale) {
            $rules["names.{$locale}"] = [$locale === $default ? 'required' : 'nullable', 'string', 'max:80'];
        }
        $data = $this->validate($rules);

        $type = ShapeType::from($data['type']);
        $shape = $this->editingId ? LabelShape::findOrFail($this->editingId) : new LabelShape(['sort' => (int) LabelShape::max('sort') + 1]);
        $shape->fill([
            'type' => $type,
            'corner_radius_mm' => $type === ShapeType::Rounded ? $data['corner_radius_mm'] : null,
            'svg_path' => $custom ? trim((string) $data['svg_path']) : null,
            'outline' => $drawn ? $this->outline : null,
            'width_mm' => $custom ? $data['path_width'] : null,
            'height_mm' => $custom ? $data['path_height'] : null,
            'is_active' => $data['is_active'],
        ]);
        $shape->setTranslations('name', array_map(fn ($v) => trim((string) $v), $this->names));
        $shape->slug = $this->uniqueSlug($shape->name, $shape->id);
        $shape->save();

        session()->flash('status', __('Shape “:name” saved.', ['name' => $shape->label()]));
        $this->redirectRoute('admin.shapes', navigate: true);
    }

    public function toggle(LabelShape $shape): void
    {
        $shape->update(['is_active' => ! $shape->is_active]);
    }

    public function delete(LabelShape $shape): void
    {
        if (ListingAttributeValue::where('label_shape_id', $shape->id)->exists()) {
            $this->addError('delete', __('“:name” is used by listings. Deactivate it instead.', ['name' => $shape->label()]));

            return;
        }

        $shape->delete();
        session()->flash('status', __('Shape deleted.'));
        $this->redirectRoute('admin.shapes', navigate: true);
    }

    private function uniqueSlug(string $name, ?int $ignoreId): string
    {
        $base = Str::slug($name) ?: 'shape';
        $slug = $base;
        $n = 2;
        while (LabelShape::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    public function render(): View
    {
        $pathOk = $this->svg_path === '' || preg_match(self::SVG_PATH_PATTERN, $this->svg_path) === 1;

        return view('livewire.admin.super.label-shapes', [
            'shapes' => LabelShape::orderBy('sort')->orderBy('name')->get(),
            'types' => ShapeType::cases(),
            'previewPathOk' => $pathOk,
            'previewPath' => $pathOk ? $this->svg_path : null,
            'num' => fn ($v, $fallback) => is_numeric($v) && $v > 0 ? (float) $v : $fallback,
        ])->title(__('Label shapes'));
    }
}
