<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use App\Support\ImagePlaceholders;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** A news post on the storefront (/news). Visible when active and its publish time has come. */
class News extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'excerpt', 'body'];

    protected $fillable = ['title', 'excerpt', 'body', 'is_active', 'published_at'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (News $news) {
            if (blank($news->slug)) {
                $base = Str::slug(Str::limit($news->title, 80, '')) ?: 'news';
                $slug = $base;
                for ($i = 2; static::where('slug', $slug)->whereKeyNot($news->id)->exists(); $i++) {
                    $slug = $base.'-'.$i;
                }
                $news->slug = $slug;
            }
        });
        // Rows go with the cascade; delete the picture files first.
        static::deleting(fn (News $news) => $news->images->each->delete());
        static::deleted(fn (News $news) => $news->image_path && Storage::disk('public')->delete($news->image_path));
    }

    /** Pictures for the [[image:key|caption]] placeholders in the body. */
    public function images(): HasMany
    {
        return $this->hasMany(NewsImage::class);
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_active', true)->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->is_active && $this->published_at !== null && $this->published_at->isPast();
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    /** Excerpt, or the start of the body. */
    public function summary(): string
    {
        return $this->t('excerpt') ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->bodyHtml(withImages: false)))), 220);
    }

    /**
     * The body as HTML: Markdown (## headings, lists, **bold**); raw HTML and unsafe links are stripped.
     * [[image:key|caption]] lines become the uploaded picture for that key; without one they are left out.
     */
    public function bodyHtml(?string $locale = null, bool $withImages = true): string
    {
        $urls = $withImages ? $this->images->mapWithKeys(fn (NewsImage $i) => [$i->key => $i->url()])->all() : [];

        return ImagePlaceholders::toHtml((string) $this->t('body', $locale), $urls);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
