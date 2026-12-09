<?php

declare(strict_types=1);

namespace Modules\Markets\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Core\Support\ContentCache;
use Modules\Markets\Enums\MarketGroup;
use Modules\Markets\MarketData\MarketDataException;
use Modules\Markets\MarketData\MarketDataProvider;
use Modules\Markets\Models\MarketInstrument;
use Modules\Markets\Repositories\Contracts\MarketInstrumentRepositoryInterface;
use Modules\Sites\Services\SiteSettingsService;

/**
 * Market prices of the current site: the instruments it shows (managed in the site dashboard),
 * their latest quotes (markets:refresh) and what the themes print (ticker bar, home overview, /markets).
 *
 * A site shows prices only when its "markets.enabled" setting is on (off by default);
 * "markets.ticker" and "markets.page" switch the ticker bar and the /markets page.
 */
class MarketService
{
    /**
     * The instruments "Add default instruments" installs (symbols in Twelve Data's format).
     *
     * @var array<string, array{name: string, group: MarketGroup, decimals: int, ticker: bool}>
     */
    public const DEFAULTS = [
        'SPX' => ['name' => 'S&P 500', 'group' => MarketGroup::Indices, 'decimals' => 2, 'ticker' => true],
        'IXIC' => ['name' => 'Nasdaq', 'group' => MarketGroup::Indices, 'decimals' => 2, 'ticker' => true],
        'DJI' => ['name' => 'Dow Jones', 'group' => MarketGroup::Indices, 'decimals' => 2, 'ticker' => true],
        'AAPL' => ['name' => 'Apple', 'group' => MarketGroup::Stocks, 'decimals' => 2, 'ticker' => false],
        'MSFT' => ['name' => 'Microsoft', 'group' => MarketGroup::Stocks, 'decimals' => 2, 'ticker' => false],
        'NVDA' => ['name' => 'Nvidia', 'group' => MarketGroup::Stocks, 'decimals' => 2, 'ticker' => false],
        'EUR/USD' => ['name' => 'EUR/USD', 'group' => MarketGroup::Currencies, 'decimals' => 4, 'ticker' => true],
        'GBP/USD' => ['name' => 'GBP/USD', 'group' => MarketGroup::Currencies, 'decimals' => 4, 'ticker' => false],
        'USD/JPY' => ['name' => 'USD/JPY', 'group' => MarketGroup::Currencies, 'decimals' => 2, 'ticker' => false],
        'XAU/USD' => ['name' => 'Gold', 'group' => MarketGroup::Commodities, 'decimals' => 2, 'ticker' => true],
        'WTI/USD' => ['name' => 'Oil (WTI)', 'group' => MarketGroup::Commodities, 'decimals' => 2, 'ticker' => true],
        'XAG/USD' => ['name' => 'Silver', 'group' => MarketGroup::Commodities, 'decimals' => 2, 'ticker' => false],
        'BTC/USD' => ['name' => 'Bitcoin', 'group' => MarketGroup::Crypto, 'decimals' => 0, 'ticker' => true],
        'ETH/USD' => ['name' => 'Ethereum', 'group' => MarketGroup::Crypto, 'decimals' => 2, 'ticker' => false],
    ];

    public function __construct(
        protected MarketInstrumentRepositoryInterface $instruments,
        protected MarketDataProvider $provider,
        protected SiteSettingsService $settings,
    ) {
    }

    /** @return array{enabled: bool, ticker: bool, page: bool} */
    public function settings(): array
    {
        return [
            'enabled' => (bool) $this->settings->get('markets.enabled', false),
            'ticker' => (bool) $this->settings->get('markets.ticker', true),
            'page' => (bool) $this->settings->get('markets.page', true),
        ];
    }

    public function isEnabled(): bool
    {
        return $this->settings()['enabled'];
    }

    /** The /markets page is shown (markets on and the page switch on). */
    public function pageEnabled(): bool
    {
        $settings = $this->settings();

        return $settings['enabled'] && $settings['page'];
    }

    public function providerName(): string
    {
        return $this->provider->name();
    }

    public function isDemo(): bool
    {
        return $this->provider->isDemo();
    }

