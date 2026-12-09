<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Authors\Models\Author;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Support\SiteMedia;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Per author: articles published in the period and the views those articles got.
 */
class AuthorPerformance extends Page implements HasTable
{
    use InteractsWithTable;
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'articles.author_performance';

    protected static ?string $slug = 'analytics/authors';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Analytics';

    protected static ?int $navigationSort = 5;

    protected const PERIODS = ['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', '365' => 'Last 12 months'];

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->authorsQuery())
            ->columns([
                ImageColumn::make('avatar')->label('')->disk(SiteMedia::diskName())->circular()->imageSize(32),
                TextColumn::make('name')->searchable()->sortable()->description(fn (Author $author) => $author->job_title),
                TextColumn::make('published_count')->label('Articles published')->numeric()->sortable()->alignEnd(),
                TextColumn::make('period_views')->label('Views of those articles')->numeric()->sortable()->alignEnd()->default(0),
                TextColumn::make('avg_views')
                    ->label('Views per article')
                    ->state(fn (Author $author) => $author->published_count > 0 ? (int) round($author->period_views / $author->published_count) : 0)
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('total_articles')->label('All live articles')->numeric()->sortable()->alignEnd()->color('gray'),
            ])
            ->filters([
                SelectFilter::make('period')
                    ->options(self::PERIODS)
                    ->default('30')
                    ->selectablePlaceholder(false)
                    // Applied in authorsQuery(): it changes the counted articles, not the author list.
                    ->query(fn (Builder $query) => $query),
            ])
            ->defaultSort('period_views', 'desc')
            ->paginated([25, 50]);
    }

    protected function authorsQuery(): Builder
    {
        $days = (int) ($this->tableFilters['period']['value'] ?? 30);
        $days = array_key_exists((string) $days, self::PERIODS) ? $days : 30;

        $inPeriod = fn (Builder $q) => $q->where('status', ArticleStatus::Published)
            ->whereBetween('published_at', [now()->subDays($days)->startOfDay(), now()]);

        return Author::query()
            ->withCount(['articles as published_count' => $inPeriod])
            ->withSum(['articles as period_views' => $inPeriod], 'views_count')
            ->withCount(['articles as total_articles' => fn (Builder $q) => $q->live()]);
    }
}
