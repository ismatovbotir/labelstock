<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Image placeholders in Markdown text: a line `[[image:key|caption]]`.
 * The key is the same in every language (one uploaded picture serves all of them);
 * only the caption is translated. Without a picture the placeholder is left out.
 */
final class ImagePlaceholders
{
    public const PATTERN = '/^[ \t]*\[\[image:([a-z0-9][a-z0-9-]{0,59})(?:[ \t]*\|[ \t]*([^\]\n]*))?\]\][ \t]*$/m';

    /** @return array<string, string> key => caption, in order of appearance */
    public static function find(string $markdown): array
    {
        preg_match_all(self::PATTERN, $markdown, $m, PREG_SET_ORDER);
        $found = [];
        foreach ($m as $match) {
            $found[$match[1]] ??= trim($match[2] ?? '');
        }

        return $found;
    }

    /**
     * Markdown → HTML with the placeholders turned into figures.
     *
     * @param  array<string, string>  $urls  key => image URL; keys without a URL are dropped
     */
    public static function toHtml(string $markdown, array $urls): string
    {
        $figures = [];
        $markdown = preg_replace_callback(self::PATTERN, function (array $m) use (&$figures, $urls): string {
            $url = $urls[$m[1]] ?? null;
            if ($url === null) {
                return '';
            }
            $caption = trim($m[2] ?? '');
            $marker = 'LSFIGURE'.count($figures).'X';
            $figures[$marker] = '<figure class="article-figure"><img src="'.e($url).'" alt="'.e($caption).'" loading="lazy">'
                .($caption !== '' ? '<figcaption>'.e($caption).'</figcaption>' : '').'</figure>';

            return "\n\n".$marker."\n\n";
        }, $markdown);

        $html = Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        return $figures === [] ? $html : preg_replace_callback('/<p>(LSFIGURE\d+X)<\/p>/', fn ($m) => $figures[$m[1]] ?? '', $html);
    }
}
