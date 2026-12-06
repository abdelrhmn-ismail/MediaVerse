<?php

declare(strict_types=1);

namespace Modules\Admins\Repositories\Contracts;

use App\Models\User;
use Modules\Admins\Enums\AdminRole;
use Modules\Core\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<User>
 */
interface AdminUserRepositoryInterface extends RepositoryInterface
{
    public function findByEmail(string $email): ?User;

    public function countByRole(AdminRole $role): int;
}
