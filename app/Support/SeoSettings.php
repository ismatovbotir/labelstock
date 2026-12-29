<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * SEO settings the super admin edits (Tools → SEO, 2026-12-17). Stored in `settings`:
 *  - seo.pages: own title / description per key page and language (empty = the automatic text of that language);
 *  - seo.site: default share picture.
 * Google / Yandex verification codes, the Google Analytics, Tag Manager and Yandex Metrica ids come from .env (config services.seo),
 * never from the database (2026-12-29).
 * Category SEO lives on the categories table (seo_title, seo_description, seo_intro).
 */
final class SeoSettings
{
    public const PAGES = ['home', 'catalog', 'news', 'about', 'contacts', 'sell'];

    /** Key => [.env name, what a valid value looks like]. */
    public const KEYS = [
        'google_verification' => ['GOOGLE_SITE_VERIFICATION', '/^[A-Za-z0-9_\-]{10,100}$/'],
        'yandex_verification' => ['YANDEX_SITE_VERIFICATION', '/^[A-Za-z0-9]{8,64}$/'],
        'google_analytics' => ['GOOGLE_ANALYTICS_ID', '/^G-[A-Z0-9]{4,15}$/'],
        'google_tag_manager' => ['GOOGLE_TAG_MANAGER_ID', '/^GTM-[A-Z0-9]{4,12}$/'],
        'yandex_metrica' => ['YANDEX_METRICA_ID', '/^\d{5,12}$/'],
    ];

    /** @return array<string, array{title: array<string, string>, description: array<string, string>}> */
    public static function pages(): array
    {
        return (array) Setting::get('seo.pages', []);
    }

    /** The keys from .env for the public pages; a value that doesn't look right is left out ('' = not used). @return array<string, string> */
    public static function keys(): array
    {
        return array_map(fn (array $k) => $k['valid'] ? $k['value'] : '', self::keyStatus());
    }

    /** @return array<string, array{env: string, value: string, valid: bool}> for the admin page */
    public static function keyStatus(): array
    {
        $out = [];
        foreach (self::KEYS as $key => [$env, $pattern]) {
            $value = trim((string) config("services.seo.$key"));
            $out[$key] = ['env' => $env, 'value' => $value, 'valid' => preg_match($pattern, $value) === 1];
        }

        return $out;
    }

    /** Path of the default share picture on the public disk, '' without one. */
    public static function ogImagePath(): string
    {
        return (string) (Setting::get('seo.site', [])['og_image'] ?? '');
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
        $path = self::ogImagePath();

        return $path !== '' && Storage::disk('public')->exists($path) ? url(Storage::disk('public')->url($path)) : null;
    }
}
