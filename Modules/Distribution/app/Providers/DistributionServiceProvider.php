<?php

declare(strict_types=1);

namespace Modules\Distribution\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\View;
use Modules\Distribution\View\PushComposer;
use Nwidart\Modules\Support\ModuleServiceProvider;

class DistributionServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Distribution';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'distribution';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        \Modules\Distribution\Console\SendWaitingCommand::class,
    ];

    /**
     * Repository bindings (interface => implementation), and the web push sender (tests fake it).
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Distribution\Repositories\Contracts\DistributionPostRepositoryInterface::class => \Modules\Distribution\Repositories\Eloquent\DistributionPostRepository::class,
        \Modules\Distribution\Repositories\Contracts\PushSubscriptionRepositoryInterface::class => \Modules\Distribution\Repositories\Eloquent\PushSubscriptionRepository::class,
        \Modules\Distribution\Contracts\PushSender::class => \Modules\Distribution\Channels\WebPushSender::class,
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

        // One instance per request, so the key is read once.
        $this->app->scoped(PushComposer::class);
    }

    public function boot(): void
    {
        parent::boot();

        // $pushKey for the "breaking news alerts" button in every theme.
        View::composer('theme::*', PushComposer::class);
    }

    protected function configureSchedules(Schedule $schedule): void
    {
        // Posts whose queued job was lost (no worker, a restart) are sent here.
        $schedule->command('distribution:send')->everyFiveMinutes()->withoutOverlapping(15)->runInBackground();
    }
}
