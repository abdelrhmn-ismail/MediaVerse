<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Illuminate\Support\Str;
use Modules\Seo\Models\NotFoundLog;
use Modules\Seo\Models\Redirect;
use Modules\Seo\Repositories\Contracts\NotFoundLogRepositoryInterface;

/**
 * The 404 monitor: missing URLs of the current site with their hit counts, so the most
 * requested ones can be redirected with one click. Bot probes (/wp-admin, /.env, *.php)
 * and missing asset files are not logged.
 */
class NotFoundService
{
    public function __construct(
        protected NotFoundLogRepositoryInterface $logs,
        protected RedirectService $redirects,
    ) {
    }

    public function record(string $path, ?string $referrer = null): void
    {
        $path = RedirectService::normalizePath($path);

        if ($this->shouldIgnore($path)) {
            return;
        }

        $referrer = filled($referrer) ? Str::limit((string) $referrer, 495, '') : null;

        $this->logs->recordHit($path, $referrer);
    }

    public function shouldIgnore(string $path): bool
    {
        if ($path === '/' || mb_strlen($path) > 255 || preg_match('/[\x00-\x1F\x7F]/', $path) === 1) {
            return true;
        }

        $first = strtolower(explode('/', ltrim($path, '/'))[0]);

        if (str_starts_with($first, '.') || str_starts_with($first, 'wp-') || in_array($first, (array) config('seo.not_found.ignore_segments', []), true)) {
            return true;
        }

        // Any hidden segment: /something/.git/config
        if (str_contains($path, '/.')) {
            return true;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return $extension !== '' && in_array($extension, (array) config('seo.not_found.ignore_extensions', []), true);
    }

    /**
     * "Redirect…" in the 404 monitor: the missing path gets a redirect and leaves the list.
     *
     * @param  array{to_path?: ?string, status_code?: int|string}  $data
     */
    public function redirect(NotFoundLog $log, array $data): Redirect
    {
        return $this->redirects->create(['from_path' => $log->path] + $data);
    }

    public function delete(NotFoundLog $log): void
    {
        $this->logs->delete($log);
    }

    public function countHitInLastDays(int $days): int
    {
        return $this->logs->countHitSince(now()->subDays($days));
    }

    /** Deletes, on every site, missing URLs not requested for $days days. Returns how many. */
    public function pruneSites(int $days): int
    {
        $deleted = 0;

        tenancy()->runForMultiple(null, function () use ($days, &$deleted): void {
            $deleted += $this->logs->pruneNotHitSince(now()->subDays($days));
        });

        return $deleted;
    }
}
