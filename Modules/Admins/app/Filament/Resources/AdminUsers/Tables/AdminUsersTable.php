<?php

declare(strict_types=1);

namespace Modules\Admins\Filament\Resources\AdminUsers\Tables;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Admins\Services\AdminUserService;
use Modules\Core\Filament\Tables\TableActions;

class AdminUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->searchable(),

                TextColumn::make('role')
                    ->badge()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('name')
            ->recordActions([
                TableActions::menu([
                    EditAction::make(),
                    DeleteAction::make()
                        ->using(fn (User $record) => app(AdminUserService::class)->delete($record, auth()->user())),
                ]),
            ]);
    }
}
