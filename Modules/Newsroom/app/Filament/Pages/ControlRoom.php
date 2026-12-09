<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;
use Modules\Newsroom\Models\Run;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\ControlRoomService;
use UnitEnum;

/**
 * The newsroom's control room for the selected site: today's pipeline in numbers, today's stories
 * with the timeline of every AI call, AI articles against human ones, and the site's kill switch.
 */
class ControlRoom extends Page implements HasTable
{
    use InteractsWithTable;
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'newsroom.control_room';

    protected static ?string $slug = 'control-room';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 11;

    protected string $view = 'newsroom::filament.control-room';

    protected static function editorsOnly(): bool
    {
        return true;
    }

    protected function getViewData(): array
    {
        $room = app(ControlRoomService::class);

        return [
            'pipeline' => $room->pipeline(),
            'compare' => $room->aiVsHuman(),
            'enabled' => $room->isEnabled(),
            'pausedEverywhere' => $room->pausedEverywhere(),
        ];
    }

    protected function getHeaderActions(): array
    {
        $room = app(ControlRoomService::class);

        return [
            Action::make('pause')
                ->label(__('newsroom.control_room.pause'))
                ->icon(Heroicon::OutlinedPause)
                ->color('danger')
                ->visible(fn (): bool => $room->isEnabled())
                ->requiresConfirmation()
                ->modalDescription(__('newsroom.control_room.pause_help'))
                ->action(function () use ($room): void {
                    $room->setEnabled(false);
                    Notification::make()->warning()->title(__('newsroom.control_room.paused'))->send();
                }),
            Action::make('resume')
                ->label(__('newsroom.control_room.resume'))
                ->icon(Heroicon::OutlinedPlay)
                ->color('success')
                ->visible(fn (): bool => ! $room->isEnabled() && ! $room->pausedEverywhere())
                ->requiresConfirmation()
                ->action(function () use ($room): void {
                    $room->setEnabled(true);
                    Notification::make()->success()->title(__('newsroom.control_room.resumed'))->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            // Listing query (allowed for Filament tables): today's stories of the plan, by time.
            ->query(fn (): Builder => Story::query()->with('article')->whereDate('plan_date', today()))
            ->defaultSort('publish_at')
            ->poll('30s')
            ->columns([
                TextColumn::make('publish_at')->label(__('newsroom.control_room.time'))->time('H:i')->sortable(),
                TextColumn::make('title')
                    ->label(__('newsroom.control_room.story'))
                    ->wrap()
                    ->description(fn (Story $record): ?string => $record->article?->title !== null && $record->article->title !== $record->title ? $record->article->title : null),
                TextColumn::make('lane')
                    ->label(__('newsroom.control_room.lane'))
                    ->formatStateUsing(fn (?string $state): string => __('newsroom.control_room.lanes.'.($state ?: 'plan')))
                    ->default('plan')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('status')->label(__('newsroom.control_room.stage'))->badge(),
                TextColumn::make('article.status')->label(__('newsroom.control_room.article'))->badge()->placeholder('—'),
                TextColumn::make('confidence')->label(__('newsroom.control_room.confidence'))->suffix('%')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('timeline')
                    ->label(__('newsroom.control_room.timeline'))
                    ->icon(Heroicon::OutlinedClock)
                    ->color('gray')
                    ->modalHeading(fn (Story $record): string => $record->title)
                    ->modalSubmitAction(false)
                    ->modalContent(fn (Story $record): HtmlString => $this->timelineHtml($record)),
                Action::make('open')
                    ->label(__('newsroom.control_room.open'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->visible(fn (Story $record): bool => $record->article !== null)
                    ->url(fn (Story $record): ?string => $record->article !== null ? ArticleResource::getUrl('edit', ['record' => $record->article]) : null),
            ])
            ->emptyStateHeading(__('newsroom.control_room.empty'))
            ->emptyStateDescription(__('newsroom.control_room.empty_help'));
    }

    protected function timelineHtml(Story $story): HtmlString
    {
        $runs = app(ControlRoomService::class)->timeline($story->id);

        if ($runs->isEmpty()) {
            return new HtmlString('<p style="opacity:.7">'.e(__('newsroom.control_room.no_runs')).'</p>');
        }

        $rows = $runs->map(fn (Run $run): string => '<tr>'
            .'<td style="padding:.25rem .5rem;white-space:nowrap">'.e($run->created_at?->format('H:i:s') ?? '').'</td>'
            .'<td style="padding:.25rem .5rem">'.e(__('newsroom.control_room.stages.'.$run->stage) === 'newsroom.control_room.stages.'.$run->stage ? $run->stage : __('newsroom.control_room.stages.'.$run->stage)).'</td>'
            .'<td style="padding:.25rem .5rem">'.e(trim(($run->provider ?? '').' '.($run->model ?? ''))).'</td>'
            .'<td style="padding:.25rem .5rem;text-align:end;font-variant-numeric:tabular-nums">'.number_format($run->prompt_tokens + $run->completion_tokens).'</td>'
            .'<td style="padding:.25rem .5rem;text-align:end;font-variant-numeric:tabular-nums">'.number_format($run->duration_ms / 1000, 1).'s</td>'
            .'<td style="padding:.25rem .5rem;color:'.($run->status === 'ok' ? '#16a34a' : '#dc2626').'">'.e($run->status === 'ok' ? __('newsroom.control_room.ok') : ($run->error ? mb_strimwidth($run->error, 0, 80, '…') : __('newsroom.control_room.failed'))).'</td>'
            .'</tr>')->implode('');

        return new HtmlString('<table style="width:100%;font-size:.85rem"><thead><tr style="text-align:start;opacity:.65">'
            .'<th style="padding:.25rem .5rem;text-align:start">'.e(__('newsroom.control_room.time')).'</th>'
            .'<th style="padding:.25rem .5rem;text-align:start">'.e(__('newsroom.control_room.step')).'</th>'
            .'<th style="padding:.25rem .5rem;text-align:start">'.e(__('newsroom.control_room.model')).'</th>'
            .'<th style="padding:.25rem .5rem;text-align:end">'.e(__('newsroom.control_room.tokens')).'</th>'
            .'<th style="padding:.25rem .5rem;text-align:end">'.e(__('newsroom.control_room.duration')).'</th>'
            .'<th style="padding:.25rem .5rem;text-align:start"></th>'
            .'</tr></thead><tbody>'.$rows.'</tbody></table>');
    }
}
