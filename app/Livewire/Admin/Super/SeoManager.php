<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Contracts\CatalogTranslator;
use App\Livewire\Concerns\TranslatesWithClaude;
use App\Models\Category;
use App\Models\Setting;
use App\Support\SeoSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Super admin → Tools → SEO (2026-12-17). Three tabs:
 *  - pages: own title / description for the key pages, per language (empty = the automatic text);
 *  - categories: title / description for search results and an intro shown on the category page;
 *  - site: default share picture, Google / Yandex verification, Google Analytics and Yandex Metrica.
 */
#[Layout('components.layouts.admin')]
class SeoManager extends Component
{
    use TranslatesWithClaude, WithFileUploads;

    #[Url(except: 'pages')]
    public string $tab = 'pages';

    /** The page key or category id being edited. */
    public ?string $editing = null;

    /** @var array<string, string> locale => text */
    public array $title = [];

    public array $description = [];

    public array $intro = [];

    /** @var array<string, string> */
    public array $site = [];

    public $ogImage;

    public bool $removeOgImage = false;

    public ?string $notice = null;

    public ?string $translateNotice = null;

    /** Words the admin wants the texts to aim at (for "Write with Claude"). */
    public string $focus = '';

    public function mount(): void
    {
        $this->site = SeoSettings::site();
    }

    public function updatedTab(): void
    {
        $this->cancel();
    }

    public function edit(string $key): void
    {
        $this->resetErrorBag();
        $this->notice = $this->translateNotice = null;
        $this->editing = $key;
        $blank = self::blankTranslations();
        if ($this->tab === 'categories') {
            $category = Category::findOrFail((int) $key);
            $this->title = $category->translationsOf('seo_title');
            $this->description = $category->translationsOf('seo_description');
            $this->intro = $category->translationsOf('seo_intro');
        } else {
            abort_unless(in_array($key, SeoSettings::PAGES, true), 404);
            $saved = SeoSettings::pages()[$key] ?? [];
            $this->title = array_merge($blank, array_map('strval', (array) ($saved['title'] ?? [])));
            $this->description = array_merge($blank, array_map('strval', (array) ($saved['description'] ?? [])));
            $this->intro = $blank;
        }
    }

    public function cancel(): void
    {
        $this->editing = null;
        $this->resetErrorBag();
    }

    public function translate(CatalogTranslator $translator): void
    {
        $fields = [
            'title' => ['values' => $this->title, 'context' => 'SEO page title for search results of a B2B marketplace for surplus adhesive labels in Uzbekistan (max 60 chars, keep the brand "LabelStock" as is)'],
            'description' => ['values' => $this->description, 'context' => 'SEO meta description for search results (max 160 chars), plain and factual'],
        ];
        if ($this->tab === 'categories') {
            $fields['intro'] = ['values' => $this->intro, 'context' => 'Intro paragraph at the top of a catalog category page, plain text (max 1500 chars); keep line breaks'];
        }
        $filled = $this->fillMissingTranslations($translator, $fields);
        $this->title = $filled['title'];
        $this->description = $filled['description'];
        $this->intro = $filled['intro'] ?? $this->intro;
    }

    /**
     * "Write with Claude": search texts in every language from real facts about the page. Only empty fields are filled,
     * so the admin's own words stay; clear a field to have it written again.
     */
    public function write(\App\Contracts\SeoWriter $writer): void
    {
        $this->resetErrorBag('translate');
        $fields = ['title', 'description'];
        if ($this->tab === 'categories') {
            $fields[] = 'intro';
        }
        $locales = array_keys(config('labelstock.locales'));
        $todo = array_values(array_filter($fields, fn ($f) => collect($locales)->contains(fn ($l) => trim((string) ($this->{$f}[$l] ?? '')) === '')));
        if ($todo === []) {
            $this->translateNotice = __('Every field is already filled. Clear the ones Claude should write again.');

            return;
        }

        try {
            $written = $writer->write($this->brief(), $todo, $this->focus);
        } catch (\App\Exceptions\TranslationFailed $e) {
            $this->addError('translate', $e->getMessage());

            return;
        }

        foreach ($todo as $f) {
            foreach ($locales as $l) {
                if (trim((string) ($this->{$f}[$l] ?? '')) === '' && isset($written[$f][$l])) {
                    $this->{$f}[$l] = $written[$f][$l];
                }
            }
        }
        $this->translateNotice = __('Texts written by Claude. Check them, then save.');
    }

