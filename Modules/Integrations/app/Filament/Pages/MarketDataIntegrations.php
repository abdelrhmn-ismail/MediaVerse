<?php

declare(strict_types=1);

namespace Modules\Integrations\Filament\Pages;

use Modules\Integrations\Enums\IntegrationGroup;

class MarketDataIntegrations extends IntegrationsPage
{
    protected static ?int $navigationSort = 6;

    public static function group(): IntegrationGroup
    {
        return IntegrationGroup::MarketData;
    }
}
