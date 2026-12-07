<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Seo\Models\IndexNowSubmission;
use Modules\Seo\Repositories\Contracts\IndexNowSubmissionRepositoryInterface;

/**
 * @extends BaseRepository<IndexNowSubmission>
 */
class IndexNowSubmissionRepository extends BaseRepository implements IndexNowSubmissionRepositoryInterface
{
    protected string $model = IndexNowSubmission::class;

    public function latest(int $limit): Collection
    {
        return $this->query()->latest('id')->limit($limit)->get();
    }

    public function last(): ?IndexNowSubmission
    {
        return $this->query()->latest('id')->first();
    }

    public function pruneBefore(CarbonInterface $before): int
    {
        return $this->query()->where('created_at', '<', $before)->delete();
    }
}