    /**
     * What every theme gets as $markets: null when the site has markets off.
     * The instrument lists are cached (ContentCache, flushed after a refresh or an instrument change);
     * the on/off switches are read on every request.
     *
     * @return array{ticker: list<array<string, mixed>>, groups: list<array{key: string, label: string, items: list<array<string, mixed>>}>, isDemo: bool, updatedAt: ?CarbonImmutable, page: bool, url: string}|null
     */
    public function forSite(): ?array
    {
        $settings = $this->settings();

        if (! $settings['enabled']) {
            return null;
        }

        $data = ContentCache::remember('markets', fn (): array => $this->build());

        return [
            'ticker' => $settings['ticker'] ? $data['ticker'] : [],
            'groups' => $data['groups'],
            'isDemo' => $this->isDemo(),
            'updatedAt' => $data['updatedAt'],
            'page' => $settings['page'],
            'url' => '/markets',
        ];
    }

    /**
     * The cached part of forSite(): ticker items, groups and the time of the newest quote.
     *
     * @return array{ticker: list<array<string, mixed>>, groups: list<array{key: string, label: string, items: list<array<string, mixed>>}>, updatedAt: ?CarbonImmutable}
     */
    public function build(): array
    {
        $active = $this->instruments->activeInOrder();
        $latest = $active->max('quoted_at');

        return [
            'ticker' => $this->tickerItems($active),
            'groups' => $this->groups($active),
            'updatedAt' => $latest !== null ? CarbonImmutable::instance($latest) : null,
        ];
    }

    /**
     * Active instruments grouped in MarketGroup order (empty groups left out). Instruments
     * without a quote yet are listed with a null price.
     *
     * @param  Collection<int, MarketInstrument>  $active
     * @return list<array{key: string, label: string, items: list<array<string, mixed>>}>
     */
    protected function groups(Collection $active): array
    {
        $groups = [];

        foreach (MarketGroup::cases() as $group) {
            $items = $active->filter(fn (MarketInstrument $instrument): bool => $instrument->group === $group);

            if ($items->isEmpty()) {
                continue;
            }

            $groups[] = [
                'key' => $group->value,
                'label' => $group->getLabel(),
                'items' => $items->map(fn (MarketInstrument $instrument): array => $this->item($instrument))->values()->all(),
            ];
        }

        return $groups;
    }

    /**
     * Active instruments marked "show in ticker" that have a price, in display order.
     *
     * @param  Collection<int, MarketInstrument>  $active
     * @return list<array<string, mixed>>
     */
    protected function tickerItems(Collection $active): array
    {
        return $active
            ->filter(fn (MarketInstrument $instrument): bool => $instrument->show_in_ticker && $instrument->hasQuote())
            ->map(fn (MarketInstrument $instrument): array => $this->item($instrument))
            ->values()
            ->all();
    }

    /**
     * One instrument, ready to print: numbers already formatted, "direction" is up / down / flat.
     *
     * @return array{symbol: string, name: string, group: string, price: ?string, change: ?string, changePercent: ?string, direction: string, quotedAt: ?CarbonImmutable}
     */
    public function item(MarketInstrument $instrument): array
    {
        $decimals = $instrument->decimals;
        $move = $instrument->change_percent ?? $instrument->change;

        return [
            'symbol' => $instrument->symbol,
            'name' => $instrument->name,
            'group' => $instrument->group->value,
            'price' => $instrument->price !== null ? number_format($instrument->price, $decimals) : null,
            'change' => $instrument->change !== null ? $this->signed($instrument->change, $decimals) : null,
            'changePercent' => $instrument->change_percent !== null ? $this->signed($instrument->change_percent, 2).'%' : null,
            'direction' => match (true) {
                $move === null || round($move, 4) === 0.0 => 'flat',
                $move > 0 => 'up',
                default => 'down',
            },
            'quotedAt' => $instrument->quoted_at !== null ? CarbonImmutable::instance($instrument->quoted_at) : null,
        ];
    }

    /**
     * Admin: a new instrument, placed last.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): MarketInstrument
    {
        $data = $this->validated($input);

        /** @var MarketInstrument $instrument */
        $instrument = $this->instruments->create($data + ['position' => $this->instruments->nextPosition()]);
        ContentCache::flush();

