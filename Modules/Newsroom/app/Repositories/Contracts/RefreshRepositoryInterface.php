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

    /**
     * Refreshes made since then (the daily limits).
     *
     * @param  bool|null  $sections  true: only sections added for a Google search; false: all but those; null: all
     */
    public function countSince(CarbonInterface $since, ?bool $sections = null): int;

    /** Refreshes waiting for an editor. */
    public function countPending(): int;

    /** Refreshes waiting for an editor, oldest first. @return \Illuminate\Database\Eloquent\Collection<int, \Modules\Newsroom\Models\Refresh> */
    public function pending(int $limit): \Illuminate\Database\Eloquent\Collection;

    /** Waiting refreshes of an article that are now older than its last change. */
    public function dismissPendingOf(int $articleId, int $exceptId): int;
}
