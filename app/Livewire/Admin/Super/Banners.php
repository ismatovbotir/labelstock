<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Contracts\CatalogTranslator;
use App\Livewire\Concerns\TranslatesWithClaude;
use App\Models\AttributeOption;
use App\Models\Banner;
use App\Models\Seller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Super admin: home page banners. Kinds promo / brand / seller; designed from a template (theme or own colours, texts in
 * 4 languages, logo or picture) or uploaded as a finished picture (desktop + phone). Live preview, dates, on/off, order,
 * views and clicks.
 */
#[Layout('components.layouts.admin')]
class Banners extends Component
{
    use TranslatesWithClaude, WithFileUploads;

    public bool $editing = false;

    public ?int $editingId = null;

    public string $kind = 'promo';

    public string $design = 'template';

    public string $theme = 'ink';

    public string $bg_color = '#15181B';

    public string $fg_color = '#FFFFFF';

    public string $accent_color = '#E8531B';

    /** @var array<string, string> locale => text */
    public array $title = [];

    public array $text = [];

    public array $button = [];

    public string $url = '';

    public ?int $seller_id = null;

    public ?int $brand_option_id = null;

    /** Template: logo (brand/seller) or picture (promo). Image design: the desktop picture. */
    public $image;

    /** Image design: the phone picture. */
    public $imageMobile;

    public bool $removeImage = false;

    public bool $removeMobile = false;

    public bool $is_active = true;

    public string $starts_at = '';

    public string $ends_at = '';

    public ?string $notice = null;

    public ?string $translateNotice = null;

    public function mount(): void
    {
        $this->authorize('manage-catalog');
        $this->resetForm();
    }

    public function create(string $kind = 'promo'): void
    {
        $this->resetForm();
        $this->kind = in_array($kind, Banner::KINDS, true) ? $kind : 'promo';
        $this->editing = true;
    }

