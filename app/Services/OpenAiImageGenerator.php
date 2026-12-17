<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ImageGenerator;
use App\Exceptions\ImageGenerationFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** OpenAI Images API (gpt-image): prompt in, JPEG out. */
final class OpenAiImageGenerator implements ImageGenerator
{
    public function generate(string $prompt, string $size = '1536x1024'): string
    {
        $key = config('services.openai.key');
        if (blank($key)) {
            throw new ImageGenerationFailed(__('AI pictures are off: set OPENAI_API_KEY in .env.'));
        }

        try {
            $response = Http::withToken($key)->acceptJson()->connectTimeout(10)->timeout(150)
                ->post('https://api.openai.com/v1/images/generations', [
                    'model' => config('services.openai.image_model'),
                    'prompt' => $prompt,
                    'size' => $size,
                    'quality' => config('services.openai.image_quality'),
                    'output_format' => 'jpeg',
                    'output_compression' => 85,
                    'n' => 1,
                ]);
        } catch (ConnectionException $e) {
            throw new ImageGenerationFailed(__('Could not reach the image service. Try again.'), previous: $e);
        }

        if ($response->status() === 401) {
            throw new ImageGenerationFailed(__('The image service key (OPENAI_API_KEY) is invalid.'));
        }
        if ($response->failed()) {
            Log::warning('Image generation failed', ['status' => $response->status(), 'error' => $response->json('error.message')]);
            throw new ImageGenerationFailed($response->json('error.code') === 'moderation_blocked'
                ? __('The image service declined this picture. Change the caption and try again.')
                : __('The picture could not be made. Try again.'));
        }

        $bytes = base64_decode((string) $response->json('data.0.b64_json'), true);
        if (! $bytes) {
            throw new ImageGenerationFailed(__('The picture could not be made. Try again.'));
        }

        return $bytes;
    }
}
