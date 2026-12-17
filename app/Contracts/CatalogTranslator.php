<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Exceptions\TranslationFailed;

/** Translates short catalog strings from the default locale (uz) into the other site languages. */
interface CatalogTranslator
{
    /**
     * @param  array<string, array{text: string, context: string}>  $items  key => Uzbek text + what it is
     * @return array<string, array<string, string>> key => [locale => translation] for every non-default locale
     *
     * @throws TranslationFailed
     */
    public function translate(array $items): array;
}
