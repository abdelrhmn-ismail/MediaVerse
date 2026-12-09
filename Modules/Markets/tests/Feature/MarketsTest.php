<?php

declare(strict_types=1);

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Core\Enums\SiteNiche;
use Modules\Markets\Enums\MarketGroup;
use Modules\Markets\Filament\Pages\MarketSettings;
use Modules\Markets\Filament\Resources\MarketInstruments\Pages\ListMarketInstruments;
use Modules\Markets\MarketData\DemoMarketData;
use Modules\Markets\MarketData\MarketDataException;
use Modules\Markets\MarketData\MarketDataProvider;
use Modules\Markets\Models\MarketInstrument;
use Modules\Markets\Services\MarketService;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 10: market prices per site (ticker bar, home overview, /markets page) from a swappable provider. */
beforeEach(function () {
    $this->withoutVite();
    app()->instance(MarketDataProvider::class, new DemoMarketData); // whatever provider is set in the admin
    $this->finance = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance']);
    $this->gaming = $this->createSite('gaming', ['niche' => SiteNiche::Gaming, 'theme' => 'gaming']);
});

/** Markets on for the site, with the default instruments and demo prices. */
function enableMarkets(Tenant $site, array $settings = []): void
{
    $site->run(function () use ($settings) {
        app(SiteSettingsService::class)->save(['markets' => $settings + ['enabled' => true, 'ticker' => true, 'page' => true]]);
        $markets = app(MarketService::class);
        $markets->installDefaults();
        $markets->refresh();
    });
}

it('is off by default and installs the default instruments once', function () {
    $this->finance->run(function () {
        $markets = app(MarketService::class);

        expect($markets->isEnabled())->toBeFalse()
            ->and($markets->forSite())->toBeNull()
            ->and($markets->installDefaults())->toBe(count(MarketService::DEFAULTS))
            ->and($markets->installDefaults())->toBe(0) // already there
            ->and(MarketInstrument::count())->toBe(14)
            ->and(MarketInstrument::orderBy('position')->first()->symbol)->toBe('SPX')
            ->and(MarketInstrument::where('symbol', 'EUR/USD')->value('decimals'))->toBe(4);
    });

    // Each site has its own instruments.
    $this->gaming->run(fn () => expect(MarketInstrument::count())->toBe(0));
});

it('adds, edits, reorders and deletes instruments through the service', function () {
    $this->finance->run(function () {
        $markets = app(MarketService::class);

        $tesla = $markets->create(['symbol' => ' tsla ', 'name' => 'Tesla', 'group' => 'stocks', 'decimals' => '2', 'show_in_ticker' => false]);
        $amazon = $markets->create(['symbol' => 'AMZN', 'name' => 'Amazon', 'group' => MarketGroup::Stocks, 'decimals' => 2]);

        expect($tesla->symbol)->toBe('TSLA')
            ->and($tesla->position)->toBe(1)
            ->and($amazon->position)->toBe(2)
            ->and($tesla->is_active)->toBeTrue();

        // One symbol per site.
        expect(fn () => $markets->create(['symbol' => 'TSLA', 'name' => 'Tesla again', 'group' => 'stocks']))
            ->toThrow(ValidationException::class);
        expect(fn () => $markets->create(['symbol' => 'BAD SYMBOL', 'name' => 'Bad', 'group' => 'stocks']))
            ->toThrow(ValidationException::class);
        expect(fn () => $markets->create(['symbol' => 'X', 'name' => 'X', 'group' => 'bonds']))
            ->toThrow(ValidationException::class);

        $markets->refresh();
        expect($tesla->fresh()->price)->not->toBeNull();

        // A new symbol drops the old quote until the next refresh.
        $markets->update($tesla->fresh(), ['symbol' => 'TSLA.US', 'name' => 'Tesla Inc', 'group' => 'stocks', 'decimals' => 2]);
        expect($tesla->fresh()->price)->toBeNull()->and($tesla->fresh()->name)->toBe('Tesla Inc');

        $markets->reorder([$amazon->id, $tesla->id]);
        expect(MarketInstrument::orderBy('position')->pluck('symbol')->all())->toBe(['AMZN', 'TSLA.US']);

        $markets->delete($amazon);
        expect(MarketInstrument::pluck('symbol')->all())->toBe(['TSLA.US']);
    });
});

