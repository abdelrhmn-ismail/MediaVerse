<?php

declare(strict_types=1);

namespace Modules\Comments\Filament\Resources\Comments\Pages;

use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Modules\Comments\Enums\CommentStatus;
use Modules\Comments\Filament\Resources\Comments\CommentResource;
use Modules\Comments\Services\CommentService;

class ListComments extends ListRecords
{
    protected static string $resource = CommentResource::class;

    /** @var array{pending: int, approved: int, spam: int}|null */
    private ?array $counts = null;

    public function getTabs(): array
    {
        // Filament builds the tabs before it checks access, so the counts load lazily.
        $count = fn (string $status): int => ($this->counts ??= app(CommentService::class)->counts())[$status];

        $tabs = [];

        foreach (CommentStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->badge(fn (): int => $count($status->value))
                ->badgeColor($status->getColor())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tabs + ['all' => Tab::make('All')->label(__('comments.list_comments.all'))];
    }
}
