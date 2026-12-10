<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Contracts;

use Carbon\CarbonInterface;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Newsroom\Models\Refresh;

/**
 * @extends RepositoryInterface<Refresh>
 */
interface RefreshRepositoryInterface extends RepositoryInterface
{
    /** Articles with a refresh made since then (any status): they are not looked at again yet. @return list<int> */
    public function articleIdsSince(CarbonInterface $since): array;

    /** Refreshes made since then (the daily limit). */
    public function countSince(CarbonInterface $since): int;

    /** Refreshes waiting for an editor. */
    public function countPending(): int;

    /** Waiting refreshes of an article that are now older than its last change. */
    public function dismissPendingOf(int $articleId, int $exceptId): int;
}
