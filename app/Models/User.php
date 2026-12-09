<?php

namespace App\Models;

use Database\Factories\UserFactory;
use App\Models\Tenant;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Modules\Admins\Enums\AdminRole;
use Modules\Sites\Repositories\Contracts\SiteRepositoryInterface;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * An admin panel user. Lives in the central database (always, even while a site's
 * database is active, e.g. under the admin site switcher); the public sites have no logins.
 *
 * @property AdminRole $role
 */
#[Fillable(['name', 'email', 'password', 'role', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasTenants
{
    /** @use HasFactory<UserFactory> */
    use CentralConnection, HasFactory, Notifiable;

    protected $attributes = [
        'role' => 'editor',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => AdminRole::class,
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return in_array($panel->getId(), ['admin', 'site'], true);
    }

    /** Sites whose dashboard this admin can open (the site menu). Every admin can open every site for now. */
    public function getTenants(Panel $panel): Collection
    {
        return app(SiteRepositoryInterface::class)->allWithDomains()->toBase();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $tenant instanceof Tenant;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === AdminRole::SuperAdmin;
    }

    /** Editors and super admins publish; writers submit for review. */
    public function canPublish(): bool
    {
        return $this->role?->canPublish() ?? false;
    }

    public function isWriter(): bool
    {
        return $this->role === AdminRole::Writer;
    }
}
