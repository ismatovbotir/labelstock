<?php

declare(strict_types=1);

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\RateLimitException;
use App\Contracts\CatalogTranslator;
use App\Exceptions\TranslationFailed;
use App\Models\Concerns\HasTranslations;
use Illuminate\Support\Facades\Log;

/**
 * Catalog translation through the Claude API (Messages API + JSON-schema
 * structured output). The super admin reviews the result before saving.
 */
final class ClaudeCatalogTranslator implements CatalogTranslator
{
    private const MODEL = 'claude-opus-5-5';

    private const SYSTEM_PROMPT = <<<'TXT'
        You translate catalog terms for LabelStock, a B2B marketplace in Uzbekistan where
        producers sell surplus stock of adhesive labels, thermal-transfer ribbons, label
        printers, PDAs (handheld data terminals), barcode scanners and accessories.

        The source text is Uzbek (Latin script). Translate each item into English (en),
        Russian (ru) and Simplified Chinese (zh), using the term buyers in that language's
        label and barcode-equipment market actually use (for example ru "Риббоны" for
        ribbons and "ТСД" for PDAs; zh "碳带" for ribbons).

        Keep numbers, units (mm, m, dpi, pcs), symbols (″, ×, Ø), brand names and model
        numbers exactly as written. Keep each translation as short as the source: these are
        menu items, field labels and dropdown options, not sentences. Return every item's key
        unchanged.

        Longer texts (news and articles) are Markdown: keep headings, lists, tables, bold and
        line breaks as they are. A line like [[image:ribbon-notch|caption]] is an image
        placeholder: keep "[[image:", the key and "|" exactly, translate only the caption.
        TXT;

    public function __construct(private readonly Client $client) {}

    public function translate(array $items): array
    {
        if ($items === []) {
            return [];
        }

        $locales = HasTranslations::otherLocales();
        $payload = collect($items)
            ->map(fn (array $item, string $key) => ['key' => $key, 'uz' => $item['text'], 'context' => $item['context']])
            ->values()
            ->all();

        try {
            $message = $this->client->beta->messages->create(
                model: self::MODEL,
                maxTokens: 32000,
                system: self::SYSTEM_PROMPT,
                messages: [[
                    'role' => 'user',
                    'content' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                ]],
                outputConfig: [
                    'effort' => 'low', // short, well-specified strings
                    'format' => ['type' => 'json_schema', 'schema' => $this->schema($locales)],
                ],
                // If a request is ever declined by a safety classifier, retry server-side on Anthropic's default fallback model.
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (AuthenticationException $e) {
            throw new TranslationFailed(__('Claude API key is missing or invalid. Set ANTHROPIC_API_KEY in .env.'), previous: $e);
        } catch (RateLimitException $e) {
            throw new TranslationFailed(__('Claude is busy right now. Try again in a minute.'), previous: $e);
        } catch (APIStatusException $e) {
            Log::warning('Claude translation failed', ['type' => $e->getType(), 'message' => $e->getMessage()]);
            throw new TranslationFailed(__('Translation failed. Try again or fill the fields by hand.'), previous: $e);
        } catch (APIConnectionException $e) {
            throw new TranslationFailed(__('Could not reach the Claude API. Check the internet connection.'), previous: $e);
        }

        if ($message->stopReason === 'refusal') {
            throw new TranslationFailed(__('Translation failed. Try again or fill the fields by hand.'));
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                return self::parse($block->text, array_keys($items), $locales);
            }
        }

        throw new TranslationFailed(__('Translation failed. Try again or fill the fields by hand.'));
    }

    /**
     * Turn the model's JSON into key => [locale => text], keeping only requested keys.
     *
     * @param  list<string>  $keys
     * @param  list<string>  $locales
     * @return array<string, array<string, string>>
     */
    public static function parse(string $json, array $keys, array $locales): array
    {
        $data = json_decode($json, true);
        if (! is_array($data) || ! is_array($data['translations'] ?? null)) {
            throw new TranslationFailed(__('Translation failed. Try again or fill the fields by hand.'));
        }

        $result = [];
        foreach ($data['translations'] as $row) {
            $key = (string) ($row['key'] ?? '');
            if (! in_array($key, $keys, true)) {
                continue;
            }
            foreach ($locales as $locale) {
                $text = trim((string) ($row[$locale] ?? ''));
                if ($text !== '') {
                    // Catalog terms are short; news bodies are long, so the cap is generous.
                    $result[$key][$locale] = mb_substr($text, 0, 20000);
                }
            }
        }

        return $result;
    }

    /** @param list<string> $locales */
    private function schema(array $locales): array
    {
        $properties = ['key' => ['type' => 'string']];
        foreach ($locales as $locale) {
            $properties[$locale] = ['type' => 'string'];
        }

        return [
            'type' => 'object',
            'properties' => [
                'translations' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => $properties,
                        'required' => array_keys($properties),
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['translations'],
            'additionalProperties' => false,
        ];
    }
}
