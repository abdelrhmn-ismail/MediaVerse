<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Contracts;

use Carbon\CarbonInterface;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Seo\Models\NotFoundLog;

/**
 * @extends RepositoryInterface<NotFoundLog>
 */
interface NotFoundLogRepositoryInterface extends RepositoryInterface
{
    /** Adds one hit to the path (creates the row on its first hit). */
    public function recordHit(string $path, ?string $referrer): void;

    public function deleteByPath(string $path): void;

    /** Deletes rows not hit since $before. Returns how many. */
    public function pruneNotHitSince(CarbonInterface $before): int;

    /** Missing paths hit at least once since $since. */
    public function countHitSince(CarbonInterface $since): int;
}
