<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Exceptions\TranslationFailed;

/** Writes search texts (title, description, category intro) in every site language from facts about a page. */
interface SeoWriter
{
    /**
     * @param  array<string, mixed>  $brief  facts about the page (what it is, real counts, categories, sizes…)
     * @param  list<string>  $fields  any of title, description, intro
     * @param  string  $focus  words the admin wants the texts to aim at (may be empty)
     * @return array<string, array<string, string>> field => [locale => text] for every site language
     *
     * @throws TranslationFailed
     */
    public function write(array $brief, array $fields, string $focus = ''): array;
}
