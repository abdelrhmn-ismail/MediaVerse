<?php

declare(strict_types=1);

namespace Modules\Admins\Services;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Modules\Admins\Enums\AdminRole;
use Modules\Admins\Repositories\Contracts\AdminUserRepositoryInterface;

/**
 * Managing admin panel users. The panel must always keep at least one Super Admin.
 */
class AdminUserService
{
    public function __construct(
        protected AdminUserRepositoryInterface $users,
    ) {
    }

    public function create(array $data): User
    {
        /** @var User */
        return $this->users->create($data);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->users->findByEmail($email);
    }

    public function createSuperAdmin(string $name, string $email, string $password): User
    {
        return $this->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => AdminRole::SuperAdmin,
        ]);
    }

    /**
     * The admin's language for the admin panel; must be one of config('admin-locales').
     */
    public function setLocale(User $user, string $locale): User
    {
        if (! array_key_exists($locale, (array) config('admin-locales', []))) {
            throw ValidationException::withMessages(['locale' => __('common.errors.unknown_language')]);
        }

        /** @var User */
        return $this->users->update($user, ['locale' => $locale]);
    }

    /**
     * An empty password keeps the current one.
     */
    public function update(User $user, array $data): User
    {
        if (blank($data['password'] ?? null)) {
            $data = Arr::except($data, ['password']);
        }

        $newRole = isset($data['role']) ? AdminRole::from($data['role'] instanceof AdminRole ? $data['role']->value : $data['role']) : $user->role;

        if ($user->isSuperAdmin() && $newRole !== AdminRole::SuperAdmin && $this->isLastSuperAdmin($user)) {
            throw ValidationException::withMessages(['role' => __('admins.errors.last_super_admin_cannot_demoted')]);
        }

        /** @var User */
        return $this->users->update($user, $data);
    }

    public function canDelete(User $user, ?User $actingUser): bool
    {
        if ($actingUser !== null && $user->is($actingUser)) {
            return false;
        }

        return ! ($user->isSuperAdmin() && $this->isLastSuperAdmin($user));
    }

    public function delete(User $user, ?User $actingUser = null): void
    {
        if (! $this->canDelete($user, $actingUser)) {
            throw ValidationException::withMessages(['user' => __('admins.errors.cannot_delete_own_account_last_super')]);
        }

        $this->users->delete($user);
    }

    protected function isLastSuperAdmin(User $user): bool
    {
        return $user->isSuperAdmin() && $this->users->countByRole(AdminRole::SuperAdmin) <= 1;
    }
}
