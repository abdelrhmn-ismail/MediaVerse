<?php

declare(strict_types=1);

namespace Modules\Distribution\Filament\Resources\DistributionPosts\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Modules\Distribution\Filament\Pages\DistributionSettings;
use Modules\Distribution\Filament\Resources\DistributionPosts\DistributionPostResource;

class ListDistributionPosts extends ListRecords
{
    protected static string $resource = DistributionPostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('settings')
                ->label(__('distribution.list_posts.settings'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->url(fn (): string => DistributionSettings::getUrl()),
        ];
    }
}
