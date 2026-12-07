<?php

declare(strict_types=1);

namespace Modules\Newsroom\Ai;

/**
 * One AI provider account. Every provider in the chain implements this.
 */
interface AiClient
{
    /**
     * @param  list<array{role: string, content: string}>  $messages
     *
     * @throws AiException
     */
    public function chat(string $model, array $messages, int $maxTokens, bool $json): AiReply;
}