it('refreshes prices with the demo provider and builds the theme data', function () {
    enableMarkets($this->finance);

    $this->finance->run(function () {
        $markets = app(MarketService::class);
        MarketInstrument::where('symbol', 'NVDA')->update(['is_active' => false, 'price' => null]);

        expect($markets->refresh())->toBe(13) // active ones only
            ->and(MarketInstrument::where('symbol', 'NVDA')->value('price'))->toBeNull();

        $data = $markets->forSite();

        expect($data['isDemo'])->toBeTrue()
            ->and($data['page'])->toBeTrue()
            ->and($data['updatedAt'])->not->toBeNull()
            ->and(array_column($data['groups'], 'key'))->toBe(['indices', 'stocks', 'currencies', 'commodities', 'crypto'])
            ->and(array_column($data['ticker'], 'symbol'))->toBe(['SPX', 'IXIC', 'DJI', 'EUR/USD', 'XAU/USD', 'WTI/USD', 'BTC/USD'])
            ->and($data['ticker'][0]['direction'])->toBeIn(['up', 'down', 'flat'])
            ->and($data['ticker'][0]['price'])->toMatch('/^[\d,]+\.\d{2}$/');

        // Ticker switched off: the list is empty, the rest stays.
        app(SiteSettingsService::class)->save(['markets' => ['enabled' => true, 'ticker' => false, 'page' => true]]);
        expect($markets->forSite()['ticker'])->toBe([])->and($markets->forSite()['groups'])->not->toBeEmpty();
    });
});

it('keeps the old prices when the provider fails', function () {
    enableMarkets($this->finance);

    $before = $this->finance->run(fn () => MarketInstrument::orderBy('id')->pluck('price', 'symbol')->all());

    app()->instance(MarketDataProvider::class, new class implements MarketDataProvider
    {
        public function name(): string
        {
            return 'Broken';
        }

        public function isDemo(): bool
        {
            return false;
        }

        public function quotes(array $symbols): array
        {
            throw new MarketDataException('API key not valid');
        }
    });
    Log::spy();

    $this->finance->run(function () use ($before) {
        expect(app(MarketService::class)->refresh())->toBe(0)
            ->and(MarketInstrument::orderBy('id')->pluck('price', 'symbol')->all())->toBe($before);
    });

    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message): bool => str_contains($message, 'API key not valid'));
});

it('refreshes every site that has markets on with the command', function () {
    enableMarkets($this->finance);
    $this->gaming->run(fn () => app(MarketService::class)->installDefaults()); // instruments, but markets off

    $this->finance->run(fn () => MarketInstrument::query()->update(['price' => null, 'quoted_at' => null]));

    $this->artisan('markets:refresh')->expectsOutputToContain('Markets refreshed on 1 site(s).')->assertSuccessful();

    $this->finance->run(fn () => expect(MarketInstrument::whereNull('price')->count())->toBe(0));
    $this->gaming->run(fn () => expect(MarketInstrument::whereNotNull('price')->count())->toBe(0));
});

it('shows the ticker and the markets section on the finance home page', function () {
    enableMarkets($this->finance);

    $this->get('http://finance.mediaverse.localhost/')->assertOk()
        ->assertSee('aria-label="Market prices"', false)
        ->assertSee('aria-labelledby="markets-overview"', false)
        ->assertSee('Bitcoin')
        ->assertSee('Demo prices')
        ->assertSee('href="/markets"', false);
});

it('shows nothing on a site with markets off', function () {
    $this->gaming->run(function () {
        $markets = app(MarketService::class);
        $markets->installDefaults();
        $markets->refresh();
    });

    $this->get('http://gaming.mediaverse.localhost/')->assertOk()->assertDontSee('Market prices');
    tenancy()->end();

    $this->get('http://gaming.mediaverse.localhost/markets')->assertNotFound();
});

it('serves the markets page when it is on', function () {
    enableMarkets($this->finance);
    enableMarkets($this->gaming, ['page' => false]);

    $this->get('http://finance.mediaverse.localhost/markets')->assertOk()
        ->assertSee('<title>Markets', false)
        ->assertSee('rel="canonical" href="http://finance.mediaverse.localhost/markets"', false)
        ->assertSee('S&P 500')
        ->assertSee('EUR/USD')
        ->assertSee('Commodities')
        ->assertSee('Demo prices');
    tenancy()->end();

    // Markets on, page off: 404 (the ticker still shows on other pages).
    $this->get('http://gaming.mediaverse.localhost/markets')->assertNotFound();
});

it('manages instruments and settings in the site dashboard', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get('http://admin.mediaverse.localhost/admin/site/finance/markets')->assertOk()->assertSee('Add default instruments');
    tenancy()->end();

    $this->openSiteDashboard($this->finance);

    Livewire::test(ListMarketInstruments::class)
        ->callAction('installDefaults')
        ->assertHasNoActionErrors();

    expect(MarketInstrument::count())->toBe(14)
        ->and(MarketInstrument::whereNull('price')->count())->toBe(0);

    Livewire::test(ListMarketInstruments::class)
        ->callAction('create', ['symbol' => 'AMZN', 'name' => 'Amazon', 'group' => 'stocks', 'decimals' => 2, 'show_in_ticker' => true, 'is_active' => true])
        ->assertHasNoActionErrors()
        ->callAction('refresh')
        ->assertHasNoActionErrors();

    expect(MarketInstrument::where('symbol', 'AMZN')->value('price'))->not->toBeNull();

    Livewire::test(MarketSettings::class)
        ->assertSet('data.markets.enabled', false)
        ->set('data.markets.enabled', true)
        ->set('data.markets.page', false)
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(MarketService::class)->settings())->toBe(['enabled' => true, 'ticker' => true, 'page' => false]);
});
