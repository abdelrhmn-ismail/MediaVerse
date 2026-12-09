<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Markets;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\HtmlString;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Support\Integration;
use Modules\Integrations\Support\TestResult;

/**
 * Where market prices come from (config/markets.php): made-up demo prices or Twelve Data.
 */
class TwelveDataIntegration extends Integration
{
    public function key(): string
    {
        return 'markets';
    }

    public function label(): string
    {
        return 'Prices';
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::MarketData;
    }

    public function description(): string
    {
        return 'Used by the markets ticker and pages of the sites that turn markets on. Showing real prices to the public needs a plan licensed for display (see docs/DEPLOYMENT.md). The test fetches one quote.';
    }

    public function defaults(): array
    {
        return ['provider' => 'demo', 'api_key' => null, 'refresh_minutes' => 15];
    }

    public function secrets(): array
    {
        return ['api_key'];
    }

    public function fields(array $saved): array
    {
        return [
            Select::make('provider')
                ->label('Prices from')
                ->options(['demo' => 'Demo (made-up prices, labelled "Demo prices")', 'twelvedata' => 'Twelve Data'])
                ->required()->native(false)->live(),
            $this->secret('api_key', 'Twelve Data API key', $saved)
                ->visible(fn (Get $get): bool => $get('provider') === 'twelvedata')
                ->helperText(new HtmlString('From <a href="https://twelvedata.com/account/api-keys" target="_blank" rel="noopener" style="text-decoration:underline">twelvedata.com/account/api-keys</a>.')),
            TextInput::make('refresh_minutes')
                ->label('Refresh every (minutes)')
                ->numeric()->minValue(1)->maxValue(59)->required(),
        ];
    }

    public function toConfig(array $values): array
    {
        return [
            'markets.provider' => ($values['provider'] ?? 'demo') === 'twelvedata' && $this->isConfigured($values) ? 'twelvedata' : 'demo',
            'markets.twelvedata.key' => $values['api_key'] ?: null,
            'markets.refresh_minutes' => (int) ($values['refresh_minutes'] ?: 15),
        ];
    }

    public function isConfigured(array $values): bool
    {
        return self::filled($values['api_key'] ?? null);
    }

    public function isOff(array $values): bool
    {
        return ($values['provider'] ?? 'demo') !== 'twelvedata';
    }

    public function test(array $values): TestResult
    {
        $response = Http::timeout(15)->get(rtrim((string) config('markets.twelvedata.url', 'https://api.twelvedata.com'), '/').'/quote', [
            'symbol' => 'AAPL',
            'apikey' => $values['api_key'],
        ]);

        if (! $response->successful() || $response->json('status') === 'error') {
            return TestResult::fail('Twelve Data: '.($response->json('message') ?? 'answered '.$response->status()));
        }

        return TestResult::ok('AAPL: '.$response->json('close').' '.$response->json('currency').'.');
    }
}