        return $instrument;
    }

    /**
     * Admin edit. Changing the symbol drops the old quote until the next refresh.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function update(MarketInstrument $instrument, array $input): MarketInstrument
    {
        $data = $this->validated($input, $instrument);

        if ($data['symbol'] !== $instrument->symbol) {
            $data += ['price' => null, 'previous_close' => null, 'change' => null, 'change_percent' => null, 'currency' => null, 'market_open' => null, 'quoted_at' => null];
        }

        /** @var MarketInstrument $instrument */
        $instrument = $this->instruments->update($instrument, $data);
        ContentCache::flush();

        return $instrument;
    }

    public function delete(MarketInstrument $instrument): void
    {
        $this->instruments->delete($instrument);
        ContentCache::flush();
    }

    /**
     * New display order (drag and drop in the admin).
     *
     * @param  list<int|string>  $ids
     */
    public function reorder(array $ids): void
    {
        $this->instruments->savePositions(array_values(array_map('intval', $ids)));
        ContentCache::flush();
    }

    /**
     * Adds the default instruments (DEFAULTS) the site does not have yet.
     *
     * @return int how many were added
     */
    public function installDefaults(): int
    {
        $existing = $this->instruments->symbols();
        $added = 0;

        foreach (self::DEFAULTS as $symbol => $default) {
            if (in_array($symbol, $existing, true)) {
                continue;
            }

            $this->instruments->create([
                'symbol' => $symbol,
                'name' => $default['name'],
                'group' => $default['group'],
                'decimals' => $default['decimals'],
                'show_in_ticker' => $default['ticker'],
                'is_active' => true,
                'position' => $this->instruments->nextPosition(),
            ]);
            $added++;
        }

        if ($added > 0) {
            ContentCache::flush();
        }

        return $added;
    }

    /**
     * Fetches the latest quotes of the active instruments and saves them. When the provider
     * cannot be used (bad key, limit, down) the error is logged and the old prices stay.
     *
     * @return int how many instruments got a new quote
     */
    public function refresh(): int
    {
        $instruments = $this->instruments->activeInOrder();

        if ($instruments->isEmpty()) {
            return 0;
        }

        try {
            $quotes = $this->provider->quotes($instruments->pluck('symbol')->all());
        } catch (MarketDataException $e) {
            Log::warning('Markets: prices not refreshed for site '.tenant('id').': '.$e->getMessage());

            return 0;
        }

        $count = 0;

        foreach ($instruments as $instrument) {
            if (isset($quotes[$instrument->symbol])) {
                $this->instruments->saveQuote($instrument, $quotes[$instrument->symbol]);
                $count++;
            }
        }

        if ($count > 0) {
            ContentCache::flush();
        }

        return $count;
    }

    protected function signed(float $value, int $decimals): string
    {
        $formatted = number_format(abs($value), $decimals);

        return match (true) {
            (float) str_replace(',', '', $formatted) === 0.0 => $formatted,
            $value > 0 => '+'.$formatted,
            default => '-'.$formatted,
        };
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{symbol: string, name: string, group: MarketGroup, decimals: int, show_in_ticker: bool, is_active: bool}
     *
     * @throws ValidationException
     */
    protected function validated(array $input, ?MarketInstrument $current = null): array
    {
        $group = $input['group'] ?? '';
        $data = [
            'symbol' => Str::upper(trim((string) ($input['symbol'] ?? ''))),
            'name' => trim((string) ($input['name'] ?? '')),
            'group' => $group instanceof MarketGroup ? $group->value : (string) $group,
            'decimals' => $input['decimals'] ?? 2,
            'show_in_ticker' => (bool) ($input['show_in_ticker'] ?? true),
            'is_active' => (bool) ($input['is_active'] ?? true),
        ];

        Validator::make($data, [
            'symbol' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9.\/:\-^]+$/'],
            'name' => ['required', 'string', 'max:80'],
            'group' => ['required', Rule::enum(MarketGroup::class)],
            'decimals' => ['required', 'integer', 'min:0', 'max:8'],
        ], [
            'symbol.regex' => 'Use the provider\'s symbol, e.g. AAPL, EUR/USD or BTC/USD.',
        ])->validate();

        $other = $this->instruments->findBySymbol($data['symbol']);

        if ($other !== null && $other->id !== $current?->id) {
            throw ValidationException::withMessages(['symbol' => __('markets.errors.exists', ['symbol' => $data['symbol']])]);
        }

        $data['group'] = MarketGroup::from($data['group']);
        $data['decimals'] = (int) $data['decimals'];

        return $data;
    }
}
