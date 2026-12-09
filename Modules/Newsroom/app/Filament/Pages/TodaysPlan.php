<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Pages;

use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\FollowUpService;
use Modules\Newsroom\Services\PlannerService;
use Modules\Newsroom\Services\WriterService;
use UnitEnum;

/**
 * Today's plan of the selected site: the stories the newsroom will write today, by publish time.
 * Editors change the type, angle, category or time, remove stories, or plan more now.
 */
class TodaysPlan extends Page implements HasTable
{
    use InteractsWithTable;
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'newsroom.todays_plan';

    protected static ?string $slug = 'todays-plan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 13;

    protected static function editorsOnly(): bool
    {
        return true;
    }

    public function getSubheading(): string
    {
        $t = app(PlannerService::class)->today();

        return __('newsroom.todays_plan.summary', ['total' => $t['total'], 'max' => $t['max'], 'waiting' => $t['waiting'], 'written' => $t['written'], 'due' => $t['due']])
            .($t['allowance'] !== null ? ' · '.__('newsroom.todays_plan.allowance', ['count' => $t['allowance']]) : '')
            .' · '.__('newsroom.todays_plan.writing_note');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('plan')
                ->label(__('newsroom.todays_plan.plan_next'))
                ->icon(Heroicon::OutlinedSparkles)
                ->action(fn (PlannerService $planner) => $this->notify($planner, false)),
            Action::make('planDay')
                ->label(__('newsroom.todays_plan.plan_day'))
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription(__('newsroom.todays_plan.plan_day_help'))
                ->action(fn (PlannerService $planner) => $this->notify($planner, true)),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Story::query()->with(['category.parent', 'article'])->where('status', '!=', StoryStatus::Skipped))
            ->columns([
                TextColumn::make('publish_at')->label(__('newsroom.todays_plan.time'))->time('H:i')->sortable(),
                TextColumn::make('title')
                    ->label(__('newsroom.todays_plan.story'))
                    ->wrap()
                    ->searchable()
                    ->description(fn (Story $story): ?string => isset($story->notes['update'])
                        ? __('newsroom.todays_plan.update_waiting', ['summary' => $story->notes['update']['summary'] ?? ''])
                        : $story->angle),
                TextColumn::make('type')->label(__('newsroom.todays_plan.type'))->badge(),
                TextColumn::make('category_id')
                    ->label(__('newsroom.todays_plan.category'))
                    ->formatStateUsing(fn (Story $story): string => $story->category?->fullName() ?? '—')
                    ->placeholder(__('newsroom.todays_plan.writer_picks')),
                TextColumn::make('score')->badge()->color(fn (int $state): string => $state >= 60 ? 'success' : ($state >= 40 ? 'warning' : 'gray'))->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->description(fn (Story $story): ?string => in_array($story->status, [StoryStatus::Held, StoryStatus::Failed], true) ? $story->error : null),
            ])
            ->filters([
                Filter::make('day')
                    ->schema([DatePicker::make('day')->label(__('newsroom.todays_plan.day'))->default(now()->toDateString())->native(false)])
                    // Stories with an update proposal stay in view whatever the day, until an editor handles them.
                    ->query(fn (Builder $query, array $data): Builder => $query->where(fn (Builder $q) => $q
                        ->whereDate('plan_date', $data['day'] ?? now()->toDateString())
                        ->orWhere(fn (Builder $q) => $q->where('status', StoryStatus::Done)->whereNotNull('notes->update'))))
                    ->indicateUsing(fn (array $data): ?string => filled($data['day'] ?? null) ? CarbonImmutable::parse($data['day'])->translatedFormat('j M Y') : null),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label(__('newsroom.todays_plan.change'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->visible(fn (Story $story): bool => $story->status === StoryStatus::Planned)
                    ->fillForm(fn (Story $story): array => [
                        'type' => $story->type?->value ?? ArticleType::News->value,
                        'category_id' => $story->category_id,
                        'angle' => $story->angle,
                        'keywords' => (array) ($story->keywords ?? []),
                        'publish_at' => $story->publish_at,
                    ])
                    ->schema([
                        Select::make('type')->label(__('newsroom.todays_plan.type'))->options(ArticleType::class)->required()->native(false),
                        Select::make('category_id')
                            ->label(__('newsroom.todays_plan.category'))
                            ->options(fn (PlannerService $planner): array => $planner->categoryOptions())
                            ->placeholder(__('newsroom.todays_plan.writer_picks'))
                            ->searchable(),
                        Textarea::make('angle')->label(__('newsroom.todays_plan.angle'))->helperText(__('newsroom.todays_plan.angle_help'))->rows(2)->maxLength(500),
                        TagsInput::make('keywords')->label(__('newsroom.todays_plan.keywords')),
                        DateTimePicker::make('publish_at')->label(__('newsroom.todays_plan.publish_at'))->seconds(false),
                    ])
                    ->action(fn (Story $story, array $data, PlannerService $planner) => $planner->update($story, $data)),
                Action::make('write')
                    ->label(__('newsroom.todays_plan.write_now'))
                    ->icon(Heroicon::OutlinedSparkles)
                    ->visible(fn (Story $story): bool => in_array($story->status, [StoryStatus::Planned, StoryStatus::Failed], true))
                    ->requiresConfirmation()
                    ->modalDescription(__('newsroom.todays_plan.write_now_help'))
                    ->action(function (Story $story, WriterService $writer): void {
                        set_time_limit(600);
                        $result = $writer->writeStory($story, null, auth()->id());
                        $article = $result['article'];

                        Notification::make()
                            ->status($article ? ($result['held'] ? 'warning' : 'success') : 'danger')
                            ->title($article ? $article->title : __('newsroom.common.not_written'))
                            ->body($article
                                ? ($result['held'] ? __('newsroom.common.held').' · ' : '').__('newsroom.common.words', ['count' => number_format($result['words'])]).($result['problems'] !== [] ? ' · '.__('newsroom.common.to_check', ['count' => count($result['problems'])]) : '')
                                : $result['error'])
                            ->actions($article ? [Action::make('openArticle')->label(__('newsroom.todays_plan.article'))->url(ArticleResource::getUrl('edit', ['record' => $article]))] : [])
                            ->persistent()
                            ->send();
                    }),
                Action::make('open')
                    ->label(__('newsroom.todays_plan.article'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->visible(fn (Story $story): bool => $story->article !== null)
                    ->url(fn (Story $story): string => ArticleResource::getUrl('edit', ['record' => $story->article])),
                Action::make('update')
                    ->label(__('newsroom.todays_plan.review_update'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->visible(fn (Story $story): bool => isset($story->notes['update']) && $story->article !== null)
                    ->modalHeading(fn (Story $story): string => $story->article?->title ?? $story->title)
                    ->modalContent(fn (Story $story): HtmlString => $this->updateHtml((array) $story->notes['update']))
                    ->modalSubmitActionLabel(__('newsroom.todays_plan.apply_update'))
                    ->extraModalFooterActions(fn (Action $action): array => [
                        $action->makeModalSubmitAction('dismissUpdate', ['dismiss' => true])
                            ->label(__('newsroom.todays_plan.dismiss_update'))
                            ->color('gray'),
                    ])
                    ->action(function (Story $story, array $arguments, FollowUpService $followUps): void {
                        if ($arguments['dismiss'] ?? false) {
                            $followUps->dismiss($story);
                            Notification::make()->title(__('newsroom.todays_plan.update_dismissed'))->send();

                            return;
                        }

                        $followUps->apply($story, auth()->id());
                        Notification::make()->success()->title(__('newsroom.todays_plan.update_applied'))->send();
                    }),
                Action::make('remove')
                    ->label(__('newsroom.todays_plan.remove'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription(__('newsroom.todays_plan.remove_help'))
                    ->visible(fn (Story $story): bool => $story->status === StoryStatus::Planned)
                    ->action(fn (Story $story, PlannerService $planner) => $planner->remove($story)),
            ])
            ->defaultSort('publish_at')
            ->emptyStateHeading(__('newsroom.todays_plan.empty'))
            ->emptyStateDescription(__('newsroom.todays_plan.empty_help'))
            ->paginated([25, 50]);
    }

    /** @param  array<string, mixed>  $update */
    protected function updateHtml(array $update): HtmlString
    {
        $outdated = (array) ($update['outdated'] ?? []);
        $sources = (array) ($update['sources'] ?? []);

        return new HtmlString(
            '<p style="font-weight:600">'.e((string) ($update['summary'] ?? '')).'</p>'
            .'<div class="prose dark:prose-invert" style="margin-top:8px;max-width:none">'.(string) ($update['html'] ?? '').'</div>'
            .($outdated !== [] ? '<p style="margin-top:12px;color:#d97706;font-weight:600">'.e(__('newsroom.todays_plan.outdated')).'</p><ul style="list-style:disc;padding-inline-start:20px">'
                .implode('', array_map(static fn (string $o): string => '<li>'.e($o).'</li>', $outdated)).'</ul>' : '')
            .($sources !== [] ? '<p style="margin-top:12px;color:#6b7280">'.e(__('newsroom.todays_plan.update_sources', ['sites' => implode(', ', array_unique(array_column($sources, 'site')))])).'</p>' : '')
        );
    }

    protected function notify(PlannerService $planner, bool $wholeDay): void
    {
        set_time_limit(300);
        $r = $planner->plan($wholeDay);

        Notification::make()
            ->status($r['planned'] > 0 ? 'success' : 'warning')
            ->title(trans_choice('newsroom.todays_plan.planned', $r['planned'], ['count' => $r['planned']]))
            ->body(collect([
                $r['planned'] > 0 ? __($r['by_ai'] ? 'newsroom.todays_plan.by_ai' : 'newsroom.todays_plan.by_score') : null,
                $r['new_categories'] !== [] ? __('newsroom.todays_plan.new_categories', ['names' => implode(', ', $r['new_categories'])]) : null,
                $r['reason'] !== null ? __('newsroom.todays_plan.reason.'.$r['reason']) : null,
            ])->filter()->implode(' '))
            ->send();
    }
}
