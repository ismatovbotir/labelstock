<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Services\Bot\BotAnswer;

/** Answers a free-text question written to the LabelStock bot from what LabelStock knows (2026-12-18). */
interface BotAssistant
{
    /**
     * @param  list<array{role: 'user'|'assistant', content: string}>  $history  the last turns of this chat
     * @param  'seller'|'buyer'|'guest'  $role
     */
    public function answer(string $question, array $history, string $locale, string $role): BotAnswer;
}