    /** Facts about the page being edited (public facts only: what buyers and sellers see). */
    private function brief(): array
    {
        $stats = app(\App\Support\StorefrontStats::class);
        $categories = $stats->menu()->map(fn ($row) => $row['category']->t('name', 'en').' ('.$row['category']->t('name', 'uz').')'
            .($row['category']->children->isNotEmpty() ? ': '.$row['category']->children->map(fn ($c) => $c->t('name', 'en'))->implode(', ') : ''))->values()->all();

        if ($this->tab === 'categories') {
            $category = Category::with(['parent', 'children', 'attributes.options', 'parent.attributes.options'])->findOrFail((int) $this->editing);

            return $this->categoryBrief($category);
        }

        $base = ['site' => 'LabelStock', 'url' => lroute(match ($this->editing) { 'news' => 'news.index', default => (string) $this->editing }), 'categories' => $categories];

        return $base + match ($this->editing) {
            'home' => [
                'page' => 'Home page: search by spec, label sizes, cores and materials that are in Stock now, categories, fresh Stock, why buy surplus, how it works, FAQ.',
                'label_sizes_in_stock' => collect(app(\App\Support\HomeFinder::class)->tabs())->flatMap(fn ($t) => collect($t['chips'])->pluck('label')->map(fn ($l) => $t['label'].': '.$l))->take(30)->values()->all(),
            ],
            'catalog' => ['page' => 'Catalog of all listings: every category, search, filters by spec, sort by price or date.'],
            'news' => [
                'page' => 'News and know-how articles about labels, ribbons, printers and the surplus label market.',
                'latest_articles' => \App\Models\News::published()->latest('published_at')->limit(8)->get()->map(fn ($n) => $n->t('title', 'en'))->all(),
            ],
            'about' => ['page' => 'About LabelStock: what the marketplace is, who sells (producers, resellers, companies with labels they no longer need), how buyers send requests.'],
            'contacts' => ['page' => 'Contacts of LabelStock: phone, email, Telegram, for questions about listing Stock and buying.'],
            'sell' => ['page' => 'Sell labels: one short form, no password. Companies list leftover labels and thermal paper for free: size, quantity, price, contacts; they follow requests on a private link and in Telegram.'],
            default => [],
        };
    }

    private function categoryBrief(Category $category): array
    {
        $ids = $category->children->pluck('id')->push($category->id);
        $live = \App\Models\Listing::visibleOnStorefront()->whereIn('category_id', $ids)->select('listings.id');
        $inStock = \App\Models\ListingAttributeValue::whereIn('listing_id', $live)->whereNotNull('attribute_option_id')
            ->distinct()->pluck('attribute_option_id')->flip();

        $parameters = $category->fieldAttributes()->take(25)->map(function ($a) use ($inStock) {
            $options = $a->options->reject(fn ($o) => $o->t('value', 'en') === 'Other')
                ->sortByDesc(fn ($o) => isset($inStock[$o->id]))->take(15)
                ->map(fn ($o) => $o->t('value', 'en').(isset($inStock[$o->id]) ? ' (in Stock now)' : ''))->values()->all();

            return array_filter(['name' => $a->t('name', 'en'), 'unit' => $a->unit ?: null, 'options' => $options ?: null]);
        })->values()->all();

        return array_filter([
            'site' => 'LabelStock',
            'page' => 'Category page with filters by these specs',
            'url' => lroute('catalog.category', $category),
            'category' => ['en' => $category->t('name', 'en'), 'uz' => $category->t('name', 'uz'), 'ru' => $category->t('name', 'ru'), 'zh' => $category->t('name', 'zh')],
            'parent_category' => $category->parent?->t('name', 'en'),
            'sub_categories' => $category->children->map(fn ($c) => $c->t('name', 'en'))->values()->all() ?: null,
            'kind' => $category->isStock() ? 'Surplus Stock lots (overstock from producers and companies), listing is free' : 'Equipment and supplies for sale from verified sellers',
            'parameters' => $parameters,
        ]);
    }

