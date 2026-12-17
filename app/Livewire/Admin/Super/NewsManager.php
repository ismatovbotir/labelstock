<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Contracts\CatalogTranslator;
use App\Livewire\Concerns\TranslatesWithClaude;
use App\Models\News;
use App\Models\NewsImage;
use App\Exceptions\ImageGenerationFailed;
use App\Services\NewsPictureAi;
use App\Support\ImagePlaceholders;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/** Super admin: site news in 4 languages (Uzbek required), with an optional cover image. */
#[Layout('components.layouts.admin')]
class NewsManager extends Component
{
    use TranslatesWithClaude, WithFileUploads, WithPagination;

    public ?int $editingId = null;

    public bool $editing = false;

    /** @var array<string, string> locale => text */
    public array $title = [];

    public array $excerpt = [];

    public array $body = [];

    public bool $is_active = true;

    public string $published_at = '';

    public $image;

    public bool $removeImage = false;

    /** @var array<string, mixed> placeholder key => uploaded picture (one per key, shared by every language) */
    public array $photos = [];

    /** @var list<string> placeholder keys whose saved picture is to be removed */
    public array $removePhotos = [];

    /** AI cover not saved yet (draft path on the public disk). */
    #[Locked]
    public ?string $aiCover = null;

    /** @var array<string, string> placeholder key => AI picture not saved yet (draft path) */
    #[Locked]
    public array $aiPhotos = [];

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('manage-catalog');
    }

    public function create(): void
    {
        $this->resetForm();
        $this->editing = true;
        $this->published_at = now()->format('Y-m-d\TH:i');
    }

    public function edit(int $id): void
    {
        $news = News::findOrFail($id);
        $this->resetForm();
        $this->editingId = $news->id;
        $this->editing = true;
        $this->title = $news->translationsOf('title');
        $this->excerpt = $news->translationsOf('excerpt');
        $this->body = $news->translationsOf('body');
        $this->is_active = $news->is_active;
        $this->published_at = (string) $news->published_at?->format('Y-m-d\TH:i');
    }

    public function cancel(): void
    {
        $this->discardDraft($this->aiCover);
        foreach ($this->aiPhotos as $draft) {
            $this->discardDraft($draft);
        }
        $this->resetForm();
    }

    public function translate(CatalogTranslator $translator): void
    {
        $filled = $this->fillMissingTranslations($translator, [
            'title' => ['values' => $this->title, 'context' => 'News headline on a B2B marketplace for surplus labels'],
            'excerpt' => ['values' => $this->excerpt, 'context' => 'Short summary of a news post (max 300 chars)'],
            'body' => ['values' => $this->body, 'context' => 'News post body text; keep paragraphs and line breaks'],
        ]);
        $this->title = $filled['title'];
        $this->excerpt = $filled['excerpt'];
        $this->body = $filled['body'];
    }

    public function save(): void
    {
        $uz = array_key_first(config('labelstock.locales'));
        $this->validate([
            "title.$uz" => ['required', 'string', 'max:200'],
            'title.*' => ['nullable', 'string', 'max:200'],
            'excerpt.*' => ['nullable', 'string', 'max:300'],
            "body.$uz" => ['required', 'string', 'max:20000'],
            'body.*' => ['nullable', 'string', 'max:20000'],
            'published_at' => ['nullable', 'date'],
            'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'photos.*' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ], [], ["title.$uz" => __('Title'), "body.$uz" => __('Text'), 'photos.*' => __('Picture')]);

        $news = $this->editingId ? News::findOrFail($this->editingId) : new News(['body' => '']);
        $news->setTranslations('title', $this->title);
        $news->setTranslations('excerpt', $this->excerpt);
        $news->setTranslations('body', $this->body);
        $news->is_active = $this->is_active;
        $news->published_at = $this->published_at !== '' ? $this->published_at : ($this->is_active ? now() : null);
        $news->author_id ??= auth()->id();

        if (($this->removeImage || $this->image) && $news->image_path) {
            Storage::disk('public')->delete($news->image_path);
            $news->image_path = null;
        }
        if ($this->image) {
            $news->image_path = $this->image->store('news', 'public');
        } elseif (NewsPictureAi::isDraft($this->aiCover)) {
            if ($news->image_path) {
                Storage::disk('public')->delete($news->image_path);
            }
            $news->image_path = 'news/'.basename($this->aiCover);
            Storage::disk('public')->move($this->aiCover, $news->image_path);
            $this->aiCover = null;
        }
        $news->save();
        $this->savePhotos($news);

        $this->resetForm();
        $this->notice = __('News saved.');
    }

    /**
     * Placeholders found in the text of any language, in order: key => caption (in the first language
     * that has it) and the languages that contain it, so a missing one can be spotted.
     *
     * @return array<string, array{caption: string, locales: list<string>}>
     */
    public function placeholders(): array
    {
        $found = [];
        foreach ($this->body as $locale => $text) {
            foreach (ImagePlaceholders::find((string) $text) as $key => $caption) {
                $found[$key] ??= ['caption' => '', 'locales' => []];
                $found[$key]['caption'] = $found[$key]['caption'] ?: $caption;
                $found[$key]['locales'][] = $locale;
            }
        }

        return $found;
    }

    public function dropPhoto(string $key): void
    {
        unset($this->photos[$key]);
        $this->discardDraft($this->aiPhotos[$key] ?? null);
        unset($this->aiPhotos[$key]);
        $this->removePhotos = array_values(array_unique([...$this->removePhotos, $key]));
    }

    /** Store the uploaded pictures; remove the ones dropped and the ones whose placeholder left the text. */
    private function savePhotos(News $news): void
    {
        $keys = array_keys($this->placeholders());
        $news->images()->get()->each(function (NewsImage $image) use ($keys): void {
            if (! in_array($image->key, $keys, true) || in_array($image->key, $this->removePhotos, true)
                || isset($this->photos[$image->key]) || isset($this->aiPhotos[$image->key])) {
                $image->delete();
            }
        });
        foreach ($this->photos as $key => $file) {
            if ($file && in_array($key, $keys, true)) {
                $news->images()->create(['key' => $key, 'path' => $file->store("news/{$news->id}", 'public')]);
            }
        }
        foreach ($this->aiPhotos as $key => $draft) {
            if (! isset($this->photos[$key]) && in_array($key, $keys, true) && NewsPictureAi::isDraft($draft)) {
                $path = "news/{$news->id}/".basename($draft);
                Storage::disk('public')->move($draft, $path);
                $news->images()->create(['key' => $key, 'path' => $path]);
            }
        }
        $this->aiPhotos = [];
    }

    /** ✨ Cover banner drawn by AI from the article (Claude writes the prompt, the image service draws it). */
    public function generateCover(NewsPictureAi $ai): void
    {
        [$title, $body] = $this->articleText();
        if ($body === '') {
            $this->addError('ai', __('Write the article text first.'));

            return;
        }
        $this->runAi(function () use ($ai, $title, $body): void {
            $this->discardDraft($this->aiCover);
            $this->aiCover = $ai->cover($title, $body);
            $this->reset(['image', 'removeImage']);
        });
    }

    /** ✨ The picture for one placeholder, drawn by AI from its caption and section. */
    public function generatePhoto(NewsPictureAi $ai, string $key): void
    {
        $placeholder = $this->placeholders()[$key] ?? null;
        if ($placeholder === null) {
            return;
        }
        [$title, $body] = $this->articleText();
        $this->runAi(function () use ($ai, $title, $body, $key, $placeholder): void {
            $draft = $ai->figure($title, $body, $key, $this->englishCaption($key) ?? $placeholder['caption']);
            $this->discardDraft($this->aiPhotos[$key] ?? null);
            unset($this->photos[$key]);
            $this->aiPhotos[$key] = $draft;
            $this->removePhotos = array_values(array_diff($this->removePhotos, [$key]));
        });
    }

    public function updatedImage(): void
    {
        $this->discardDraft($this->aiCover);
        $this->aiCover = null;
    }

    public function updatedPhotos($value, string $key): void
    {
        $this->discardDraft($this->aiPhotos[$key] ?? null);
        unset($this->aiPhotos[$key]);
    }

    private function runAi(callable $work): void
    {
        $this->resetErrorBag('ai');
        @set_time_limit(240);
        try {
            $work();
        } catch (ImageGenerationFailed $e) {
            $this->addError('ai', $e->getMessage());
        }
    }

    /** @return array{0: string, 1: string} title and body, English if written, else Uzbek */
    private function articleText(): array
    {
        $uz = array_key_first(config('labelstock.locales'));
        $locale = trim($this->body['en'] ?? '') !== '' ? 'en' : $uz;

        return [trim($this->title[$locale] ?? '') ?: trim($this->title[$uz] ?? ''), trim($this->body[$locale] ?? '')];
    }

    private function englishCaption(string $key): ?string
    {
        return ImagePlaceholders::find((string) ($this->body['en'] ?? ''))[$key] ?? null ?: null;
    }

    private function discardDraft(?string $path): void
    {
        if (NewsPictureAi::isDraft($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public function toggle(int $id): void
    {
        $news = News::findOrFail($id);
        $news->is_active = ! $news->is_active;
        $news->published_at ??= now();
        $news->save();
    }

    public function delete(int $id): void
    {
        News::findOrFail($id)->delete();
        $this->notice = __('News deleted.');
    }

    private function resetForm(): void
    {
        $empty = array_fill_keys(array_keys(config('labelstock.locales')), '');
        $this->reset(['editingId', 'editing', 'image', 'removeImage', 'notice', 'photos', 'removePhotos', 'aiCover', 'aiPhotos']);
        $this->title = $this->excerpt = $this->body = $empty;
        $this->is_active = true;
        $this->published_at = '';
        $this->resetValidation();
    }

    public function render(): View
    {
        if ($this->title === []) {
            $this->resetForm();
        }

        $saved = $this->editingId
            ? NewsImage::where('news_id', $this->editingId)->get()->keyBy('key')->reject(fn ($i) => in_array($i->key, $this->removePhotos, true))
            : collect();

        return view('livewire.admin.super.news-manager', [
            'placeholders' => $this->editing ? $this->placeholders() : [],
            'savedPhotos' => $saved,
            'coverUrl' => $this->aiCover ? Storage::disk('public')->url($this->aiCover)
                : ($this->editingId && ! $this->removeImage ? News::find($this->editingId)?->imageUrl() : null),
            'aiReady' => filled(config('services.openai.key')),
            'items' => News::latest('published_at')->latest('id')->paginate(20),
            'locales' => config('labelstock.locales'),
        ])->title(__('News'));
    }
}
