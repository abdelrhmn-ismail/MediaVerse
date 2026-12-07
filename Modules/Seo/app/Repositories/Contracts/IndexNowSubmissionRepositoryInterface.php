<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Seo\Models\IndexNowSubmission;

/**
 * @extends RepositoryInterface<IndexNowSubmission>
 */
interface IndexNowSubmissionRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, IndexNowSubmission> newest first */
    public function latest(int $limit): Collection;

    public function last(): ?IndexNowSubmission;

    public function pruneBefore(CarbonInterface $before): int;
}
