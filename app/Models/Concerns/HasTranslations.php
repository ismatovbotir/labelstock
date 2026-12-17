<?php

declare(strict_types=1);

namespace App\Models\Concerns;

/**
 * Translatable text fields. The base column holds the default locale (uz);
 * other locales live in "{field}_i18n" JSON: {"en": "...", "ru": "...", "zh": "..."}.
 *
 * Models list their fields in `protected array $translatable = ['name'];`.
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        foreach ($this->translatable as $field) {
            $this->mergeCasts([$field.'_i18n' => 'array']);
            $this->mergeFillable([$field.'_i18n']);
        }
    }

    /** The field in the given (or current) locale, falling back to the default-locale value. */
    public function t(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        if ($locale !== self::defaultLocale()) {
            $value = $this->getAttribute($field.'_i18n')[$locale] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return $this->getAttribute($field);
    }

    /** @return array<string, string> locale => value, default locale included */
    public function translationsOf(string $field): array
    {
        $values = [self::defaultLocale() => (string) $this->getAttribute($field)];

        foreach (self::otherLocales() as $locale) {
            $values[$locale] = (string) ($this->getAttribute($field.'_i18n')[$locale] ?? '');
        }

        return $values;
    }

    /** Set a field from a locale => value map (empty translations are dropped). */
    public function setTranslations(string $field, array $values): static
    {
        $this->setAttribute($field, $values[self::defaultLocale()] ?? $this->getAttribute($field));

        $others = [];
        foreach (self::otherLocales() as $locale) {
            $value = trim((string) ($values[$locale] ?? ''));
            if ($value !== '') {
                $others[$locale] = $value;
            }
        }
        $this->setAttribute($field.'_i18n', $others ?: null);

        return $this;
    }

    public static function defaultLocale(): string
    {
        return array_key_first(config('labelstock.locales'));
    }

    /** @return list<string> */
    public static function otherLocales(): array
    {
        return array_values(array_diff(array_keys(config('labelstock.locales')), [self::defaultLocale()]));
    }
}
