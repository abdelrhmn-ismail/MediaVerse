<?php

declare(strict_types=1);

namespace Modules\Sites\Repositories\Contracts;

use App\Models\Tenant;
use Modules\Core\Repositories\Contracts\RepositoryInterface;

/**
 * Database facts for the Platform health page (central DB, information_schema and,
 * for the per-site methods, the site's own database: call them with tenancy initialized).
 *
 * @extends RepositoryInterface<Tenant>
 */
interface PlatformHealthRepositoryInterface extends RepositoryInterface
{
    /** Size of a database in bytes (data + indexes), from information_schema. */
    public function databaseSizeBytes(string $database): int;

    public function pendingJobsCount(): int;

    public function failedJobsCount(): int;

    // Current site database (tenancy initialized)

    /**
     * Exact row counts of the given site tables (missing tables are skipped).
     *
     * @param  list<string>  $tables
     * @return array<string, int>
     */
    public function siteTableCounts(array $tables): array;

    /** Name of the last migration that ran on the site database. */
    public function latestSiteMigration(): ?string;

    /** published_at of the newest live article (Y-m-d H:i:s), or null. */
    public function lastPublishedAt(): ?string;
}
