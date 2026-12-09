<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Newsroom\Enums\SourceType;
use Modules\Newsroom\Models\Source;
use Modules\Newsroom\Repositories\Contracts\SourceRepositoryInterface;

/**
 * @extends BaseRepository<Source>
 */
class SourceRepository extends BaseRepository implements SourceRepositoryInterface
{
    protected string $model = Source::class;

    public function active(SourceType $type): Collection
    {
        return $this->query()->where('type', $type)->where('is_active', true)->orderBy('id')->get();
    }

    public function hasAny(SourceType $type): bool
    {
        return $this->query()->where('type', $type)->exists();
    }
}