    public function edit(int $id): void
    {
        $b = Banner::findOrFail($id);
        $this->resetForm();
        $this->fill([
            'editingId' => $b->id, 'editing' => true, 'kind' => $b->kind, 'design' => $b->design, 'theme' => $b->theme,
            'url' => (string) $b->url, 'seller_id' => $b->seller_id, 'brand_option_id' => $b->brand_option_id,
            'is_active' => $b->is_active,
            'starts_at' => (string) $b->starts_at?->format('Y-m-d\TH:i'), 'ends_at' => (string) $b->ends_at?->format('Y-m-d\TH:i'),
        ]);
        [$this->bg_color, $this->fg_color, $this->accent_color] = array_values($b->palette());
        // The picker lists each brand name once: point at that entry.
        if ($b->brand && ($same = $this->brandOptions()->first(fn (AttributeOption $o) => mb_strtolower((string) $o->value) === mb_strtolower((string) $b->brand->value)))) {
            $this->brand_option_id = $same->id;
        }
        $this->title = $b->translationsOf('title');
        $this->text = $b->translationsOf('text');
        $this->button = $b->translationsOf('button');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    /** A theme fills the colour pickers, so "custom" starts from it. */
    public function updatedTheme(string $theme): void
    {
        if ($colors = Banner::THEMES[$theme] ?? null) {
            [$this->bg_color, $this->fg_color, $this->accent_color] = $colors;
        }
    }

    public function updatedSellerId(): void
    {
        $seller = $this->seller_id ? Seller::find($this->seller_id) : null;
        if ($seller && trim($this->title[$this->uz()] ?? '') === '') {
            $this->title[$this->uz()] = $seller->name;
        }
    }

    public function updatedBrandOptionId(): void
    {
        $option = $this->brand_option_id ? AttributeOption::find($this->brand_option_id) : null;
        if ($option && trim($this->title[$this->uz()] ?? '') === '') {
            foreach ($option->translationsOf('value') as $locale => $value) {
                $this->title[$locale] = $value;
            }
        }
    }

    public function dropImage(): void
    {
        $this->reset('image');
        $this->removeImage = true;
    }

    public function dropMobile(): void
    {
        $this->reset('imageMobile');
        $this->removeMobile = true;
    }

    public function updatedImage(): void
    {
        $this->removeImage = false;
    }

    public function updatedImageMobile(): void
    {
        $this->removeMobile = false;
    }

    public function translate(CatalogTranslator $translator): void
    {
        $filled = $this->fillMissingTranslations($translator, [
            'title' => ['values' => $this->title, 'context' => 'Banner headline on a B2B marketplace for surplus labels (short, max 160 chars)'],
            'text' => ['values' => $this->text, 'context' => 'Banner text, one or two short sentences (max 300 chars)'],
            'button' => ['values' => $this->button, 'context' => 'Banner button label, 1-3 words (max 40 chars)'],
        ]);
        [$this->title, $this->text, $this->button] = [$filled['title'], $filled['text'], $filled['button']];
    }

    public function save(): void
    {
        $uz = $this->uz();
        $saved = $this->editingId ? Banner::find($this->editingId) : null;
        $hex = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $this->validate([
            'kind' => ['required', Rule::in(Banner::KINDS)],
            'design' => ['required', Rule::in(Banner::DESIGNS)],
            'theme' => ['required', Rule::in(array_keys(Banner::THEMES))],
            'bg_color' => $hex, 'fg_color' => $hex, 'accent_color' => $hex,
            "title.$uz" => ['required', 'string', 'max:160'],
            'title.*' => ['nullable', 'string', 'max:160'],
            'text.*' => ['nullable', 'string', 'max:300'],
            'button.*' => ['nullable', 'string', 'max:40'],
            'url' => ['nullable', 'string', 'max:500', 'regex:#^(https?://|/)#'],
            'seller_id' => [Rule::requiredIf($this->kind === 'seller'), 'nullable', Rule::exists('sellers', 'id')],
            'brand_option_id' => [Rule::requiredIf($this->kind === 'brand'), 'nullable', Rule::in($this->brandOptions()->pluck('id')->all())],
            'image' => [Rule::requiredIf($this->design === 'image' && ! $saved?->image_path), 'nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
            'imageMobile' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ], [], [
            "title.$uz" => __('Title'), 'url' => __('Link'), 'seller_id' => __('Seller'), 'brand_option_id' => __('Brand'),
            'image' => __('Picture'), 'imageMobile' => __('Phone picture'), 'ends_at' => __('Ends'),
        ]);

        $banner = $saved ?? new Banner(['placement' => 'home', 'sort' => (int) Banner::max('sort') + 1]);
        $custom = $this->theme === 'custom';
        $banner->fill([
            'kind' => $this->kind, 'design' => $this->design, 'theme' => $this->theme,
            'bg_color' => $custom ? $this->bg_color : null, 'fg_color' => $custom ? $this->fg_color : null,
            'accent_color' => $custom ? $this->accent_color : null,
            'url' => trim($this->url) ?: null,
            'seller_id' => $this->kind === 'seller' ? $this->seller_id : null,
            'brand_option_id' => $this->kind === 'brand' ? $this->brand_option_id : null,
            'is_active' => $this->is_active,
            'starts_at' => $this->starts_at ?: null, 'ends_at' => $this->ends_at ?: null,
        ]);
        $banner->setTranslations('title', $this->title)->setTranslations('text', $this->text)->setTranslations('button', $this->button);
        $banner->image_path = $this->storeFile($this->image, $this->removeImage, $banner->image_path);
        $banner->image_mobile_path = $this->storeFile($this->imageMobile, $this->removeMobile || $this->design !== 'image', $banner->image_mobile_path);
        $banner->save();

        $this->resetForm();
        $this->notice = __('Banner saved.');
    }

    private function storeFile($upload, bool $remove, ?string $current): ?string
    {
        if (($remove || $upload) && $current) {
            Storage::disk('public')->delete($current);
            $current = null;
        }

        return $upload ? $upload->store('banners', 'public') : $current;
    }

    public function toggle(int $id): void
    {
        $banner = Banner::findOrFail($id);
        $banner->forceFill(['is_active' => ! $banner->is_active])->save();
    }

    /** Swap places with the neighbour above (-1) or below (+1). */
    public function move(int $id, int $step): void
    {
        $list = Banner::orderBy('sort')->orderBy('id')->get()->values();
        $i = $list->search(fn (Banner $b) => $b->id === $id);
        $j = $i === false ? false : $i + ($step < 0 ? -1 : 1);
        if ($j === false || ! isset($list[$j])) {
            return;
        }
        [$list[$i], $list[$j]] = [$list[$j], $list[$i]];
        $list->each(fn (Banner $b, int $n) => $b->sort !== $n ? $b->forceFill(['sort' => $n])->save() : null);
    }

    public function delete(int $id): void
    {
        Banner::findOrFail($id)->delete();
        if ($this->editingId === $id) {
            $this->resetForm();
        }
        $this->notice = __('Banner deleted.');
    }

    /** @return Collection<int, AttributeOption> brand options (producers, ribbon brands), "Other" left out */
    private function brandOptions(): Collection
    {
        return AttributeOption::query()->with('attribute.category')
            ->whereHas('attribute', fn ($q) => $q->whereIn('code', Banner::BRAND_CODES))
            ->orderBy('attribute_id')->orderBy('sort')->get()
            ->reject(fn (AttributeOption $o) => in_array(mb_strtolower((string) $o->t('value', 'en')), ['other', 'boshqa'], true));
    }

    private function uz(): string
    {
        return array_key_first(config('labelstock.locales'));
    }

    private function resetForm(): void
    {
        $empty = array_fill_keys(array_keys(config('labelstock.locales')), '');
        $this->reset(['editing', 'editingId', 'kind', 'design', 'theme', 'url', 'seller_id', 'brand_option_id', 'image', 'imageMobile',
            'removeImage', 'removeMobile', 'is_active', 'starts_at', 'ends_at', 'notice', 'translateNotice']);
        [$this->bg_color, $this->fg_color, $this->accent_color] = Banner::THEMES['ink'];
        $this->title = $this->text = $this->button = $empty;
        $this->resetValidation();
    }

    /** The banner as the form describes it, for the live preview (not saved). */
    private function previewBanner(): Banner
    {
        $saved = $this->editingId ? Banner::find($this->editingId) : null;
        $b = new Banner(['kind' => $this->kind, 'design' => $this->design, 'theme' => $this->theme,
            'bg_color' => $this->bg_color, 'fg_color' => $this->fg_color, 'accent_color' => $this->accent_color,
            'seller_id' => $this->seller_id, 'brand_option_id' => $this->brand_option_id]);
        $b->setTranslations('title', array_map(fn ($v) => (string) $v, $this->title) + [$this->uz() => ''])
            ->setTranslations('text', $this->text)->setTranslations('button', $this->button);
        if (blank($b->title)) {
            $b->title = __('Banner title');
        }
        $b->image_path = $this->removeImage ? null : $saved?->image_path;
        $b->image_mobile_path = $this->removeMobile ? null : $saved?->image_mobile_path;
        $b->setRelation('seller', $this->seller_id ? Seller::find($this->seller_id) : null);
        $b->setRelation('brand', $this->brand_option_id ? AttributeOption::with('attribute')->find($this->brand_option_id) : null);

        return $b;
    }

    public function render(): View
    {
        $tmp = fn ($f) => $f && method_exists($f, 'temporaryUrl') ? rescue(fn () => $f->temporaryUrl(), null, false) : null;

        return view('livewire.admin.super.banners', [
            'banners' => Banner::with(['seller', 'brand'])->orderBy('sort')->orderBy('id')->get(),
            'preview' => $this->editing ? $this->previewBanner() : null,
            'previewImage' => $tmp($this->image),
            'previewMobile' => $tmp($this->imageMobile),
            'sellers' => Seller::verified()->orderBy('name')->with('city')->get(['id', 'name', 'city_id', 'city_other']),
            // One entry per brand name (Zebra is a printer, terminal, scanner, ribbon and accessory brand): the banner
            // opens every product of that name anyway.
            'brands' => $this->editing && $this->kind === 'brand'
                ? $this->brandOptions()->unique(fn (AttributeOption $o) => mb_strtolower((string) $o->value))->sortBy(fn (AttributeOption $o) => mb_strtolower((string) $o->value))->values()
                : collect(),
            'locales' => config('labelstock.locales'),
            'themes' => Banner::THEMES,
        ])->title(__('Banners'));
    }
}
