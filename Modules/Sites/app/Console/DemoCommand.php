<?php

declare(strict_types=1);

namespace Modules\Sites\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Modules\Sites\Services\DemoSetupService;

/**
 * One command for a full local demo: the finance, gaming and news sites with content
 * and visitor traffic, and a Super Admin for the panel.
 *
 *   php artisan mediaverse:demo
 *   php artisan mediaverse:demo --fresh --articles=60 --traffic-days=30
 */
class DemoCommand extends Command
{
    protected $signature = 'mediaverse:demo
        {--fresh : Delete the demo sites (and their databases) first and build them again}
        {--articles=40 : Demo articles per site}
        {--traffic-days=14 : Days of fake visitor traffic per site (0 = none)}
        {--domain=mediaverse.localhost : Base domain; each site gets a sub-domain, e.g. finance.mediaverse.localhost}
        {--email=admin@mediaverse.localhost : Super Admin login}
        {--password= : Super Admin password (a random one is printed when left out)}';

    protected $description = 'Set up the demo sites, their content and a Super Admin (local development only)';

    public function handle(DemoSetupService $demo): int
    {
        if (app()->isProduction()) {
            $this->components->error('Not available in production.');

            return self::FAILURE;
        }

        $domain = trim((string) $this->option('domain'), '. ');
        $this->components->info('Creating the demo sites'.($this->option('fresh') ? ' (fresh)' : '').'...');
        $report = $demo->createSites($domain, max(0, (int) $this->option('articles')), (bool) $this->option('fresh'));

        $days = max(0, (int) $this->option('traffic-days'));

        foreach ($report as $row) {
            $site = $row['site'];
            $this->components->twoColumnDetail(
                "{$site->name} <fg=gray>http://{$site->primaryDomain()}</>",
                $row['created'] ? "<fg=green>created, {$row['articles']} articles</>" : '<fg=yellow>already exists, kept</>',
            );

            if ($row['created'] && $days > 0) {
                $this->call('analytics:demo', ['site' => $site->id, '--days' => $days, '--visits' => 40]);
            }
        }

        // New demo images are added to the media library as they are saved; this also adds the
        // files of sites kept from an earlier run (before the library existed).
        $this->callSilently('media:sync');

        $password = (string) ($this->option('password') ?: Str::password(16, symbols: false));
        $email = (string) $this->option('email');
        $admin = $demo->createAdmin($email, $password);

        $this->newLine();

        if ($admin !== null) {
            $this->components->info("Super Admin created: {$email} / {$password}");
        } else {
            $this->components->warn("Super Admin {$email} already exists; password unchanged.");
        }

        $this->components->bulletList([
            'Admin panel: http://admin.'.$domain.'/admin (add the port of `php artisan serve`, e.g. :8010)',
            ...array_map(fn (array $row): string => $row['site']->name.': http://'.$row['site']->primaryDomain(), $report),
        ]);

        return self::SUCCESS;
    }
}
