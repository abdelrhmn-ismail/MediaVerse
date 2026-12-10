<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;
use Modules\Newsroom\Enums\RefreshStatus;
use Modules\Newsroom\Filament\Pages\Refreshes;
use Modules\Newsroom\Services\HeadlineService;
use Modules\Newsroom\Services\OpportunityService;
use Modules\Seo\Filament\ActionErrors;
use Modules\Seo\Services\SearchConsoleReportService;
use Modules\Seo\Services\SearchConsoleService;
use Throwable;
use UnitEnum;

/**
 * Google Search Console of the selected site: clicks and impressions, the queries where an
 * article is close to page one, articles losing clicks, and articles Google has not indexed.
 * The AI suggests a better search title from an article's real queries, writes a section for a
 * search an article is close to page one for, and plans articles for searches without a good page.
 */
class SearchConsole extends Page
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'seo.search_console';

    protected static ?string $slug = 'search-console';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'SEO tools';

    protected static ?int $navigationSort = 5;

    protected string $view = 'seo::filament.search-console';

    protected static function editorsOnly(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['report' => app(SearchConsoleReportService::class)->report()];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync')
                ->label(__('seo.search_console.sync_now'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->visible(fn (SearchConsoleService $console): bool => $console->isConfigured())
                ->action(function (SearchConsoleService $console): void {
                    set_time_limit(300);

                    try {
                        $r = $console->sync();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title(__('seo.search_console.sync_failed'))->body($e->getMessage())->persistent()->send();

                        return;
                    }

                    Notification::make()->success()->title(__('seo.search_console.synced', ['pages' => $r['pages'], 'queries' => $r['queries'], 'inspected' => $r['inspected']]))->send();
                }),
        ];
    }

    /** "Suggest a better title" for the article at a path (from its real search queries). */
    public function suggestAction(): Action
    {
        return Action::make('suggest')
            ->label(__('seo.search_console.suggest'))
            ->icon(Heroicon::OutlinedSparkles)
            ->size('sm')
            ->link()
            ->modalHeading(fn (array $arguments, SearchConsoleReportService $report): string => $report->articleAt((string) ($arguments['path'] ?? ''))?->title ?? '')
            ->fillForm(function (array $arguments, SearchConsoleReportService $report, HeadlineService $headlines): array {
                set_time_limit(120);
                $article = $report->articleAt((string) ($arguments['path'] ?? ''));

                if ($article === null) {
                    return [];
                }

                try {
                    return $headlines->suggest($article, $report->queriesFor($article->url()));
                } catch (Throwable $e) {
                    return ['reason' => $e->getMessage()];
                }
            })
            ->schema([
                Textarea::make('reason')->label(__('seo.search_console.why'))->rows(2)->disabled()->dehydrated(false),
                TextInput::make('meta_title')->label(__('seo.search_console.seo_title'))->required()->maxLength(70),
                Textarea::make('meta_description')->label(__('seo.search_console.description'))->required()->rows(3)->maxLength(170),
            ])
            ->modalSubmitActionLabel(__('seo.search_console.apply'))
            ->action(function (array $arguments, array $data, SearchConsoleReportService $report, HeadlineService $headlines): void {
                $article = $report->articleAt((string) ($arguments['path'] ?? ''));

                if ($article === null) {
                    return;
                }

                $headlines->apply($article, (string) $data['meta_title'], (string) $data['meta_description'], auth()->id());
                Notification::make()->success()->title(__('seo.search_console.applied'))->send();
            });
    }

    /** "Add section": the AI writes a section that answers the search (reviewed in Content › Refreshes). */
    public function sectionAction(): Action
    {
        return Action::make('section')
            ->label(__('seo.search_console.add_section'))
            ->icon(Heroicon::OutlinedPlusCircle)
            ->size('sm')
            ->link()
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => __('seo.search_console.add_section_for', ['query' => (string) ($arguments['query'] ?? '')]))
            ->modalDescription(__('seo.search_console.add_section_help'))
            ->action(function (array $arguments, SearchConsoleReportService $report, OpportunityService $opportunities): void {
                set_time_limit(300);
                $article = $report->articleAt((string) ($arguments['path'] ?? ''));

                if ($article === null) {
                    return;
                }

                $refresh = $opportunities->addSection($article, (string) $arguments['query'], (float) ($arguments['position'] ?? 0), (int) ($arguments['impressions'] ?? 0), auth()->id());

                Notification::make()
                    ->title($refresh->status === RefreshStatus::Pending ? __('seo.search_console.section_waiting') : $refresh->status->getLabel())
                    ->body($refresh->error)
                    ->color($refresh->status->getColor())
                    ->actions($refresh->status === RefreshStatus::Pending ? [Action::make('open')->label(__('seo.search_console.open_refreshes'))->url(Refreshes::getUrl())] : [])
                    ->send();
            });
    }

    /** "Write it": the search goes to today's plan as an explainer or a guide. */
    public function writeAction(): Action
    {
        return Action::make('write')
            ->label(__('seo.search_console.write_it'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->size('sm')
            ->link()
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => (string) ($arguments['query'] ?? ''))
            ->modalDescription(__('seo.search_console.write_it_help'))
            ->action(function (array $arguments, OpportunityService $opportunities, Action $action): void {
                $story = ActionErrors::run($action, fn () => $opportunities->planArticle((string) ($arguments['query'] ?? ''), (int) ($arguments['impressions'] ?? 0)));

                if ($story !== null) {
                    Notification::make()->success()->title(__('seo.search_console.planned', ['time' => $story->publish_at?->format('H:i')]))->send();
                }
            });
    }
}
