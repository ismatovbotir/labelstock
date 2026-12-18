<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * SEO settings the super admin edits (Tools → SEO, 2026-12-17). Stored in `settings`:
 *  - seo.pages: own title / description per key page and language (empty = the automatic text of that language);
 *  - seo.site: default share picture, Google / Yandex verification codes, Google Analytics and Yandex Metrica ids.
 * Category SEO lives on the categories table (seo_title, seo_description, seo_intro).
 */
final class SeoSettings
{
    public const PAGES = ['home', 'catalog', 'news', 'about', 'contacts', 'sell'];

    public const SITE_FIELDS = ['google_verification', 'yandex_verification', 'google_analytics', 'yandex_metrica', 'og_image'];

    /** @return array<string, array{title: array<string, string>, description: array<string, string>}> */
    public static function pages(): array
    {
        return (array) Setting::get('seo.pages', []);
    }

    /** @return array<string, string> */
    public static function site(): array
    {
        return array_merge(array_fill_keys(self::SITE_FIELDS, ''), array_filter((array) Setting::get('seo.site', []), 'is_string'));
    }

    /** The admin's text for a page in the current language, or null (then the automatic text stays). */
    public static function pageText(string $page, string $field): ?string
    {
        $value = trim((string) (self::pages()[$page][$field][app()->getLocale()] ?? ''));

        return $value !== '' ? $value : null;
    }

    /** A translatable model field in the current language only: no Uzbek text on a Russian page. */
    public static function localOnly(Model $model, string $field): ?string
    {
        $locale = app()->getLocale();
        $value = $locale === \App\Support\Locales::default()
            ? $model->getAttribute($field)
            : ($model->getAttribute($field.'_i18n')[$locale] ?? null);
        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    public static function ogImage(): ?string
    {
        $path = self::site()['og_image'];

        return $path !== '' && Storage::disk('public')->exists($path) ? url(Storage::disk('public')->url($path)) : null;
    }
}
