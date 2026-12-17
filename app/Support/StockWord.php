<?php

declare(strict_types=1);

namespace App\Support;

/**
 * "Stock" is the site's key word in every language (decided 2026-12-17): translations say Stock instead of
 * zaxira / ombor / склад / остатки / 库存 / 仓库, and the word is shown bold orange (`.stk`). This wraps it in page text:
 * text nodes only (never tags or attributes), not inside script, style, title, textarea, select/option, code or svg, and
 * not twice. "LabelStock" is left alone (no word start before "Stock"); Uzbek suffixes stay outside ("Stock" + "ni").
 */
final class StockWord
{
    private const SKIP = ['script', 'style', 'title', 'textarea', 'select', 'option', 'code', 'pre', 'svg', 'head'];

    public static function highlight(string $html): string
    {
        if (stripos($html, 'stock') === false) {
            return $html;
        }
        $parts = preg_split('/(<!--.*?-->|<[^>]*>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if ($parts === false) {
            return $html;
        }

        $skip = []; // open skipped elements (stack of names)
        $out = '';
        foreach ($parts as $part) {
            if ($part[0] === '<') {
                if (preg_match('#^<(/?)([a-zA-Z][\w:-]*)#', $part, $m)) {
                    $name = strtolower($m[2]);
                    $isStk = $m[1] === '' && $name === 'span' && preg_match('/class="[^"]*\bstk\b/', $part);
                    $selfClosing = str_ends_with($part, '/>');
                    if ($m[1] === '' && ! $selfClosing && (in_array($name, self::SKIP, true) || $isStk)) {
                        $skip[] = $isStk ? 'span' : $name;
                    } elseif ($m[1] === '/' && $skip !== [] && end($skip) === $name) {
                        array_pop($skip);
                    }
                }
                $out .= $part;

                continue;
            }
            $out .= $skip === [] ? preg_replace('/(?<![\p{L}\p{N}_-])(stock)/iu', '<span class="stk">$1</span>', $part) : $part;
        }

        return $out;
    }
}
