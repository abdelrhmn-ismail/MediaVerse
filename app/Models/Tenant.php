<?php

declare(strict_types=1);

namespace App\Models;

use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * A news site. Each site has its own database, domains and theme.
 *
 * @property string $id       Slug, e.g. "finance". Also used in the database name.
 * @property string $name     Display name.
 * @property string $theme    Folder under resources/themes.
 * @property string|null $niche
 * @property string $status   active | draft | maintenance
 * @property array|null $settings Logo, colors, socials, SEO defaults (stored in the `data` column).
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase;
    use HasDomains;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_MAINTENANCE = 'maintenance';

    protected $keyType = 'string';

    /**
     * Ids are slugs given on create. Stancl treats a null id_generator as
     * "auto-increment", so this has to be switched off explicitly.
     */
    public function getIncrementing(): bool
    {
        return false;
    }

    /**
     * Real columns on the tenants table. Any other attribute is stored in the `data` JSON column.
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'theme',
            'niche',
            'status',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
