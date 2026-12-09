<?php

namespace Modules\Articles\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

class ArticlesServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Articles';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'articles';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        \Modules\Articles\Console\PublishScheduledArticlesCommand::class,
        \Modules\Articles\Console\SeedDefaultCategoriesCommand::class,
        \Modules\Articles\Console\DemoContentCommand::class,
    ];

    /**
     * Repository bindings: interface => implementation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Articles\Repositories\Contracts\CorrectionRepositoryInterface::class => \Modules\Articles\Repositories\Eloquent\CorrectionRepository::class,
        \Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface::class => \Modules\Articles\Repositories\Eloquent\CategoryRepository::class,
        \Modules\Articles\Repositories\Contracts\TagRepositoryInterface::class => \Modules\Articles\Repositories\Eloquent\TagRepository::class,
        \Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface::class => \Modules\Articles\Repositories\Eloquent\ArticleRepository::class,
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

        $this->app->scoped(\Modules\Articles\View\MenuComposer::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Every theme view gets $menu.
        \Illuminate\Support\Facades\View::composer('theme::*', \Modules\Articles\View\MenuComposer::class);
    }

    /**
     * Health indicators to register with nwidart/laravel-actuator.
     * Each one is registered as "module:articles:{key}".
     *
     * @var array<string, class-string|array{0: class-string, 1?: array<string, mixed>}>
     */
    // protected array $healthIndicators = [];

    /**
     * Define module schedules.
     * 
     * @param $schedule
     */
    protected function configureSchedules(Schedule $schedule): void
    {
        $schedule->command('articles:publish-scheduled')->everyMinute()->withoutOverlapping();
    }
}
