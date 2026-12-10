<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Contracts;

use Carbon\CarbonInterface;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Newsroom\Models\SeoFix;

/**
 * @extends RepositoryInterface<SeoFix>
 */
interface SeoFixRepositoryInterface extends RepositoryInterface
{
    /** Articles that had a fix written since then (they are not picked again). @return list<int> */
    public function articleIdsSince(CarbonInterface $since): array;

    public function countSince(CarbonInterface $since, bool $automaticOnly): int;

    public function countPending(): int;

    public function pendingFor(int $articleId): ?SeoFix;
}
