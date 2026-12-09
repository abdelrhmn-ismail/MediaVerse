<?php

declare(strict_types=1);

namespace Modules\Media\Filament\Resources\Media\Tables;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Core\Support\SiteMedia;
use Modules\Media\Enums\MediaType;
use Modules\Media\Filament\Resources\Media\Actions\MediaDeleteAction;
use Modules\Media\Filament\Resources\Media\MediaResource;
use Modules\Media\Models\Media;
use Modules\Media\Services\MediaLibraryService;

/** The library as a grid of thumbnails, newest first. */
class MediaTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Stack::make([
                    ImageColumn::make('path')
                        ->label('')
                        ->disk(SiteMedia::diskName())
                        ->visibility('public')
                        ->state(fn (Media $record): ?string => $record->isImage() ? $record->path : null)
                        ->imageHeight('10rem')
                        ->extraImgAttributes(fn (Media $record): array => [
                            'alt' => (string) ($record->alt ?: $record->title),
                            'loading' => 'lazy',
                            'style' => 'width: 100%; height: 10rem; object-fit: cover; border-radius: 0.5rem;',
                        ]),
                    TextColumn::make('type')
                        ->state(fn (Media $record): string => $record->type()->name)
                        ->badge()
                        ->color('gray')
                        ->icon(fn (Media $record) => $record->type() === MediaType::Video ? Heroicon::OutlinedFilm : Heroicon::OutlinedDocument)
                        ->visible(fn (?Media $record): bool => $record === null || ! $record->isImage()),
                    TextColumn::make('title')
                        ->weight(FontWeight::Medium)
                        ->limit(48)
                        ->tooltip(fn (Media $record): string => $record->fileName())
                        ->searchable(['title', 'alt', 'caption', 'credit', 'path']),
                    TextColumn::make('summary')
                        ->state(fn (Media $record): string => $record->summary())
                        ->color('gray')
                        ->size('xs'),
                    TextColumn::make('created_at')
                        ->since()
                        ->color('gray')
                        ->size('xs')
                        ->sortable(),
                ])->space(2),
            ])
            ->contentGrid(['md' => 2, 'lg' => 3, 'xl' => 4])
            ->paginationPageOptions([12, 24, 48, 96])
            ->defaultPaginationPageOption(24)
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Media $record): string => MediaResource::getUrl('edit', ['record' => $record]))
            ->filters([
                SelectFilter::make('type')
                    ->options(MediaType::class)
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        MediaType::Image->value => $query->where('mime', 'like', 'image/%'),
                        MediaType::Video->value => $query->where('mime', 'like', 'video/%'),
                        MediaType::Other->value => $query->where('mime', 'not like', 'image/%')->where('mime', 'not like', 'video/%'),
                        default => $query,
                    }),
                SelectFilter::make('folder')
                    ->options(fn (): array => collect(app(MediaLibraryService::class)->folders())->mapWithKeys(fn (string $folder) => [$folder => ucfirst($folder)])->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where(fn (Builder $query) => $query->where('folder', $data['value'])->orWhere('folder', 'like', $data['value'].'/%'))
                        : $query),
            ])
            ->emptyStateHeading(__('media.media_table.no_media_yet'))
            ->emptyStateDescription(__('media.media_table.images_uploaded_anywhere_dashboard_appear_here'))
            ->emptyStateIcon(Heroicon::OutlinedPhoto)
            ->recordActions([
                TableActions::menu([
                    EditAction::make(),
                    Action::make('open')
                        ->label(__('media.media_table.open_file'))
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->color('gray')
                        ->url(fn (Media $record): ?string => $record->url())
                        ->openUrlInNewTab(),
                    MediaDeleteAction::configure(DeleteAction::make()),
                ]),
            ]);
    }
}