    public function save(): void
    {
        $this->validate([
            'title.*' => ['nullable', 'string', 'max:120'],
            'description.*' => ['nullable', 'string', 'max:300'],
            'intro.*' => ['nullable', 'string', 'max:3000'],
        ], [], ['title.*' => __('Title'), 'description.*' => __('Description'), 'intro.*' => __('Intro')]);

        $clean = fn (array $values) => array_map(fn ($v) => trim((string) $v), $values);

        if ($this->tab === 'categories') {
            $category = Category::findOrFail((int) $this->editing);
            $category->setTranslations('seo_title', $clean($this->title))
                ->setTranslations('seo_description', $clean($this->description))
                ->setTranslations('seo_intro', $clean($this->intro));
            foreach (['seo_title', 'seo_description', 'seo_intro'] as $f) {
                if (trim((string) $category->getAttribute($f)) === '') {
                    $category->setAttribute($f, null);
                }
            }
            $category->save();
        } else {
            $pages = SeoSettings::pages();
            $pages[$this->editing] = ['title' => array_filter($clean($this->title)), 'description' => array_filter($clean($this->description))];
            Setting::put('seo.pages', array_filter($pages, fn ($p) => $p['title'] || $p['description']));
        }

        $this->forgetPageCache();
        $this->notice = __('Saved.');
        $this->editing = null;
    }

    public function saveSite(): void
    {
        // A pasted <meta … content="…"> tag works too: keep only the code.
        foreach (['google_verification', 'yandex_verification'] as $f) {
            if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', (string) ($this->site[$f] ?? ''), $m)) {
                $this->site[$f] = $m[1];
            }
        }
        $this->site = array_map(fn ($v) => trim((string) $v), array_intersect_key($this->site, array_flip(SeoSettings::SITE_FIELDS)));
        $this->site['google_analytics'] = strtoupper($this->site['google_analytics'] ?? '');

        $this->validate([
            'site.google_verification' => ['nullable', 'regex:/^[A-Za-z0-9_\-]{10,100}$/'],
            'site.yandex_verification' => ['nullable', 'regex:/^[A-Za-z0-9]{8,64}$/'],
            'site.google_analytics' => ['nullable', 'regex:/^G-[A-Z0-9]{4,15}$/'],
            'site.yandex_metrica' => ['nullable', 'regex:/^\d{5,12}$/'],
            'ogImage' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'site.google_analytics.regex' => __('A Google Analytics id looks like G-XXXXXXXXXX.'),
            'site.yandex_metrica.regex' => __('A Yandex Metrica counter is a number.'),
        ], [
            'site.google_verification' => __('Google Search Console code'), 'site.yandex_verification' => __('Yandex Webmaster code'),
            'ogImage' => __('Share picture'),
        ]);

        $old = SeoSettings::site()['og_image'];
        $path = $old;
        if ($this->ogImage) {
            $path = $this->ogImage->store('seo', 'public');
        } elseif ($this->removeOgImage) {
            $path = '';
        }
        if ($old !== '' && $old !== $path) {
            Storage::disk('public')->delete($old);
        }
        $this->site['og_image'] = $path;

