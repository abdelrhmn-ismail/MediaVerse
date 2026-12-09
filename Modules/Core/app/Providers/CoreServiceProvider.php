<?php

declare(strict_types=1);

namespace Modules\Core\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

class CoreServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Core';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'core';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        \Modules\Core\Console\LangCheckCommand::class,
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

        $this->app->singleton(\Modules\Core\Themes\ThemeManager::class);

        // Where files are used: the Media module binds the real check; until then no file is deleted by release().
        $this->app->bindIf(\Modules\Core\Media\Contracts\MediaUsageChecker::class, \Modules\Core\Media\KeepAllMedia::class);
    }

    public function boot(): void
    {
        parent::boot();

        \Modules\Core\Themes\ThemeManager::registerComponents();

        // Every admin table looks and works the same (striping, paging, search, "Actions" menu).
        \Filament\Tables\Table::configureUsing(fn (\Filament\Tables\Table $table) => \Modules\Core\Filament\Tables\TableDefaults::apply($table));
        \Filament\Schemas\Schema::configureUsing(fn (\Filament\Schemas\Schema $schema) => $schema->defaultNumberLocale('en'));

        // Fields, columns and filters without a label of their own: the shared dictionary (fields.php).
        \Modules\Core\Filament\FieldLabels::register();

        // Error pages of a public site use its theme (theme::errors.404, ...).
        $this->app->make(\Illuminate\Contracts\Debug\ExceptionHandler::class)->renderable(
            fn (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request) => $this->renderThemeError($e, $request)
        );
    }

    protected function renderThemeError(\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request): ?\Symfony\Component\HttpFoundation\Response
    {
        $view = 'theme::errors.'.$e->getStatusCode();

        if (! tenancy()->initialized || $request->expectsJson() || in_array($request->getHost(), config('tenancy.central_domains', []), true) || ! view()->exists($view)) {
            return null;
        }

        return response()->view($view, ['exception' => $e], $e->getStatusCode(), $e->getHeaders());
    }

    /**
     * Health indicators to register with nwidart/laravel-actuator.
     * Each one is registered as "module:core:{key}".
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
