<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Contracts;

use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Newsroom\Models\Run;

/**
 * @extends RepositoryInterface<Run>
 */
interface RunRepositoryInterface extends RepositoryInterface
{
    /** @return array{requests: int, tokens: int, failed: int} AI calls of this site today */
    public function todayTotals(): array;
}
