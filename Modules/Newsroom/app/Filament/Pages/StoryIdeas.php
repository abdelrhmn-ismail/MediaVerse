<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\DiscoveryService;
use Modules\Newsroom\Services\PlannerService;
use Modules\Newsroom\Services\WriterService;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * The trend radar of the selected site: the stories the newsroom found (news feeds, Google
 * Trends), best first, with how fast each one grows and how much people look it up. An editor
 * can write one now, add it to today's plan, skip it, or look for new stories.
 */
class StoryIdeas extends Page implements HasTable
{
    use InteractsWithTable;
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'newsroom.story_ideas';

    protected static ?string $slug = 'story-ideas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 14;

    protected static function editorsOnly(): bool
    {
        return true;
    }

    public function getSubheading(): string
    {
        return __('newsroom.story_ideas.found_every_30_minutes_site_s');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('discover')
                ->label(__('newsroom.story_ideas.look_stories_now'))
                ->icon(Heroicon::OutlinedMagnifyingGlass)
                ->action(function (DiscoveryService $discovery): void {
                    set_time_limit(300);
                    $r = $discovery->discover();

                    Notification::make()
                        ->success()
                        ->title(__('newsroom.story_ideas.found_new', ['count' => $r['new']]))
                        ->body(__('newsroom.story_ideas.found_summary', ['items' => $r['items'], 'stories' => $r['stories'], 'updated' => $r['updated'], 'covered' => $r['covered'], 'off_topic' => $r['off_topic']]).($r['rated'] ? '' : ' '.__('newsroom.story_ideas.not_rated')))
                        ->send();
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Story::query()->whereNotNull('signals')->with('article'))
            ->columns([
                TextColumn::make('title')
                    ->label(__('newsroom.story_ideas.story'))
                    ->wrap()
                    ->searchable()
                    ->icon(fn (Story $story): ?Heroicon => $story->rising_at !== null ? Heroicon::OutlinedArrowTrendingUp : null)
                    ->iconColor('danger')
                    ->tooltip(fn (Story $story): ?string => $story->rising_at !== null ? __('newsroom.story_ideas.rising_since', ['time' => $story->rising_at->diffForHumans()]) : null)
                    ->description(fn (Story $story): string => $this->details($story)),
                TextColumn::make('score')
                    ->badge()
                    ->color(fn (int $state): string => $state >= 60 ? 'success' : ($state >= 40 ? 'warning' : 'gray'))
                    ->sortable(),
                TextColumn::make('source_count')->label(__('newsroom.story_ideas.outlets'))->numeric()->sortable()->alignEnd(),
                TextColumn::make('growth')
                    ->label(__('newsroom.story_ideas.growth'))
                    ->tooltip(__('newsroom.story_ideas.growth_help'))
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? '+'.$state : '—')
                    ->badge()
                    ->color(fn (int $state): string => $state >= 3 ? 'danger' : ($state > 0 ? 'warning' : 'gray'))
                    ->sortable()->alignEnd(),
                TextColumn::make('interest')
                    ->label(__('newsroom.story_ideas.interest'))
                    ->tooltip(__('newsroom.story_ideas.interest_help'))
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? Number::abbreviate($state) : '—')
                    ->sortable()->alignEnd(),
                TextColumn::make('search_volume')
                    ->label(__('newsroom.story_ideas.searches'))
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? Number::abbreviate($state).'+' : '—')
                    ->sortable()->alignEnd(),
                TextColumn::make('niche_fit')
                    ->label(__('newsroom.story_ideas.fit'))
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : "{$state}/10")
                    ->sortable()->alignEnd(),
                TextColumn::make('source_published_at')->label(__('newsroom.story_ideas.latest_item'))->since()->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->description(fn (Story $story): ?string => $story->status === StoryStatus::Skipped || $story->status === StoryStatus::Failed ? $story->error : null),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(StoryStatus::class)
                    ->default(StoryStatus::New->value),
                TernaryFilter::make('rising')
                    ->label(__('newsroom.story_ideas.rising'))
                    ->nullable()
                    ->attribute('rising_at'),
            ])
            ->recordActions([
                Action::make('sources')
                    ->label(__('newsroom.story_ideas.items'))
                    ->icon(Heroicon::OutlinedNewspaper)
                    ->color('gray')
                    ->modalHeading(fn (Story $story): string => $story->title)
                    ->modalContent(fn (Story $story): HtmlString => $this->signalsHtml($story))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('newsroom.story_ideas.close')),
                Action::make('write')
                    ->label(__('newsroom.story_ideas.write_now'))
                    ->icon(Heroicon::OutlinedSparkles)
                    ->visible(fn (Story $story): bool => in_array($story->status, [StoryStatus::New, StoryStatus::Planned, StoryStatus::Failed, StoryStatus::Skipped], true))
                    ->schema([
                        Select::make('type')
                            ->label(__('newsroom.story_ideas.article_type'))
                            ->options(collect(ArticleType::cases())->mapWithKeys(fn (ArticleType $type): array => [$type->value => $type->getLabel().' — '.$type->purpose()])->all())
                            ->default(ArticleType::News->value)
                            ->required()->native(false),
                    ])
                    ->modalDescription(__('newsroom.story_ideas.ai_reads_story_s_articles_writes'))
                    ->modalSubmitActionLabel(__('newsroom.story_ideas.write_article'))
                    ->action(function (Story $story, array $data, WriterService $writer): void {
                        set_time_limit(600);
                        $result = $writer->writeStory($story, ArticleType::from((string) $data['type']), auth()->id());
                        $article = $result['article'];

                        Notification::make()
                            ->status($article ? ($result['held'] ? 'warning' : 'success') : 'danger')
                            ->title($article ? ($result['held'] ? __('newsroom.common.held') : __('newsroom.common.saved_as', ['status' => $article->status->getLabel()])) : __('newsroom.common.not_written'))
                            ->body($article
                                ? $article->title.' · '.__('newsroom.common.words', ['count' => number_format($result['words'])]).($result['problems'] !== [] ? ' · '.__('newsroom.common.to_check', ['count' => count($result['problems'])]) : '')
                                : $result['error'])
                            ->actions($article ? [Action::make('open')->label(__('newsroom.story_ideas.open_draft'))->url(ArticleResource::getUrl('edit', ['record' => $article]))] : [])
                            ->persistent()
                            ->send();
                    }),
                Action::make('plan')
                    ->label(__('newsroom.story_ideas.add_to_plan'))
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->color('gray')
                    ->visible(fn (Story $story): bool => in_array($story->status, [StoryStatus::New, StoryStatus::Skipped, StoryStatus::Failed], true))
                    ->action(function (Story $story, PlannerService $planner): void {
                        $story = $planner->add($story);

                        Notification::make()->success()->title(__('newsroom.story_ideas.added_to_plan', ['time' => $story->publish_at?->format('H:i') ?? '—']))->send();
                    }),
                Action::make('open')
                    ->label(__('newsroom.story_ideas.article'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->visible(fn (Story $story): bool => $story->article !== null)
                    ->url(fn (Story $story): string => ArticleResource::getUrl('edit', ['record' => $story->article])),
                Action::make('skip')
                    ->label(__('newsroom.story_ideas.skip'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('gray')
                    ->visible(fn (Story $story): bool => $story->status === StoryStatus::New)
                    ->action(fn (Story $story, DiscoveryService $discovery) => $discovery->skip($story)),
                Action::make('restore')
                    ->label(__('newsroom.story_ideas.bring_back'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('gray')
                    ->visible(fn (Story $story): bool => $story->status === StoryStatus::Skipped)
                    ->action(fn (Story $story, DiscoveryService $discovery) => $discovery->restore($story)),
            ])
            ->defaultSort('score', 'desc')
            ->emptyStateHeading(__('newsroom.story_ideas.no_stories_found_yet'))
            ->emptyStateDescription(__('newsroom.story_ideas.press_look_stories_now_turn_newsroom'))
            ->paginated([25, 50, 100]);
    }

    protected function details(Story $story): string
    {
        $signals = (array) $story->signals;
        $sites = array_values(array_unique(array_filter(array_column($signals, 'site'))));
        $trend = in_array('trends', array_column($signals, 'kind'), true) ? 'Google Trends · ' : '';

        return $trend.__('newsroom.story_ideas.items_from', ['count' => count($signals), 'sites' => implode(', ', array_slice($sites, 0, 4)).(count($sites) > 4 ? ' +'.(count($sites) - 4) : '')]);
    }

    protected function signalsHtml(Story $story): HtmlString
    {
        $rows = '';

        foreach ((array) $story->signals as $signal) {
            $when = ! empty($signal['time']) ? \Illuminate\Support\Carbon::parse($signal['time'])->diffForHumans() : '';
            $kind = ($signal['kind'] ?? '') === 'trends' ? ' · Google Trends' : '';

            $rows .= '<li style="margin-bottom:8px"><a href="'.e((string) $signal['url']).'" target="_blank" rel="noopener" style="text-decoration:underline">'.e((string) $signal['title']).'</a>'
                .'<br><span style="color:#6b7280;font-size:13px">'.e((string) ($signal['site'] ?? '')).$kind.($when !== '' ? ' · '.e($when) : '').'</span></li>';
        }

        return new HtmlString('<ul style="list-style:none;padding:0">'.$rows.'</ul>');
    }
}
