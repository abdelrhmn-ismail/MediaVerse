<?php

namespace Modules\Admins\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

class AdminsServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Admins';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'admins';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        \Modules\Admins\Console\CreateAdminCommand::class,
    ];

    /**
     * Repository bindings: interface => implementation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Admins\Repositories\Contracts\AdminUserRepositoryInterface::class => \Modules\Admins\Repositories\Eloquent\AdminUserRepository::class,
    ];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
    ];

    /**
     * Health indicators to register with nwidart/laravel-actuator.
     * Each one is registered as "module:admins:{key}".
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
