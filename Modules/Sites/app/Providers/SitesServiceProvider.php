<?php

declare(strict_types=1);

namespace Modules\Sites\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

class SitesServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Sites';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'sites';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        \Modules\Sites\Console\DemoCommand::class,
    ];

    /**
     * Repository bindings: interface => implementation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Sites\Repositories\Contracts\SiteRepositoryInterface::class => \Modules\Sites\Repositories\Eloquent\SiteRepository::class,
        \Modules\Sites\Repositories\Contracts\SiteSettingRepositoryInterface::class => \Modules\Sites\Repositories\Eloquent\SiteSettingRepository::class,
        \Modules\Sites\Repositories\Contracts\SiteContentSearchRepositoryInterface::class => \Modules\Sites\Repositories\Eloquent\SiteContentSearchRepository::class,
        \Modules\Sites\Repositories\Contracts\PlatformHealthRepositoryInterface::class => \Modules\Sites\Repositories\Eloquent\PlatformHealthRepository::class,
    ];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->scoped(\Modules\Sites\View\SiteComposer::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Every theme view gets $site, $settings and $media.
        \Illuminate\Support\Facades\View::composer('theme::*', \Modules\Sites\View\SiteComposer::class);

        // Draft sites are hidden, sites in maintenance show their maintenance page.
        $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->appendMiddlewareToGroup('site', \Modules\Sites\Http\Middleware\EnsureSiteIsAvailable::class);

        // Full-page cache: added once every module has booted, so it is the innermost middleware of the
        // group and analytics, redirects and the maintenance page still run around a cached page.
        $this->app->booted(function (): void {
            $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->appendMiddlewareToGroup('site', \Modules\Sites\Http\Middleware\ServeCachedPage::class);
        });
    }

    /**
     * Health indicators to register with nwidart/laravel-actuator.
     * Each one is registered as "module:sites:{key}".
     *
     * @var array<string, class-string|array{0: class-string, 1?: array<string, mixed>}>
     */
    // protected array $healthIndicators = [];

    /**
     * Define module schedules.
     * 
     * @param $schedule
     */
    // protected function configureSchedules(Schedule $schedule): void
    // {
    //     $schedule->command('inspire')->hourly();
    // }
}
