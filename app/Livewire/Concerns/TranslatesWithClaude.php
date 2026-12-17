<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Contracts\CatalogTranslator;
use App\Exceptions\TranslationFailed;
use App\Models\Concerns\HasTranslations;

/**
 * "Fill missing translations" button for admin forms. Sends the Uzbek texts
 * that still lack translations to Claude and fills only the empty fields,
 * so the admin's own corrections are never overwritten.
 */
trait TranslatesWithClaude
{
    /**
     * @param  array<string, array{values: array<string, string>, context: string}>  $fields  key => [locale => text] + context
     * @return array<string, array<string, string>> key => filled [locale => text]
     */
    protected function fillMissingTranslations(CatalogTranslator $translator, array $fields): array
    {
        $default = HasTranslations::defaultLocale();
        $locales = HasTranslations::otherLocales();

        $todo = collect($fields)
            ->filter(fn (array $f) => trim($f['values'][$default] ?? '') !== ''
                && collect($locales)->contains(fn ($l) => trim($f['values'][$l] ?? '') === ''))
            ->map(fn (array $f) => ['text' => trim($f['values'][$default]), 'context' => $f['context']])
            ->all();

        $this->resetErrorBag('translate');

        if ($todo === []) {
            $this->translateNotice = __('Nothing to translate: every field is already filled.');

            return collect($fields)->map(fn ($f) => $f['values'])->all();
        }

        try {
            $translated = $translator->translate($todo);
        } catch (TranslationFailed $e) {
            $this->addError('translate', $e->getMessage());

            return collect($fields)->map(fn ($f) => $f['values'])->all();
        }

        $this->translateNotice = __('Translations filled by Claude. Check them, then save.');

        return collect($fields)->map(function (array $f, string $key) use ($translated, $locales) {
            $values = $f['values'];
            foreach ($locales as $locale) {
                if (trim($values[$locale] ?? '') === '' && isset($translated[$key][$locale])) {
                    $values[$locale] = $translated[$key][$locale];
                }
            }

            return $values;
        })->all();
    }

    /** @return array<string, string> empty value for every locale */
    protected static function blankTranslations(): array
    {
        return array_fill_keys(array_keys(config('labelstock.locales')), '');
    }
}
