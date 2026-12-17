<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Exceptions\ImageGenerationFailed;

/** Draws a picture from an English prompt. */
interface ImageGenerator
{
    /**
     * @param  string  $size  e.g. 1536x1024 (landscape)
     * @return string JPEG bytes
     *
     * @throws ImageGenerationFailed
     */
    public function generate(string $prompt, string $size = '1536x1024'): string;
}
