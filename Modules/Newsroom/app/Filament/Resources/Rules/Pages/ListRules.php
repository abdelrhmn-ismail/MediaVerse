<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Resources\Rules\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Newsroom\Filament\Resources\Rules\RuleResource;
use Modules\Newsroom\Services\RuleService;
use Modules\Seo\Filament\ActionErrors;

class ListRules extends ListRecords
{
    protected static string $resource = RuleResource::class;

    public function getSubheading(): ?string
    {
        return __('newsroom.list_rules.help');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('newsroom.list_rules.add'))
                ->using(fn (array $data, CreateAction $action) => ActionErrors::run($action, fn () => app(RuleService::class)->create($data))),
        ];
    }
}
