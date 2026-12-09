<?php

declare(strict_types=1);

namespace Modules\Media\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Core\Media\ImageSizes;
use Modules\Sites\Repositories\Contracts\SiteRepositoryInterface;

/**
 * Makes the smaller WebP copies (srcset) of images saved before they were made on upload, on the
 * media disk (local or R2). New uploads get them at once. Safe to run any time: images that already
 * have their copies are passed over (--force makes them again, e.g. after changing media.images.sizes).
 *
 *   php artisan media:sizes            every site
 *   php artisan media:sizes finance    one site
 */
class MakeImageSizesCommand extends Command
{
    protected $signature = 'media:sizes {site? : Site id, e.g. finance (all sites when left out)} {--force : Make the copies again, even when they exist}';

    protected $description = 'Make the responsive image sizes (srcset copies) of every site image';

    public function handle(SiteRepositoryInterface $sites): int
    {
        $id = $this->argument('site');
        $list = $id !== null ? array_filter([$sites->find((string) $id)]) : $sites->all()->all();

        if ($list === []) {
            $this->components->error($id !== null ? 'Unknown site.' : 'No sites yet.');

            return $id !== null ? self::FAILURE : self::SUCCESS;
        }

        $force = (bool) $this->option('force');

        /** @var Tenant $site */
        foreach ($list as $site) {
            $counts = $site->run(fn (): array => app(ImageSizes::class)->makeForCurrentSite($force, function (string $path, string $result): void {
                if ($result === 'failed') {
                    $this->components->warn("Could not read {$path}");
                }
            }));

            $this->components->twoColumnDetail($site->name, "{$counts['made']} made, {$counts['skipped']} already had them, {$counts['failed']} failed");
        }

        return self::SUCCESS;
    }
}
