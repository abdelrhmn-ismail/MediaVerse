<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Resources\Redirects\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Seo\Filament\ActionErrors;
use Modules\Seo\Filament\Resources\Redirects\RedirectResource;
use Modules\Seo\Services\RedirectService;

class ListRedirects extends ListRecords
{
    protected static string $resource = RedirectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add redirect')
                ->using(fn (array $data, CreateAction $action) => ActionErrors::run($action, fn () => app(RedirectService::class)->create($data))),
        ];
    }
}
