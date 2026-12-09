<?php

declare(strict_types=1);

namespace Modules\Seo\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\Seo\Http\Middleware\HandleMissingPages;
use Nwidart\Modules\Support\ModuleServiceProvider;

class SeoServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Seo';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'seo';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        \Modules\Seo\Console\RescoreCommand::class,
        \Modules\Seo\Console\PruneCommand::class,
        \Modules\Seo\Console\SearchConsoleCommand::class,
        \Modules\Seo\Console\InternalLinksCommand::class,
    ];

    /**
     * Repository bindings: interface => implementation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Seo\Repositories\Contracts\SeoMetaRepositoryInterface::class => \Modules\Seo\Repositories\Eloquent\SeoMetaRepository::class,
        \Modules\Seo\Repositories\Contracts\RedirectRepositoryInterface::class => \Modules\Seo\Repositories\Eloquent\RedirectRepository::class,
        \Modules\Seo\Repositories\Contracts\NotFoundLogRepositoryInterface::class => \Modules\Seo\Repositories\Eloquent\NotFoundLogRepository::class,
        \Modules\Seo\Repositories\Contracts\IndexNowSubmissionRepositoryInterface::class => \Modules\Seo\Repositories\Eloquent\IndexNowSubmissionRepository::class,
        \Modules\Seo\Repositories\Contracts\SearchConsoleRepositoryInterface::class => \Modules\Seo\Repositories\Eloquent\SearchConsoleRepository::class,
        \Modules\Seo\Repositories\Contracts\ArticleLinkRepositoryInterface::class => \Modules\Seo\Repositories\Eloquent\ArticleLinkRepository::class,
        \Modules\Seo\Repositories\Contracts\TopicRepositoryInterface::class => \Modules\Seo\Repositories\Eloquent\TopicRepository::class,
    ];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        // Redirects and the 404 monitor on every public site page (bootstrap/app.php "site" group),
        // through the HTTP kernel like Analytics' TrackPageView.
        $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->appendMiddlewareToGroup('site', HandleMissingPages::class);
    }

    protected function configureSchedules(Schedule $schedule): void
    {
        $schedule->command('seo:prune')->dailyAt('03:45')->withoutOverlapping();
        // Google adds a day's data during the next day; sites without Search Console are passed over.
        $schedule->command('seo:search-console')->dailyAt('06:10')->withoutOverlapping(60)->runInBackground();
        // Re-reads the links between articles (the orphan report stays right after bulk changes).
        $schedule->command('seo:internal-links')->weeklyOn(0, '04:30')->withoutOverlapping(60)->runInBackground();
    }
}
