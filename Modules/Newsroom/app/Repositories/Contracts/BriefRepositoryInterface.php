<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Contracts;

use Carbon\CarbonInterface;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Newsroom\Models\Brief;

/**
 * @extends RepositoryInterface<Brief>
 */
interface BriefRepositoryInterface extends RepositoryInterface
{
    public function forDay(CarbonInterface $day): ?Brief;

    /** The newest brief, if it is about $since or later. */
    public function latestSince(CarbonInterface $since): ?Brief;
}
