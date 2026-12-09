<?php

declare(strict_types=1);

namespace Modules\Articles\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Articles\Models\Correction;
use Modules\Core\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Correction>
 */
interface CorrectionRepositoryInterface extends RepositoryInterface
{
    /** Corrections of live articles, newest first, for the public page. */
    public function paginateOfLiveArticles(int $perPage): LengthAwarePaginator;
}
