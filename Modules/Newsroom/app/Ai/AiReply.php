<?php

declare(strict_types=1);

namespace Modules\Newsroom\Ai;

final readonly class AiReply
{
    public function __construct(
        public string $content,
        public int $promptTokens = 0,
        public int $completionTokens = 0,
        /** "stop" when the answer is complete, "length" when it was cut at max tokens. */
        public ?string $finishReason = null,
    ) {
    }

    public function tokens(): int
    {
        return $this->promptTokens + $this->completionTokens;
    }
}
