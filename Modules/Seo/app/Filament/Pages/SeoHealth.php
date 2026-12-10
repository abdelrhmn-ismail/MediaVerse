<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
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
use Illuminate\Support\Str;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Articles\Models\Article;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Newsroom\Enums\SeoFixStatus;
use Modules\Newsroom\Filament\Pages\SeoFixes;
use Modules\Newsroom\Services\SeoFixService;
use Modules\Seo\Filament\ActionErrors;
use Modules\Seo\Filament\Widgets\SeoHealthStats;
use Modules\Seo\Services\SeoAnalyzer;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Every article of the selected site with its stored SEO score and failing checks, worst first.
 */
class SeoHealth extends Page implements HasTable
{
    use InteractsWithTable;
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'seo.seo_health';

    protected static ?string $slug = 'seo-health';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'SEO tools';

    protected static ?int $navigationSort = 10;

    protected function getHeaderWidgets(): array
    {
        return [SeoHealthStats::class];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        $morph = (new Article)->getMorphClass();

        return $table
            // Listing query (allowed for Filament tables): articles with their stored SEO score.
            ->query(fn (): Builder => Article::query()
                ->with('category.parent')
                ->leftJoin('seo_meta', fn ($join) => $join->on('seo_meta.seoable_id', '=', 'articles.id')->where('seo_meta.seoable_type', $morph))
                ->select('articles.*', 'seo_meta.seo_score', 'seo_meta.seo_issues', 'seo_meta.focus_keyword', 'seo_meta.meta_description'))
            ->defaultSort('seo_score')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->wrap()
                    ->description(fn (Article $record) => $record->category?->fullName()),
                TextColumn::make('seo_score')
                    ->label(__('seo.seo_health.score'))
                    ->badge()
                    ->sortable()
                    ->placeholder(__('seo.seo_health.not_scored'))
                    ->color(fn (?int $state) => match (true) {
                        $state === null => 'gray',
                        $state < 50 => 'danger',
                        $state < 80 => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('issue_count')
                    ->label(__('seo.seo_health.issues'))
                    ->state(fn (Article $record) => count($this->issues($record)))
                    ->alignCenter(),
                TextColumn::make('top_issues')
                    ->label(__('seo.seo_health.top_issues'))
                    ->state(fn (Article $record) => array_slice($this->issues($record), 0, 3))
                    ->listWithLineBreaks()
                    ->limitList(3)
                    ->formatStateUsing(fn (string $state) => Str::limit($state, 70))
                    ->color('gray')
                    ->size('sm'),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('word_count')->label(__('seo.seo_health.words'))->numeric()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('score')
                    ->label(__('seo.seo_health.score'))
                    ->options(['poor' => __('seo.seo_health.poor'), 'fair' => __('seo.seo_health.fair'), 'good' => __('seo.seo_health.good'), 'none' => __('seo.seo_health.not_scored')])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'poor' => $query->where('seo_meta.seo_score', '<', 50),
                        'fair' => $query->whereBetween('seo_meta.seo_score', [50, 79]),
                        'good' => $query->where('seo_meta.seo_score', '>=', 80),
                        'none' => $query->whereNull('seo_meta.seo_score'),
                        default => $query,
                    }),
                SelectFilter::make('issue')
                    ->label(__('seo.seo_health.issue'))
                    ->options([
                        'keyword' => __('seo.issues.keyword'),
                        'description' => __('seo.issues.description'),
                        'alt' => __('seo.issues.alt'),
                        'thin' => __('seo.issues.thin', ['words' => SeoAnalyzer::MIN_WORDS]),
                        'duplicate' => __('seo.issues.duplicate'),
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'keyword' => $query->whereNull('seo_meta.focus_keyword'),
                        'description' => $query->whereNull('seo_meta.meta_description')->where(fn ($q) => $q->whereNull('articles.excerpt')->orWhere('articles.excerpt', '')),
                        'alt' => $query->whereNotNull('articles.featured_image')->where(fn ($q) => $q->whereNull('articles.featured_image_alt')->orWhere('articles.featured_image_alt', '')),
                        'thin' => $query->where('articles.word_count', '<', SeoAnalyzer::MIN_WORDS),
                        'duplicate' => $query->whereIn('articles.title', fn ($sub) => $sub->select('title')->from('articles')->whereNull('deleted_at')->groupBy('title')->havingRaw('COUNT(*) > 1')),
                        default => $query,
                    }),
                SelectFilter::make('status')
                    ->options(ArticleStatus::class)
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null) ? $query->where('articles.status', $data['value']) : $query),
            ])
            ->recordActions([
                TableActions::menu([
                    Action::make('fix_ai')
                        ->label(__('seo.seo_health.fix_ai'))
                        ->icon(Heroicon::OutlinedSparkles)
                        ->visible(fn (): bool => (bool) auth()->user()?->canPublish())
                        ->requiresConfirmation()
                        ->modalDescription(__('seo.seo_health.fix_ai_help'))
                        ->action(function (Article $record, SeoFixService $service, Action $action): void {
                            set_time_limit(120);
                            $fix = ActionErrors::run($action, fn () => $service->fix(Article::query()->findOrFail($record->id), auth()->id()));

                            if ($fix !== null) {
                                Notification::make()
                                    ->title($fix->status === SeoFixStatus::Failed ? __('seo.seo_health.fix_ai_failed') : __('seo.seo_health.fix_ai_ready'))
                                    ->body($fix->error)
                                    ->color($fix->status->getColor())
                                    ->actions([Action::make('open')->label(__('seo.seo_health.fix_ai_open'))->url(SeoFixes::getUrl())])
                                    ->send();
                            }
                        }),
                    Action::make('fix')
                        ->label(__('seo.seo_health.fix'))
                        ->icon(Heroicon::OutlinedWrenchScrewdriver)
                        ->url(fn (Article $record) => ArticleResource::getUrl('edit', ['record' => $record])),
                ]),
            ])
            ->recordUrl(fn (Article $record) => ArticleResource::getUrl('edit', ['record' => $record]))
            ->emptyStateHeading(__('seo.seo_health.no_articles_yet'));
    }

    /** @return list<string> */
    protected function issues(Article $record): array
    {
        $issues = $record->getAttribute('seo_issues');

        return is_string($issues) ? (json_decode($issues, true) ?: []) : (array) ($issues ?? []);
    }
}
