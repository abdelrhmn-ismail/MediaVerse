<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
use Modules\Articles\Models\Article;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;
use Modules\Newsroom\Enums\HeadlineTestStatus;
use Modules\Newsroom\Models\HeadlineTest;
use Modules\Newsroom\Services\HeadlineTestService;
use Modules\Seo\Filament\ActionErrors;
use UnitEnum;

/**
 * Headline tests (phase 19 step 3): the two headlines of each test, which one shows now, how often
 * readers clicked each from the home and category pages, and the result. Start a test on any live
 * article, stop a running one.
 */
class HeadlineTests extends Page implements HasTable
{
    use InteractsWithTable;
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'newsroom.headline_tests';

    protected static ?string $slug = 'headline-tests';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 14;

    protected static function editorsOnly(): bool
    {
        return true;
    }

    public function getSubheading(): ?string
    {
        return __('newsroom.headline_tests.help');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('start')
                ->label(__('newsroom.headline_tests.start'))
                ->icon(Heroicon::OutlinedPlay)
                ->schema([
                    Select::make('article_id')
                        ->label(__('newsroom.headline_tests.article'))
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => Article::query()->live()->where('title', 'like', '%'.$search.'%')->latest('published_at')->limit(20)->pluck('title', 'id')->all())
                        ->getOptionLabelUsing(fn ($value): ?string => Article::query()->find($value)?->title)
                        ->required(),
                    TextInput::make('title_b')
                        ->label(__('newsroom.headline_tests.title_b'))
                        ->helperText(__('newsroom.headline_tests.title_b_help'))
                        ->maxLength(250),
                ])
                ->modalSubmitActionLabel(__('newsroom.headline_tests.start'))
                ->action(function (array $data, HeadlineTestService $service, Action $action): void {
                    set_time_limit(120);
                    $test = ActionErrors::run($action, fn () => $service->start(Article::query()->findOrFail((int) $data['article_id']), $data['title_b'] ?? null));

                    if ($test !== null) {
                        Notification::make()->success()->title(__('newsroom.headline_tests.started'))->body($test->title_b)->send();
                    }
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => HeadlineTest::query()->with('article'))
            ->columns([
                TextColumn::make('title_a')
                    ->label(__('newsroom.headline_tests.headlines'))
                    ->wrap()
                    ->formatStateUsing(fn (HeadlineTest $t): string => 'A: '.$t->title_a)
                    ->description(fn (HeadlineTest $t): string => 'B: '.$t->title_b),
                TextColumn::make('showing')
                    ->label(__('newsroom.headline_tests.showing'))
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->badge(),
                TextColumn::make('rates')
                    ->label(__('newsroom.headline_tests.clicked'))
                    ->state(function (HeadlineTest $t): HtmlString {
                        $r = HeadlineTestService::rates($t);

                        return new HtmlString('<span dir="ltr">A '.e($r['a'] !== null ? $r['a'].'%' : '–').' · B '.e($r['b'] !== null ? $r['b'].'%' : '–').'</span>');
                    })
                    ->description(fn (HeadlineTest $t): string => trans_choice('newsroom.headline_tests.clicks', HeadlineTestService::rates($t)['clicks'], ['count' => HeadlineTestService::rates($t)['clicks']])),
                TextColumn::make('status')
                    ->label(__('newsroom.headline_tests.status'))
                    ->badge()
                    ->description(fn (HeadlineTest $t): ?string => $t->result),
                TextColumn::make('ends_at')->label(__('newsroom.headline_tests.ends'))->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('newsroom.headline_tests.status'))->options(HeadlineTestStatus::class),
            ])
            ->recordActions([
                Action::make('stop')
                    ->label(__('newsroom.headline_tests.stop'))
                    ->icon(Heroicon::OutlinedStop)
                    ->color('gray')
                    ->visible(fn (HeadlineTest $t): bool => $t->status === HeadlineTestStatus::Running)
                    ->requiresConfirmation()
                    ->modalDescription(__('newsroom.headline_tests.stop_help'))
                    ->action(function (HeadlineTest $t, HeadlineTestService $service): void {
                        $service->stop($t);
                        Notification::make()->title(__('newsroom.headline_tests.stopped'))->send();
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading(__('newsroom.headline_tests.empty'))
            ->emptyStateDescription(__('newsroom.headline_tests.empty_help'))
            ->paginated([25, 50]);
    }
}
