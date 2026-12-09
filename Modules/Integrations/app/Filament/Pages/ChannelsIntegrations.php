<?php

declare(strict_types=1);

namespace Modules\Integrations\Filament\Pages;

use Modules\Integrations\Enums\IntegrationGroup;

class ChannelsIntegrations extends IntegrationsPage
{
    protected static ?int $navigationSort = 8;

    public static function group(): IntegrationGroup
    {
        return IntegrationGroup::Channels;
    }
}
