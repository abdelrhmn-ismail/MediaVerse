<?php

declare(strict_types=1);

namespace Modules\Sites\Services;

use App\Models\Tenant;
use Composer\InstalledVersions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Modules\Core\Support\SiteMedia;
use Modules\Sites\Repositories\Contracts\PlatformHealthRepositoryInterface;
use Throwable;

/**
 * Collects the numbers shown on the Platform health page: one block per site
 * and one for the platform (queue, scheduler, GeoIP database, versions, disk).
 */
class PlatformHealthService
{
    public const SITE_TABLES = ['articles', 'categories', 'tags', 'authors', 'analytics_visits', 'analytics_page_views'];

    public const HEARTBEAT_KEY = 'platform:scheduler_heartbeat';

    public const HEARTBEAT_MAX_MINUTES = 5;

    public const GEOIP_MAX_AGE_DAYS = 45;

    public function __construct(
        protected PlatformHealthRepositoryInterface $health,
        protected SiteContext $sites,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function sites(): array
    {
        $rows = [];

        foreach ($this->sites->switchableSites() as $site) {
            $database = (string) $site->database()->getName();
            $row = [
                'id' => $site->id,
                'name' => $site->name,
                'status' => $site->status,
                'database' => $database,
                'size_mb' => round($this->health->databaseSizeBytes($database) / 1048576, 2),
                'storage_mb' => round($this->storageBytes($site) / 1048576, 2),
                'counts' => [],
                'latest_migration' => null,
                'last_published_at' => null,
                'error' => null,
            ];

            try {
                $siteData = $site->run(fn () => [
                    'counts' => $this->health->siteTableCounts(self::SITE_TABLES),
                    'latest_migration' => $this->health->latestSiteMigration(),
                    'last_published_at' => $this->health->lastPublishedAt(),
                ]);

                $row = array_merge($row, $siteData);
            } catch (Throwable $e) {
                // A missing or broken site database is exactly what this page should show.
                $row['error'] = $e->getMessage();
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    public function platform(): array
    {
        $heartbeat = Cache::get(self::HEARTBEAT_KEY);
        $heartbeatAt = $heartbeat ? Carbon::parse($heartbeat) : null;

        $geoipPath = (string) config('analytics.geoip.database');
        $geoipExists = is_file($geoipPath);
        $geoipDate = $geoipExists ? Carbon::createFromTimestamp((int) filemtime($geoipPath)) : null;

        $diskFree = @disk_free_space(base_path());
        $diskTotal = @disk_total_space(base_path());

        return [
            'pending_jobs' => $this->health->pendingJobsCount(),
            'failed_jobs' => $this->health->failedJobsCount(),
            'scheduler_last_run' => $heartbeatAt,
            'scheduler_ok' => $heartbeatAt !== null && $heartbeatAt->gt(now()->subMinutes(self::HEARTBEAT_MAX_MINUTES)),
            'geoip_exists' => $geoipExists,
            'geoip_date' => $geoipDate,
            'geoip_size_mb' => $geoipExists ? round((int) filesize($geoipPath) / 1048576, 1) : null,
            'geoip_ok' => $geoipDate !== null && $geoipDate->gt(now()->subDays(self::GEOIP_MAX_AGE_DAYS)),
            'versions' => [
                'PHP' => PHP_VERSION,
                'Laravel' => app()->version(),
                'Filament' => $this->packageVersion('filament/filament'),
                'stancl/tenancy' => $this->packageVersion('stancl/tenancy'),
            ],
            'drivers' => [
                'Cache' => (string) config('cache.default'),
                'Queue' => (string) config('queue.default'),
                'Session' => (string) config('session.driver'),
                'Analytics recording' => (string) config('analytics.dispatch'),
            ],
            'disk_free_gb' => $diskFree !== false ? round($diskFree / 1073741824, 1) : null,
            'disk_total_gb' => $diskTotal !== false ? round($diskTotal / 1073741824, 1) : null,
        ];
    }

    /**
     * Bytes used by the site's files ({id}/ and the older sites/{id}/) on a local media disk. On Cloudflare R2 this would
     * be one request per file, so it is 0 there: see the usage in the Cloudflare dashboard.
     */
    protected function storageBytes(Tenant $site): int
    {
        if (config('filesystems.disks.'.SiteMedia::diskName().'.driver') !== 'local') {
            return 0;
        }

        $disk = SiteMedia::disk();
        $bytes = 0;

        foreach (SiteMedia::siteRoots((string) $site->getTenantKey()) as $directory) {
            if ($disk->exists($directory)) {
                $bytes += (int) collect($disk->allFiles($directory))->sum(fn (string $file) => $disk->size($file));
            }
        }

        return $bytes;
    }

    protected function packageVersion(string $package): string
    {
        try {
            return (string) InstalledVersions::getPrettyVersion($package);
        } catch (Throwable) {
            return 'unknown';
        }
    }
}
