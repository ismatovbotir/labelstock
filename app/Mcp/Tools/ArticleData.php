<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\News;
use App\Models\PageView;
use App\Support\ImagePlaceholders;
use App\Support\Locales;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Carbon;
use Laravel\Mcp\Request;

/** What the article tools share: the input fields, finding an article and what is returned about it. */
trait ArticleData
{
    private const LIMITS = ['title' => 200, 'excerpt' => 300, 'body' => 20000];

    /** title_uz, title_en, … body_zh, published_at */
    protected function textFields(JsonSchema $schema, bool $new): array
    {
        $about = ['title' => 'Title', 'excerpt' => 'Short summary for the card and search results', 'body' => 'Full text in Markdown'];
        $fields = [];
        foreach (self::LIMITS as $field => $max) {
            foreach (config('labelstock.locales') as $locale => $language) {
                $fields["{$field}_{$locale}"] = $schema->string()->max($max)->description("{$about[$field]}, {$language} (up to {$max} characters).");
            }
        }
        if ($new) {
            $fields['title_'.Locales::default()]->required();
            $fields['body_'.Locales::default()]->required();
        }

        return $fields + ['published_at' => $schema->string()->description('Publish time, ISO 8601, Tashkent time when no offset is given. A future time = scheduled.')];
    }

    protected function textRules(bool $new): array
    {
        $rules = ['published_at' => ['nullable', 'date']];
        foreach (self::LIMITS as $field => $max) {
            foreach (Locales::all() as $locale) {
                $must = $locale === Locales::default() && $field !== 'excerpt';
                $rules["{$field}_{$locale}"] = [$must ? ($new ? 'required' : 'filled') : 'nullable', 'string', 'max:'.$max];
            }
        }

        return $rules;
    }

    /** Puts the given texts into the article; languages and fields that weren't sent stay as they are. */
    protected function fillTexts(News $news, array $data): void
    {
        foreach (array_keys(self::LIMITS) as $field) {
            $values = $news->translationsOf($field);
            foreach (Locales::all() as $locale) {
                if (array_key_exists("{$field}_{$locale}", $data)) {
                    $values[$locale] = trim((string) $data["{$field}_{$locale}"]);
                }
            }
            $news->setTranslations($field, $values);
        }
        if (filled($data['published_at'] ?? null)) {
            $news->published_at = Carbon::parse($data['published_at'], config('app.timezone'))->setTimezone(config('app.timezone'));
        }
    }

    protected function findArticle(Request $request): ?News
    {
        $data = $request->validate(['id' => ['nullable', 'integer'], 'slug' => ['nullable', 'string', 'max:255', 'required_without:id']]);

        return isset($data['id']) ? News::find($data['id']) : News::where('slug', $data['slug'])->first();
    }

    protected function findFields(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Article id (from list-articles).'),
            'slug' => $schema->string()->description('Or its slug: the last part of the address /news/{slug}.'),
        ];
    }

    /** @return array<string, mixed> */
    protected function describe(News $news, bool $full = false): array
    {
        $texts = fn (string $field) => array_filter($news->translationsOf($field), fn (string $v) => $v !== '');
        $out = [
            'id' => $news->id,
            'slug' => $news->slug,
            'url' => route('news.show', $news->slug),
            'status' => $news->isPublished() ? 'public' : ($news->is_active && $news->published_at ? 'scheduled' : 'hidden'),
            'published_at' => $news->published_at?->toIso8601String(),
            'title' => $texts('title'),
            'languages_without_text' => array_values(array_diff(Locales::all(), array_keys($texts('body')))),
            'has_cover' => $news->image_path !== null,
        ];
        if (! $full) {
            return $out;
        }
        $wanted = [];
        foreach ($texts('body') as $body) {
            $wanted += ImagePlaceholders::find($body);
        }
        $views = PageView::where('page', 'article')->where('subject_id', $news->id)->where('created_at', '>=', now()->subDays(30));

        return $out + [
            'excerpt' => $texts('excerpt'),
            'body' => $texts('body'),
            'pictures_not_uploaded' => array_values(array_diff(array_keys($wanted), $news->images()->pluck('key')->all())),
            'views_30_days' => $views->count(),
        ];
    }
}
