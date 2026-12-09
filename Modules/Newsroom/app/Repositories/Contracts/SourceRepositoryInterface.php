<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Newsroom\Enums\SourceType;
use Modules\Newsroom\Models\Source;

/**
 * @extends RepositoryInterface<Source>
 */
interface SourceRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, Source> */
    public function active(SourceType $type): Collection;

    public function hasAny(SourceType $type): bool;
}
