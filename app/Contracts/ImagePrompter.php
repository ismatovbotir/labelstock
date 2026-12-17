<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Exceptions\ImageGenerationFailed;

/** Writes an image-generator prompt from article content. */
interface ImagePrompter
{
    /**
     * @param  'cover'|'figure'  $purpose  cover = banner for the whole article; figure = picture for one placeholder
     * @param  string  $context  the article text (cover) or the section around the placeholder (figure)
     * @param  string|null  $caption  what the picture must show (figure)
     *
     * @throws ImageGenerationFailed
     */
    public function prompt(string $purpose, string $title, string $context, ?string $caption = null): string;
}