        Setting::put('seo.site', $this->site);
        $this->reset(['ogImage', 'removeOgImage']);
        $this->forgetPageCache();
        $this->notice = __('Saved.');
    }

    public function dropOgImage(): void
    {
        $this->ogImage = null;
        $this->removeOgImage = true;
    }

    /** Cached storefront pages (home) show the new texts at once. */
    private function forgetPageCache(): void
    {
        \App\Support\HomePageCache::bump();
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> key => [name, automatic title, automatic description] */
    private function pageDefaults(): array
    {
        return [
            'home' => [__('Home'), __('Surplus adhesive labels in Uzbekistan').' | LabelStock', __('Producers and resellers across Uzbekistan list their extra rolls here. Filter by size, core and material, see the exact layout, and ask the seller for a price.')],
            'catalog' => [__('Catalog'), __('All listings').' | LabelStock', __('All surplus label batches, ribbons, printers and scanners from verified sellers in Uzbekistan. Filter by exact spec and ask for a price.')],
            'news' => [__('News'), __('News').' | LabelStock', __('LabelStock news: new categories, features and the surplus label market in Uzbekistan.')],
            'about' => [__('About'), __('About LabelStock').' | LabelStock', __('LabelStock is a marketplace for surplus adhesive labels, ribbons and auto-ID equipment in Uzbekistan: verified sellers, request a quote, the seller contacts you.')],
            'contacts' => [__('Contacts'), __('Contacts').' | LabelStock', __('Contact LabelStock: questions about listing your stock, verification or the catalog.')],
            'sell' => [__('Sell labels'), __('Sell your labels').' | LabelStock', __('Have labels you no longer need? List them on LabelStock in one form: sizes, quantity and your contacts. Free, no password.')],
        ];
    }

    public function render(): View
    {
        $locales = array_keys(config('labelstock.locales'));
        $pages = SeoSettings::pages();
        $filled = fn (array $values) => collect($locales)->mapWithKeys(fn ($l) => [$l => trim((string) ($values[$l] ?? '')) !== ''])->all();

        $categories = $this->tab === 'categories'
            ? Category::with('parent')->orderByRaw('coalesce(parent_id, id), parent_id is not null, sort, id')->get()
            : collect();

        $url = null;
        $defaults = $this->pageDefaults();
        if ($this->editing !== null) {
            if ($this->tab === 'categories' && ($c = $categories->firstWhere('id', (int) $this->editing))) {
                $url = lroute('catalog.category', $c);
                $autoTitle = __($c->isStock() ? ':category: surplus and stock' : ':category: for sale', ['category' => $c->t('name')]).' | LabelStock';
                $autoDescription = __(':category from verified sellers in Uzbekistan. Filter by the exact spec you need and ask the seller for a price.', ['category' => $c->t('name')]);
            } elseif (isset($defaults[$this->editing])) {
                $url = lroute(match ($this->editing) { 'news' => 'news.index', default => $this->editing });
                [, $autoTitle, $autoDescription] = $defaults[$this->editing];
            }
        }

        return view('livewire.admin.super.seo-manager', [
            'locales' => $locales,
            'pageRows' => collect($defaults)->map(fn ($d, $key) => [
                'name' => $d[0], 'title' => $filled((array) ($pages[$key]['title'] ?? [])), 'description' => $filled((array) ($pages[$key]['description'] ?? [])),
            ]),
            'categoryRows' => $categories->map(fn (Category $c) => [
                'id' => $c->id, 'name' => $c->t('name'), 'sub' => $c->parent_id !== null, 'active' => $c->is_active,
                'title' => $filled($c->translationsOf('seo_title')), 'description' => $filled($c->translationsOf('seo_description')),
                'intro' => $filled($c->translationsOf('seo_intro')),
            ]),
            'url' => $url,
            'autoTitle' => $autoTitle ?? '',
            'autoDescription' => $autoDescription ?? '',
            'ogUrl' => $this->ogImage ? $this->ogImage->temporaryUrl() : ($this->removeOgImage ? null : SeoSettings::ogImage()),
        ])->title(__('SEO'));
    }
}
