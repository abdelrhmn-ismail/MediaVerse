<?php

declare(strict_types=1);

namespace Modules\Integrations\Providers;

use Modules\Integrations\Services\IntegrationService;
use Nwidart\Modules\Support\ModuleServiceProvider;

class IntegrationsServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Integrations';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'integrations';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        \Modules\Integrations\Console\ImportEnvCommand::class,
    ];

    /**
     * Repository bindings: interface => implementation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Integrations\Repositories\Contracts\IntegrationSettingRepositoryInterface::class => \Modules\Integrations\Repositories\Eloquent\IntegrationSettingRepository::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(IntegrationService::class);
    }

    public function boot(): void
    {
        parent::boot();

        // The saved keys go into config as soon as Eloquent is ready (the framework providers have
        // booted), so every module keeps reading them with config(). Code that needs them runs later:
        // disks, mailers, AI clients and market providers are all resolved on first use.
        $this->app->make(IntegrationService::class)->apply();
    }
}
