<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Contracts;

use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Newsroom\Models\EvalResult;

/**
 * @extends RepositoryInterface<EvalResult>
 */
interface EvalRepositoryInterface extends RepositoryInterface
{
    /**
     * The latest runs, newest first: run id, prompt version, topics, average score.
     *
     * @return list<array{run: string, prompt_version: string, topics: int, score: float, at: string}>
     */
    public function runs(int $limit): array;
}
