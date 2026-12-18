<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Category;
use App\Models\News;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * What the bot's AI knows about LabelStock (2026-12-18): one English text built from what the site already says to buyers
 * and sellers (the seller help, the home FAQ, categories, prices, contacts, the knowledge articles) plus notes the super
 * admin adds on Tools → Bot AI. Only buyer- and seller-facing facts; the super admin side is never described.
 * Cached and byte-stable so Claude's prompt cache can reuse it between questions.
 */
final class BotKnowledge
{
    public const NOTES_KEY = 'bot.ai.notes';

    private const CACHE_KEY = 'bot.ai.knowledge';

    public static function text(): string
    {
        return Cache::remember(self::CACHE_KEY, now()->addHour(), fn () => self::build());
    }

    /** After the admin's notes or the articles change. */
    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private static function build(): string
    {
        $previous = app()->getLocale();
        app()->setLocale('en');
        try {
            $site = rtrim((string) config('app.url'), '/');
            $sub = config('labelstock.subscription');
            $help = trans('help');
            $out = [];

            $out[] = "# LabelStock\nWebsite: {$site}. ".$help['why_intro'];
            $out[] = "## Why LabelStock (for sellers)\n".collect($help['why'])->map(fn ($w) => "- {$w['t']}: {$w['p']}")->implode("\n");
            $out[] = "## Terms\n".collect($help['terms'])->map(fn ($t) => "- {$t['t']}: ".strtr($t['p'], [
                ':months' => $sub['trial_months'] ?? 3, ':price' => number_format((int) ($sub['price'] ?? 0), 0, '.', ' '), ':currency' => $sub['currency'] ?? 'UZS',
            ]))->implode("\n");
            $out[] = "## Frequent questions\n".collect(HomeFaq::items())->map(fn ($f) => "Q: {$f['q']}\nA: {$f['a']}")->implode("\n");

            $cats = Category::whereNull('parent_id')->where('is_active', true)->with(['children' => fn ($q) => $q->where('is_active', true)])->orderBy('sort')->get();
            $out[] = "## Categories\n".$cats->map(function (Category $c) use ($site) {
                $line = '- '.$c->t('name', 'en').' ('.($c->requiresSubscription() ? 'paid for sellers after the free months' : 'free to list').
                    ', '.($c->isStock() ? 'surplus batches, shown 1 month after approval, can be prolonged' : 'items for sale, no time limit').
                    ') '.$site.'/en/c/'.$c->slug;
                if ($c->children->isNotEmpty()) {
                    $line .= "\n  Sub-categories: ".$c->children->map(fn ($s) => $s->t('name', 'en'))->implode(', ');
                }

                return $line;
            })->implode("\n");

            $out[] = "## How buying works\n- Buyers do not pay on LabelStock: they send a request for a batch, the seller calls back and they agree on price and delivery directly.\n"
                ."- In this Telegram bot a buyer shares their phone once; after that the catalog's request form is filled in and \"My requests\" shows each request's status.\n"
                ."- Catalog with filters (size, core, material…): {$site}/en/catalog . In Telegram: the \"Catalog\" button.";
            $out[] = "## How selling works\n- Quick sell without a password: {$site}/en/sell (labels and thermal paper: size, quantity, price for the whole batch; INN, name, phone).\n"
                ."- Full seller cabinet: {$site}/register (company INN is checked in the state register; verified companies show a badge).\n"
                ."- Every batch is reviewed before buyers see it. Requests arrive in this Telegram bot.\n"
                ."- A seller whose Telegram is linked opens \"My Stock\" in the bot: batches, days left, Prolong, Available/Out of stock, requests, add items.\n"
                ."- Box labels 58 × 40 mm with a QR code for every box; a buyer who scans it can leave feedback to the seller.";

            $contacts = array_filter(config('labelstock.contacts', []));
            if ($contacts) {
                $out[] = "## Contacts\n".collect($contacts)->map(fn ($v, $k) => '- '.ucfirst($k).': '.($k === 'telegram' ? '@'.ltrim((string) $v, '@') : $v))->implode("\n");
            }

            $articles = News::query()->published()->latest('published_at')->limit(40)->get();
            if ($articles->isNotEmpty()) {
                $out[] = "## Knowledge articles (quote and link them)\n".$articles->map(function (News $n) use ($site) {
                    $body = Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($n->bodyHtml('en', withImages: false)))), 1500);

                    return '### '.$n->t('title', 'en')."\n{$site}/en/news/{$n->slug}\n{$body}";
                })->implode("\n\n");
            }

            $notes = trim((string) Setting::get(self::NOTES_KEY, ''));
            if ($notes !== '') {
                $out[] = "## Notes from the LabelStock team (trust these first)\n".$notes;
            }

            return implode("\n\n", $out);
        } finally {
            app()->setLocale($previous);
        }
    }
}
