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

    /** Every AI call of a story, in order. @return \Illuminate\Database\Eloquent\Collection<int, \Modules\Newsroom\Models\Run> */
    public function forStory(int $storyId): \Illuminate\Database\Eloquent\Collection;
}
