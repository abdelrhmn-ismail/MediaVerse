<?php

declare(strict_types=1);

namespace Modules\Articles\Repositories\Eloquent;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Articles\Models\Correction;
use Modules\Articles\Repositories\Contracts\CorrectionRepositoryInterface;
use Modules\Core\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Correction>
 */
class CorrectionRepository extends BaseRepository implements CorrectionRepositoryInterface
{
    protected string $model = Correction::class;

    public function paginateOfLiveArticles(int $perPage): LengthAwarePaginator
    {
        return $this->query()
            ->with('article.category.parent')
            ->whereHas('article', fn ($q) => $q->live())
            ->latest('id')
            ->paginate($perPage);
    }
}
