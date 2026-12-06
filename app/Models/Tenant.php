<?php

declare(strict_types=1);

namespace App\Models;

use Modules\Core\Enums\SiteNiche;
use Modules\Core\Enums\SiteStatus;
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
 * @property SiteNiche|null $niche
 * @property SiteStatus $status
 * @property array|null $settings Logo, colors, socials, SEO defaults (stored in the `data` column).
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase;
    use HasDomains;

    protected $keyType = 'string';

    protected $casts = [
        'status' => SiteStatus::class,
        'niche' => SiteNiche::class,
    ];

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
        return $this->status === SiteStatus::Active;
    }

    /**
     * The first domain added to the site.
     */
    public function primaryDomain(): ?string
    {
        return $this->domains->sortBy('id')->first()?->domain;
    }

    /**
     * Public URL of the site, using the scheme and port of APP_URL
     * (so local links keep the dev server port).
     */
    public function url(string $path = '/'): ?string
    {
        $domain = $this->primaryDomain();

        if ($domain === null) {
            return null;
        }

        $appUrl = parse_url((string) config('app.url'));
        $scheme = $appUrl['scheme'] ?? 'http';
        $port = isset($appUrl['port']) ? ':'.$appUrl['port'] : '';

        return "{$scheme}://{$domain}{$port}/".ltrim($path, '/');
    }
}
