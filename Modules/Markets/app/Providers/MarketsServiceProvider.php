<?php

declare(strict_types=1);

namespace Modules\Markets\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\View;
use Modules\Markets\MarketData\DemoMarketData;
use Modules\Markets\MarketData\MarketDataProvider;
use Modules\Markets\MarketData\TwelveDataMarketData;
use Modules\Markets\View\MarketsComposer;
use Nwidart\Modules\Support\ModuleServiceProvider;

class MarketsServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Markets';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'markets';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        \Modules\Markets\Console\RefreshMarketsCommand::class,
    ];

    /**
     * Repository bindings: interface => implementation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Markets\Repositories\Contracts\MarketInstrumentRepositoryInterface::class => \Modules\Markets\Repositories\Eloquent\MarketInstrumentRepository::class,
    ];

    public function register(): void
    {
        parent::register();

        // Where prices come from: demo (default) or twelvedata, chosen in Integrations › Market data.
        $this->app->singleton(MarketDataProvider::class, fn (): MarketDataProvider => match (config('markets.provider')) {
            'twelvedata' => new TwelveDataMarketData(
                config('markets.twelvedata.key'),
                (string) config('markets.twelvedata.url', 'https://api.twelvedata.com'),
            ),
            default => new DemoMarketData,
        });

        $this->app->scoped(MarketsComposer::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Every theme view gets $markets (null when the site has markets off).
        View::composer('theme::*', MarketsComposer::class);
    }

    protected function configureSchedules(Schedule $schedule): void
    {
        $minutes = max(1, min(59, (int) config('markets.refresh_minutes', 15)));

        $schedule->command('markets:refresh')->cron("*/{$minutes} * * * *")->withoutOverlapping();
    }
}
