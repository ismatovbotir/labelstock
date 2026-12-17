<?php

declare(strict_types=1);

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use App\Contracts\ImagePrompter;
use App\Exceptions\ImageGenerationFailed;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Claude reads the article and writes a realistic, on-topic prompt for the image generator. */
final class ClaudeImagePrompter implements ImagePrompter
{
    private const MODEL = 'claude-opus-5-5';

    private const SYSTEM_PROMPT = <<<'TXT'
        You write prompts for a photorealistic image generator. The pictures illustrate articles on
        LabelStock, a B2B marketplace in Uzbekistan for surplus adhesive labels, thermal paper,
        thermal-transfer ribbons, label printers, scanners and data terminals. The article may be in
        Uzbek, Russian, English or Chinese; always write the prompt in English.

        Write one prompt of 60–120 words that describes a real photograph: subject, materials,
        composition, camera angle, lens feel, lighting and background. Be technically correct about
        the industry: labels sit on a liner (backing paper) with small gaps between them; rolls are
        wound on a cardboard or plastic core; a ribbon is a thin dark film on a core; printers and
        applicators look like real industrial equipment. Show exactly what the article or caption
        is about, nothing generic.

        cover: an attractive wide banner photo for the whole article, like a premium industrial
        catalogue shot: clean, sharp, warm light, shallow depth of field, calm space on one side,
        a subtle orange accent is welcome.
        figure: a clear, educational close-up that shows exactly what the caption describes, on a
        plain neutral background, evenly lit, nothing distracting.

        Never ask for text, letters, numbers, barcodes with readable digits, logos, brand names,
        watermarks or recognisable faces (hands at work are fine).
        TXT;

    public function __construct(private readonly Client $client) {}

    public function prompt(string $purpose, string $title, string $context, ?string $caption = null): string
    {
        $input = "Purpose: {$purpose}\nArticle title: {$title}\n"
            .($caption ? "Picture caption: {$caption}\n" : '')
            ."\nArticle text:\n".Str::limit($context, 6000);

        try {
            $message = $this->client->beta->messages->create(
                model: self::MODEL,
                maxTokens: 2000,
                system: self::SYSTEM_PROMPT,
                messages: [['role' => 'user', 'content' => $input]],
                outputConfig: [
                    'effort' => 'low',
                    'format' => ['type' => 'json_schema', 'schema' => [
                        'type' => 'object',
                        'properties' => ['prompt' => ['type' => 'string']],
                        'required' => ['prompt'],
                        'additionalProperties' => false,
                    ]],
                ],
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (AuthenticationException $e) {
            throw new ImageGenerationFailed(__('Claude API key is missing or invalid. Set ANTHROPIC_API_KEY in .env.'), previous: $e);
        } catch (APIStatusException $e) {
            Log::warning('Claude image prompt failed', ['type' => $e->getType(), 'message' => $e->getMessage()]);
            throw new ImageGenerationFailed(__('The picture could not be made. Try again.'), previous: $e);
        } catch (APIConnectionException $e) {
            throw new ImageGenerationFailed(__('Could not reach the Claude API. Check the internet connection.'), previous: $e);
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $prompt = trim((string) (json_decode($block->text, true)['prompt'] ?? ''));
                if ($prompt !== '') {
                    return $prompt;
                }
            }
        }

        throw new ImageGenerationFailed(__('The picture could not be made. Try again.'));
    }
}
