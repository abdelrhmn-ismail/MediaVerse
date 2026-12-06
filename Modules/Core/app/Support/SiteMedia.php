<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use RuntimeException;

/**
 * Where a site's public files go: sites/{site_id}/{folder} on the "public" disk.
 */
class SiteMedia
{
    public const DISK = 'public';

    public static function directory(string $folder): string
    {
        if (! tenancy()->initialized) {
            throw new RuntimeException('Site media needs a selected site.');
        }

        return 'sites/'.tenant()->getTenantKey().'/'.trim($folder, '/');
    }
}
