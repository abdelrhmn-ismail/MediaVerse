<?php

declare(strict_types=1);

namespace Modules\Admins\Repositories\Eloquent;

use App\Models\User;
use Modules\Admins\Enums\AdminRole;
use Modules\Admins\Repositories\Contracts\AdminUserRepositoryInterface;
use Modules\Core\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<User>
 */
class AdminUserRepository extends BaseRepository implements AdminUserRepositoryInterface
{
    protected string $model = User::class;

    public function findByEmail(string $email): ?User
    {
        return $this->query()->where('email', $email)->first();
    }

    public function countByRole(AdminRole $role): int
    {
        return $this->query()->where('role', $role)->count();
    }

    public function withRoles(array $roles): \Illuminate\Database\Eloquent\Collection
    {
        return $this->query()->whereIn('role', array_map(fn (AdminRole $role) => $role->value, $roles))->orderBy('name')->get();
    }
}
