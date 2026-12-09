<?php

declare(strict_types=1);

namespace Modules\Media\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Core\Support\SiteMedia;
use Modules\Media\Services\MediaMoveService;
use Modules\Media\Support\MediaMoveReport;
use Modules\Sites\Repositories\Contracts\SiteRepositoryInterface;
use Throwable;

/**
 * Copies every site's files from the local public disk to Cloudflare R2, into {site}/{folder}/...,
 * and updates the stored paths in each site database. Safe to run again.
 *
 *   php artisan media:move-to-r2 --dry-run          what would happen, nothing written
 *   php artisan media:move-to-r2                    every site (needs R2 switched on in Integrations › Storage)
 *   php artisan media:move-to-r2 --site=finance     one site
 */
class MoveMediaToR2Command extends Command
{
    protected $signature = 'media:move-to-r2
        {--dry-run : Only count what would be copied and updated}
        {--site= : Site id, e.g. finance (all sites when left out)}';

    protected $description = 'Copy site media from the local disk to Cloudflare R2 and update the stored paths';

    public function handle(SiteRepositoryInterface $sites, MediaMoveService $mover): int
    {
        $dryRun = (bool) $this->option('dry-run');

        // Paths are rewritten for R2, so the sites must already read media from R2.
        if (! $dryRun && SiteMedia::diskName() !== MediaMoveService::TO_DISK) {
            $this->components->error('Switch on "Save site media on R2" in the admin (Integrations › Storage) first, and run this right after.');

            return self::FAILURE;
        }

        $id = $this->option('site');
        $list = filled($id) ? array_filter([$sites->find((string) $id)]) : $sites->all()->all();

        if ($list === []) {
            $this->components->error(filled($id) ? 'Unknown site.' : 'No sites yet.');

            return filled($id) ? self::FAILURE : self::SUCCESS;
        }

        if ($dryRun) {
            $this->components->info('Dry run: nothing is copied or changed.');
        }

        $failed = false;

        /** @var Tenant $site */
        foreach ($list as $site) {
            try {
                /** @var MediaMoveReport $report */
                $report = $site->run(fn (): MediaMoveReport => $mover->moveCurrentSite($dryRun));
            } catch (Throwable $e) {
                // Usually R2 settings: wrong keys, a read-only token ("Access Denied"), wrong endpoint.
                $this->components->error("{$site->name}: {$e->getMessage()}");
                $failed = true;

                continue;
            }

            $this->printReport($site->name, $report);
            $failed = $failed || $report->failed !== [];
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    protected function printReport(string $name, MediaMoveReport $report): void
    {
        $this->newLine();
        $this->components->twoColumnDetail("<fg=cyan>{$name}</>", $report->site.'/');
        $this->components->twoColumnDetail($report->dryRun ? 'Files to copy' : 'Files copied', (string) $report->copied);
        $this->components->twoColumnDetail('Already on R2', (string) $report->alreadyThere);

        foreach ($report->updated as $kind => $count) {
            $this->components->twoColumnDetail(($report->dryRun ? 'Paths to update: ' : 'Paths updated: ').$kind, (string) $count);
        }

        foreach (['Missing (left as they are)' => $report->missing, 'Failed' => $report->failed] as $label => $paths) {
            if ($paths !== []) {
                $this->components->twoColumnDetail("<fg=yellow>{$label}</>", (string) count($paths));
                $this->components->bulletList(array_slice($paths, 0, 10));
            }
        }
    }
}
