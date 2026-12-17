<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ImageGenerator;
use App\Contracts\ImagePrompter;
use App\Support\ImagePlaceholders;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * AI pictures for a news post: Claude writes a prompt from the article, the image service draws it.
 * Files land in news/ai/ on the public disk until the post is saved.
 */
final class NewsPictureAi
{
    public const DRAFT_DIR = 'news/ai';

    public function __construct(private readonly ImagePrompter $prompter, private readonly ImageGenerator $images) {}

    /** A banner for the whole article. Returns the draft path. */
    public function cover(string $title, string $body): string
    {
        $prompt = $this->prompter->prompt('cover', $title, $this->plain($body));

        return $this->store($this->images->generate($prompt, '1536x1024'));
    }

    /** The picture for one [[image:key|caption]] placeholder, from its caption and section. Returns the draft path. */
    public function figure(string $title, string $body, string $key, string $caption): string
    {
        $prompt = $this->prompter->prompt('figure', $title, $this->section($body, $key), $caption ?: $key);

        return $this->store($this->images->generate($prompt, '1536x1024'));
    }

    public static function isDraft(?string $path): bool
    {
        return is_string($path) && preg_match('#^'.self::DRAFT_DIR.'/[a-z0-9-]{36}\.jpg$#', $path) === 1
            && Storage::disk('public')->exists($path);
    }

    private function store(string $bytes): string
    {
        $path = self::DRAFT_DIR.'/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    /** The ## section that holds the placeholder (falls back to the whole text). */
    private function section(string $body, string $key): string
    {
        foreach (preg_split('/^(?=## )/m', $body) as $part) {
            if (str_contains($part, "[[image:{$key}")) {
                return $this->plain($part);
            }
        }

        return $this->plain($body);
    }

    private function plain(string $markdown): string
    {
        return trim(preg_replace(ImagePlaceholders::PATTERN, '', $markdown));
    }
}
