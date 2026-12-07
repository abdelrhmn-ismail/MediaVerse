<?php

declare(strict_types=1);

namespace Modules\Newsroom\Ai;

/** A successful JSON answer, and who gave it. */
final readonly class AiResult
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public array $data,
        public string $provider,
        public string $model,
        public AiReply $reply,
    ) {
    }

    /** "provider:model", used to ask a different model for the fact check. */
    public function modelKey(): string
    {
        return "{$this->provider}:{$this->model}";
    }
}
