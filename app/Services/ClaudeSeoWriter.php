<?php

declare(strict_types=1);

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\RateLimitException;
use App\Contracts\SeoWriter;
use App\Exceptions\TranslationFailed;
use Illuminate\Support\Facades\Log;

/**
 * Search texts through the Claude API (Messages API + JSON-schema structured output), written in uz / en / ru / zh from
 * real facts about the page. The super admin reviews them before saving.
 */
final class ClaudeSeoWriter implements SeoWriter
{
    private const MODEL = 'claude-opus-5-5';

    private const SYSTEM_PROMPT = <<<'TXT'
        You write search-engine texts for LabelStock, a B2B marketplace in Uzbekistan. Producers, resellers and companies
        that bought too many labels sell their surplus adhesive labels and thermal paper here (listing labels is free);
        ribbons, label printers, PDAs (handheld terminals), barcode scanners and accessories are sold too. Buyers filter
        by exact specs (size, core, material…) and send the seller a request; the seller answers directly. No cart, no
        online payment.

        You get a brief with facts about one page and the fields to write. Write every field in four languages:
        Uzbek in Latin script (uz), English (en), Russian (ru) and Simplified Chinese (zh). Each language is written for
        people searching in that language, using the words the label and barcode trade actually uses (ru "термоэтикетки",
        "риббоны", "ТСД"; zh "不干胶标签", "碳带"), not a word-for-word translation.

        Fields:
        - title: at most 60 characters (zh: at most 30 characters), the main search phrase first, ending with
          " | LabelStock" when it fits.
        - description: 140 to 160 characters (zh: 60 to 80 characters, search engines cut Chinese text sooner), what
          the buyer finds on the page and why to open it, plain and factual. Count the characters.
        - intro: plain text shown at the top of a category page, 2 to 4 short paragraphs separated by a blank line,
          400 to 900 characters: what the category holds, which specs matter when choosing, that stock comes from
          verified companies across Uzbekistan and you ask the seller directly. No Markdown, no lists, no headings.
          Every language says the same things at about the same length (zh: 200 to 450 characters).

        Rules:
        - Option values in the brief are the choices a seller can pick; only those marked "(in Stock now)" are on sale
          today. Name a brand, producer or country only when it is marked "(in Stock now)"; otherwise speak of specs in
          general (sizes, cores, materials), not of particular brands or countries.
        - Use only facts from the brief. Never invent prices, discounts, delivery terms, counts, ratings or awards, and
          never use words like "best" or "No. 1". Counts change daily, so do not put numbers of listings or sellers in
          the texts.
        - Describe only what buyers and sellers use. Never mention moderation, administrators, internal tools or AI.
        - In every language the word for stock / warehouse / surplus inventory is written in English as "Stock"
          (uz "Stock", "Stockda"; ru "Stock"; zh "Stock"), never zaxira, ombor, склад, остатки or 库存.
        - Keep numbers, units (mm, m, dpi), symbols (×, Ø) and brand names as written.
        - If the brief gives focus words, use them naturally in the title and description of the matching language.
        TXT;

    public function __construct(private readonly Client $client) {}

    public function write(array $brief, array $fields, string $focus = ''): array
    {
        $fields = array_values(array_intersect(['title', 'description', 'intro'], $fields));
        if ($fields === []) {
            return [];
        }
        $locales = array_keys(config('labelstock.locales'));
        $request = ['fields' => $fields, 'brief' => $brief] + (trim($focus) !== '' ? ['focus_words' => trim($focus)] : []);

        try {
            $message = $this->client->beta->messages->create(
                model: self::MODEL,
                maxTokens: 16000,
                system: self::SYSTEM_PROMPT,
                messages: [['role' => 'user', 'content' => json_encode($request, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)]],
                outputConfig: [
                    'effort' => 'medium',
                    'format' => ['type' => 'json_schema', 'schema' => $this->schema($fields, $locales)],
                ],
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (AuthenticationException $e) {
            throw new TranslationFailed(__('Claude API key is missing or invalid. Set ANTHROPIC_API_KEY in .env.'), previous: $e);
        } catch (RateLimitException $e) {
            throw new TranslationFailed(__('Claude is busy right now. Try again in a minute.'), previous: $e);
        } catch (APIStatusException $e) {
            Log::warning('Claude SEO writing failed', ['type' => $e->getType(), 'message' => $e->getMessage()]);
            throw new TranslationFailed(__('Claude could not write the texts. Try again or write them by hand.'), previous: $e);
        } catch (APIConnectionException $e) {
            throw new TranslationFailed(__('Could not reach the Claude API. Check the internet connection.'), previous: $e);
        }

        if ($message->stopReason === 'refusal' || $message->stopReason === 'max_tokens') {
            throw new TranslationFailed(__('Claude could not write the texts. Try again or write them by hand.'));
        }
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                return self::parse($block->text, $fields, $locales);
            }
        }

        throw new TranslationFailed(__('Claude could not write the texts. Try again or write them by hand.'));
    }

    /**
     * @param  list<string>  $fields
     * @param  list<string>  $locales
     * @return array<string, array<string, string>>
     */
    public static function parse(string $json, array $fields, array $locales): array
    {
        $data = json_decode($json, true);
        if (! is_array($data)) {
            throw new TranslationFailed(__('Claude could not write the texts. Try again or write them by hand.'));
        }
        $limits = ['title' => 120, 'description' => 300, 'intro' => 3000];
        $result = [];
        foreach ($fields as $field) {
            foreach ($locales as $locale) {
                $text = trim((string) ($data[$field][$locale] ?? ''));
                if ($text !== '') {
                    $result[$field][$locale] = mb_substr($text, 0, $limits[$field]);
                }
            }
        }

        return $result;
    }

    /**
     * @param  list<string>  $fields
     * @param  list<string>  $locales
     */
    private function schema(array $fields, array $locales): array
    {
        $languages = [
            'type' => 'object',
            'properties' => array_fill_keys($locales, ['type' => 'string']),
            'required' => $locales,
            'additionalProperties' => false,
        ];

        return [
            'type' => 'object',
            'properties' => array_fill_keys($fields, $languages),
            'required' => $fields,
            'additionalProperties' => false,
        ];
    }
}
