<?php

declare(strict_types=1);

namespace Modules\Sites\Services;

use App\Models\Tenant;
use Composer\InstalledVersions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Core\Enums\MediaFolder;
use Modules\Core\Support\SiteMedia;
use Modules\Sites\Repositories\Contracts\PlatformHealthRepositoryInterface;
use RuntimeException;
use Throwable;

/**
 * Collects the numbers shown on the Platform health page: one block per site
 * and one for the platform (queue, scheduler, GeoIP database, versions, disk, Cloudflare R2).
 */
class PlatformHealthService
{
    public const SITE_TABLES = ['articles', 'categories', 'tags', 'authors', 'analytics_visits', 'analytics_page_views'];

    public const HEARTBEAT_KEY = 'platform:scheduler_heartbeat';

    public const HEARTBEAT_MAX_MINUTES = 5;

    public const GEOIP_MAX_AGE_DAYS = 45;

    /** The Cloudflare R2 disk (config/filesystems.php). */
    public const R2_DISK = 'r2';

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
                __('sites.platform_health.driver.cache') => (string) config('cache.default'),
                __('sites.platform_health.driver.queue') => (string) config('queue.default'),
                __('sites.platform_health.driver.session') => (string) config('session.driver'),
                __('sites.platform_health.driver.analytics') => (string) config('analytics.dispatch'),
            ],
            'disk_free_gb' => $diskFree !== false ? round($diskFree / 1073741824, 1) : null,
            'disk_total_gb' => $diskTotal !== false ? round($diskTotal / 1073741824, 1) : null,
        ];
    }

    /**
     * Cloudflare R2 check: writes, reads and deletes a tiny file under platform/health-check/.
     * Only when R2 is in use or set up (switched on or keys entered in Integrations › Storage); null otherwise.
     *
     * @return array{active: bool, bucket: ?string, public_url: ?string, ok: bool, steps: array<string, bool>, message: string, warning: ?string}|null
     */
    public function r2(): ?array
    {
        $config = (array) config('filesystems.disks.'.self::R2_DISK, []);
        $active = SiteMedia::diskName() === self::R2_DISK;

        if (! $active && blank($config['key'] ?? null) && blank($config['secret'] ?? null)) {
            return null;
        }

        $result = [
            'active' => $active,
            'bucket' => $config['bucket'] ?? null,
            'public_url' => $config['url'] ?? null,
            'ok' => false,
            'steps' => ['write' => false, 'read' => false, 'delete' => false],
            'message' => '',
            'warning' => blank($config['url'] ?? null) ? __('sites.platform_health.r2_msg.no_public') : null,
        ];

        foreach (['key' => __('integrations.common.access_key_id'), 'secret' => __('integrations.common.secret_access_key'), 'bucket' => __('integrations.r2_integration.bucket'), 'endpoint' => __('integrations.r2_integration.s3_endpoint')] as $key => $field) {
            if (blank($config[$key] ?? null)) {
                $result['message'] = __('sites.platform_health.r2_msg.incomplete', ['field' => $field]);

                return $result;
            }
        }

        $path = SiteMedia::directory(MediaFolder::Platform).'/health-check/'.Str::lower(Str::random(12)).'.txt';
        $contents = 'MediaVerse health check '.now()->toIso8601String();

        try {
            // Its own copy of the disk that throws, so R2's own error message can be shown.
            $disk = Storage::build(array_merge($config, ['throw' => true]));

            SiteMedia::put($path, $contents, 'text/plain', $disk);
            $result['steps']['write'] = true;

            if ($disk->get($path) !== $contents) {
                throw new RuntimeException(__('integrations.r2_integration.mismatch'));
            }

            $result['steps']['read'] = true;

            $disk->delete($path);
            $result['steps']['delete'] = true;

            $result['ok'] = true;
            $result['message'] = __('sites.platform_health.r2_msg.ok');
        } catch (Throwable $e) {
            $result['message'] = $this->r2Error($e);
        }

        return $result;
    }

    /** A message an admin can act on, from R2's error (the S3 error is usually a previous exception). */
    protected function r2Error(Throwable $e): string
    {
        $text = '';

        for ($error = $e; $error !== null; $error = $error->getPrevious()) {
            $code = method_exists($error, 'getAwsErrorCode') ? (string) $error->getAwsErrorCode() : '';
            $text .= ' '.$code.' '.$error->getMessage();
        }

        return match (true) {
            str_contains($text, 'AccessDenied') || str_contains($text, 'Access Denied') => __('sites.platform_health.r2_msg.denied'),
            str_contains($text, 'InvalidAccessKeyId') || str_contains($text, 'SignatureDoesNotMatch') || str_contains($text, 'Unauthorized') => __('sites.platform_health.r2_msg.refused'),
            str_contains($text, 'NoSuchBucket') => __('sites.platform_health.r2_msg.no_bucket'),
            str_contains($text, 'cURL error') || str_contains($text, 'Could not resolve') => __('sites.platform_health.r2_msg.unreachable'),
            default => __('sites.platform_health.r2_msg.error', ['error' => Str::limit(trim($text), 300)]),
        };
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
