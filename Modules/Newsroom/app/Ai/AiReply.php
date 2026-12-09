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
        /**
         * What the provider says is left, from its rate-limit headers (empty when it sends none):
         * requests_limit, requests_remaining, requests_reset, tokens_limit, tokens_remaining, tokens_reset.
         *
         * @var array<string, int|string>
         */
        public array $limits = [],
    ) {
    }

    public function tokens(): int
    {
        return $this->promptTokens + $this->completionTokens;
    }
}
