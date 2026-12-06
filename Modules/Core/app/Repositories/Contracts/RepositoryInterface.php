<?php

declare(strict_types=1);

namespace Modules\Core\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Basic data access shared by every repository.
 * Module repositories extend this interface with their own query methods.
 *
 * @template TModel of Model
 */
interface RepositoryInterface
{
    /** @return TModel|null */
    public function find(int|string $id): ?Model;

    /** @return TModel */
    public function findOrFail(int|string $id): Model;

    /** @return Collection<int, TModel> */
    public function all(): Collection;

    public function paginate(int $perPage = 15): LengthAwarePaginator;

    /** @return TModel */
    public function create(array $attributes): Model;

    /** @return TModel */
    public function update(Model $model, array $attributes): Model;

    public function delete(Model $model): void;
}
