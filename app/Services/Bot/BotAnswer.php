<?php

declare(strict_types=1);

namespace App\Services\Bot;

/** One answer from the bot's AI, with what it searched and what it cost in tokens. */
final class BotAnswer
{
    /** @param  list<string>  $searches */
    public function __construct(
        public readonly ?string $text,
        public readonly array $searches = [],
        public readonly int $inputTokens = 0,
        public readonly int $outputTokens = 0,
        public readonly int $cachedTokens = 0,
        public readonly ?string $error = null,
    ) {}

    public function ok(): bool
    {
        return $this->text !== null && $this->text !== '';
    }
}
