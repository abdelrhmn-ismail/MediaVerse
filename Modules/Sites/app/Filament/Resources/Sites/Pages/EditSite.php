<?php

declare(strict_types=1);

namespace Modules\Sites\Filament\Resources\Sites\Pages;

use App\Models\Tenant;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Modules\Sites\Filament\Resources\Sites\SiteResource;
use Modules\Sites\Services\SiteService;

/**
 * @property Tenant $record
 */
class EditSite extends EditRecord
{
    protected static string $resource = SiteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open')
                ->label('Open site')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn () => $this->record->url())
                ->openUrlInNewTab()
                ->visible(fn () => $this->record->url() !== null),

            DeleteAction::make()
                ->using(fn (Tenant $record) => app(SiteService::class)->delete($record))
                ->modalDescription('This permanently deletes the site, its domains and its whole database. This cannot be undone.'),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['domains'] = $this->record->domains()->orderBy('id')->pluck('domain')->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Tenant $record */
        return app(SiteService::class)->update($record, $data);
    }
}
