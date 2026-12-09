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
use Modules\Newsroom\Services\WriterService;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * The stories the newsroom found for the selected site (news feeds + Google Trends), best first.
 * An editor can write one now, skip it, or look for new stories.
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
        return 'Found every 30 minutes in the site\'s news feeds and Google Trends (when the newsroom is on). Items about the same story are grouped; stories the site already covered or that do not fit it are skipped. Score: fresh (30) + outlets covering it (25) + search volume (25) + fit with the site (20).';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('discover')
                ->label('Look for stories now')
                ->icon(Heroicon::OutlinedMagnifyingGlass)
                ->action(function (DiscoveryService $discovery): void {
                    set_time_limit(300);
                    $r = $discovery->discover();

                    Notification::make()
                        ->success()
                        ->title("{$r['new']} new stories")
                        ->body("{$r['items']} items in {$r['stories']} stories: {$r['updated']} updated, {$r['covered']} already covered, {$r['off_topic']} off-topic.".($r['rated'] ? '' : ' Not rated by AI (no provider answered).'))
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
                    ->label('Story')
                    ->wrap()
                    ->searchable()
                    ->description(fn (Story $story): string => $this->details($story)),
                TextColumn::make('score')
                    ->badge()
                    ->color(fn (int $state): string => $state >= 60 ? 'success' : ($state >= 40 ? 'warning' : 'gray'))
                    ->sortable(),
                TextColumn::make('source_count')->label('Outlets')->numeric()->sortable()->alignEnd(),
                TextColumn::make('search_volume')
                    ->label('Searches')
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? Number::abbreviate($state).'+' : '—')
                    ->sortable()->alignEnd(),
                TextColumn::make('niche_fit')
                    ->label('Fit')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : "{$state}/10")
                    ->sortable()->alignEnd(),
                TextColumn::make('source_published_at')->label('Latest item')->since()->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->description(fn (Story $story): ?string => $story->status === StoryStatus::Skipped || $story->status === StoryStatus::Failed ? $story->error : null),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(StoryStatus::class)
                    ->default(StoryStatus::New->value),
            ])
            ->recordActions([
                Action::make('sources')
                    ->label('Items')
                    ->icon(Heroicon::OutlinedNewspaper)
                    ->color('gray')
                    ->modalHeading(fn (Story $story): string => $story->title)
                    ->modalContent(fn (Story $story): HtmlString => $this->signalsHtml($story))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
                Action::make('write')
                    ->label('Write now')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->visible(fn (Story $story): bool => in_array($story->status, [StoryStatus::New, StoryStatus::Planned, StoryStatus::Failed, StoryStatus::Skipped], true))
                    ->schema([
                        Select::make('type')
                            ->label('Article type')
                            ->options(collect(ArticleType::cases())->mapWithKeys(fn (ArticleType $type): array => [$type->value => $type->getLabel().' — '.$type->purpose()])->all())
                            ->default(ArticleType::News->value)
                            ->required()->native(false),
                    ])
                    ->modalDescription('The AI reads this story\'s articles, writes, checks the facts and saves a draft for you to review. It takes one to three minutes.')
                    ->modalSubmitActionLabel('Write the article')
                    ->action(function (Story $story, array $data, WriterService $writer): void {
                        set_time_limit(600);
                        $result = $writer->writeStory($story, ArticleType::from((string) $data['type']), auth()->id());
                        $article = $result['article'];

                        Notification::make()
                            ->status($article ? 'success' : 'danger')
                            ->title($article ? 'Draft saved' : 'The article could not be written')
                            ->body($article
                                ? $article->title.' · '.number_format($result['words']).' words'.($result['problems'] !== [] ? ' · '.count($result['problems']).' things to check' : '')
                                : $result['error'])
                            ->actions($article ? [Action::make('open')->label('Open the draft')->url(ArticleResource::getUrl('edit', ['record' => $article]))] : [])
                            ->persistent()
                            ->send();
                    }),
                Action::make('open')
                    ->label('Article')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->visible(fn (Story $story): bool => $story->article !== null)
                    ->url(fn (Story $story): string => ArticleResource::getUrl('edit', ['record' => $story->article])),
                Action::make('skip')
                    ->label('Skip')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('gray')
                    ->visible(fn (Story $story): bool => $story->status === StoryStatus::New)
                    ->action(fn (Story $story, DiscoveryService $discovery) => $discovery->skip($story)),
                Action::make('restore')
                    ->label('Bring back')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('gray')
                    ->visible(fn (Story $story): bool => $story->status === StoryStatus::Skipped)
                    ->action(fn (Story $story, DiscoveryService $discovery) => $discovery->restore($story)),
            ])
            ->defaultSort('score', 'desc')
            ->emptyStateHeading('No stories found yet')
            ->emptyStateDescription('Press "Look for stories now", or turn the newsroom on in Settings › Newsroom so it looks every 30 minutes.')
            ->paginated([25, 50, 100]);
    }

    protected function details(Story $story): string
    {
        $signals = (array) $story->signals;
        $sites = array_values(array_unique(array_filter(array_column($signals, 'site'))));
        $trend = in_array('trends', array_column($signals, 'kind'), true) ? 'Google Trends · ' : '';

        return $trend.count($signals).' items: '.implode(', ', array_slice($sites, 0, 4)).(count($sites) > 4 ? ' +'.(count($sites) - 4) : '');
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
