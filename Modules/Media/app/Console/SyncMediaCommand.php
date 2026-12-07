<?php

declare(strict_types=1);

namespace Modules\Media\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Media\Services\MediaLibraryService;
use Modules\Sites\Repositories\Contracts\SiteRepositoryInterface;

/**
 * Adds files that are on the media disk but not in a site's library yet (saved before the
 * library existed, or copied there by hand). Safe to run any time.
 *
 *   php artisan media:sync            every site
 *   php artisan media:sync finance    one site
 */
class SyncMediaCommand extends Command
{
    protected $signature = 'media:sync {site? : Site id, e.g. finance (all sites when left out)}';

    protected $description = 'Add the files already on the media disk to each site\'s media library';

    public function handle(SiteRepositoryInterface $sites): int
    {
        $id = $this->argument('site');
        $list = $id !== null ? array_filter([$sites->find((string) $id)]) : $sites->all()->all();

        if ($list === []) {
            $this->components->error($id !== null ? 'Unknown site.' : 'No sites yet.');

            return $id !== null ? self::FAILURE : self::SUCCESS;
        }

        /** @var Tenant $site */
        foreach ($list as $site) {
            $added = (int) $site->run(fn (): int => app(MediaLibraryService::class)->sync());
            $this->components->twoColumnDetail($site->name, "{$added} file(s) added to the library");
        }

        return self::SUCCESS;
    }
}
