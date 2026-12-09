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
        return __('integrations.twelve_data_integration.name');
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::MarketData;
    }

    public function description(): string
    {
        return __('integrations.twelve_data_integration.description');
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
                ->label(__('integrations.twelve_data_integration.prices'))
                ->options(['demo' => __('integrations.twelve_data_integration.demo'), 'twelvedata' => 'Twelve Data'])
                ->required()->native(false)->live(),
            $this->secret('api_key', __('integrations.common.twelve_data_key'), $saved)
                ->visible(fn (Get $get): bool => $get('provider') === 'twelvedata')
                ->helperText(new HtmlString('From <a href="https://twelvedata.com/account/api-keys" target="_blank" rel="noopener" style="text-decoration:underline">twelvedata.com/account/api-keys</a>.')),
            TextInput::make('refresh_minutes')
                ->label(__('integrations.twelve_data_integration.refresh_every_minutes'))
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
            return TestResult::fail('Twelve Data: '.($response->json('message') ?? __('integrations.trend_sources_integration.answered_status', ['status' => $response->status()])));
        }

        return TestResult::ok('AAPL: '.$response->json('close').' '.$response->json('currency').'.');
    }
}
