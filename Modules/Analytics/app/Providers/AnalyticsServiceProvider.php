<?php

declare(strict_types=1);

namespace Modules\Analytics\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\Analytics\Http\Middleware\TrackPageView;
use Modules\Analytics\Services\TrackingContext;
use Nwidart\Modules\Support\ModuleServiceProvider;

class AnalyticsServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Analytics';

    protected string $nameLower = 'analytics';

    /**
     * @var string[]
     */
    protected array $commands = [
        \Modules\Analytics\Console\RollupCommand::class,
        \Modules\Analytics\Console\PruneCommand::class,
        \Modules\Analytics\Console\UpdateGeoIpCommand::class,
        \Modules\Analytics\Console\DemoTrafficCommand::class,
        \Modules\Analytics\Console\WeeklyReportCommand::class,
    ];

    /**
     * Repository bindings: interface => implementation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Analytics\Repositories\Contracts\TrackingRepositoryInterface::class => \Modules\Analytics\Repositories\Eloquent\TrackingRepository::class,
        \Modules\Analytics\Repositories\Contracts\ReportRepositoryInterface::class => \Modules\Analytics\Repositories\Eloquent\ReportRepository::class,
        \Modules\Analytics\Repositories\Contracts\SiteStatsRepositoryInterface::class => \Modules\Analytics\Repositories\Eloquent\SiteStatsRepository::class,
    ];

    /**
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        // One context per request (and per queued job).
        $this->app->scoped(TrackingContext::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Every public site page goes through the "site" middleware group (bootstrap/app.php).
        // (through the HTTP kernel: it re-syncs its groups to the router and would drop a router-only push).
        $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->appendMiddlewareToGroup('site', TrackPageView::class);
    }

    protected function configureSchedules(Schedule $schedule): void
    {
        $schedule->command('analytics:rollup')->hourly()->withoutOverlapping();
        $schedule->command('analytics:prune')->dailyAt('03:30')->withoutOverlapping();
        $schedule->command('analytics:update-geoip')->monthlyOn(3, '04:00');

        if (config('analytics.weekly_report.enabled', true)) {
            $schedule->command('analytics:weekly-report')
                ->weeklyOn((int) config('analytics.weekly_report.day', 1), (string) config('analytics.weekly_report.time', '07:00'))
                ->withoutOverlapping();
        }
    }
}
