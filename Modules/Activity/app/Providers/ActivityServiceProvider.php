<?php

declare(strict_types=1);

namespace Modules\Activity\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Modules\Activity\Listeners\RecordModelActivity;
use Nwidart\Modules\Support\ModuleServiceProvider;

class ActivityServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Activity';

    protected string $nameLower = 'activity';

    /**
     * @var string[]
     */
    protected array $commands = [
        \Modules\Activity\Console\PruneActivityCommand::class,
    ];

    /**
     * Repository bindings: interface => implementation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Activity\Repositories\Contracts\ActivityRepositoryInterface::class => \Modules\Activity\Repositories\Eloquent\ActivityRepository::class,
    ];

    public function boot(): void
    {
        parent::boot();

        // Log admin changes of the configured models (in the site's own database).
        foreach (config('activity.models', []) as $model) {
            foreach (RecordModelActivity::EVENTS as $event) {
                Event::listen("eloquent.{$event}: {$model}", fn (Model $subject) => app(RecordModelActivity::class)->handle($event, $subject));
            }
        }
    }

    protected function configureSchedules(Schedule $schedule): void
    {
        $schedule->command('activity:prune')->dailyAt('03:45')->withoutOverlapping();

        // Heartbeat shown on the Platform health page (warns when the scheduler stops running).
        $schedule->call(fn () => Cache::forever('platform:scheduler_heartbeat', now()->toIso8601String()))
            ->everyMinute()
            ->name('platform:scheduler-heartbeat');
    }
}
