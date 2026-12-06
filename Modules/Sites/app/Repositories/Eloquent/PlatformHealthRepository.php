<?php

declare(strict_types=1);

namespace Modules\Sites\Repositories\Eloquent;

use App\Models\Tenant;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Sites\Repositories\Contracts\PlatformHealthRepositoryInterface;

/**
 * @extends BaseRepository<Tenant>
 */
class PlatformHealthRepository extends BaseRepository implements PlatformHealthRepositoryInterface
{
    protected string $model = Tenant::class;

    public function databaseSizeBytes(string $database): int
    {
        return (int) $this->central()
            ->table('information_schema.tables')
            ->where('table_schema', $database)
            ->sum(DB::raw('data_length + index_length'));
    }

    public function pendingJobsCount(): int
    {
        return $this->central()->table((string) config('queue.connections.database.table', 'jobs'))->count();
    }

    public function failedJobsCount(): int
    {
        return $this->central()->table((string) config('queue.failed.table', 'failed_jobs'))->count();
    }

    public function siteTableCounts(array $tables): array
    {
        $counts = [];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                $counts[$table] = DB::table($table)->count();
            }
        }

        return $counts;
    }

    public function latestSiteMigration(): ?string
    {
        return Schema::hasTable('migrations') ? DB::table('migrations')->orderByDesc('id')->value('migration') : null;
    }

    public function lastPublishedAt(): ?string
    {
        if (! Schema::hasTable('articles')) {
            return null;
        }

        $value = DB::table('articles')
            ->where('status', 'published')
            ->whereNull('deleted_at')
            ->where('published_at', '<=', now())
            ->max('published_at');

        return $value !== null ? (string) $value : null;
    }

    protected function central(): Connection
    {
        return DB::connection((string) config('tenancy.database.central_connection'));
    }
}
