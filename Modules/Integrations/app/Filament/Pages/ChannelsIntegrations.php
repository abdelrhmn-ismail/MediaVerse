<?php

declare(strict_types=1);

namespace Modules\Integrations\Filament\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Support\Icons\Heroicon;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Integrations\Channels\WebPushIntegration;

class ChannelsIntegrations extends IntegrationsPage
{
    protected static ?int $navigationSort = 8;

    public static function group(): IntegrationGroup
    {
        return IntegrationGroup::Channels;
    }

    /** Web push: "Generate keys" makes the platform's VAPID key pair. */
    protected function afterFields(string $key): array
    {
        if ($key !== 'web_push') {
            return [];
        }

        return [
            Actions::make([
                Action::make('generate_vapid_keys')
                    ->label(__('integrations.web_push_integration.generate'))
                    ->icon(Heroicon::OutlinedKey)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription(__('integrations.web_push_integration.generate_confirm'))
                    ->action(function (): void {
                        $this->service()->save('web_push', WebPushIntegration::newKeys(), auth()->id());
                        $this->service()->restartWorkers();
                        $this->fillForm();

                        Notification::make()->success()->title(__('integrations.web_push_integration.generated'))->send();
                    }),
            ]),
        ];
    }
}
