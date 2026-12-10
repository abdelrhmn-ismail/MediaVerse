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
use Modules\Articles\Models\Article;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;
use Modules\Newsroom\Enums\RefreshStatus;
use Modules\Newsroom\Models\Refresh;
use Modules\Newsroom\Services\RefreshService;
use Modules\Seo\Filament\ActionErrors;
use UnitEnum;

/**
 * Refreshes of old articles (phase 19 step 1): why each article was picked, what the AI changed,
 * what the check found, the old text next to the new one, and Apply / Dismiss.
 */
class Refreshes extends Page implements HasTable
{
    use InteractsWithTable;
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'newsroom.refreshes';

    protected static ?string $slug = 'refreshes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 13;

    protected static function editorsOnly(): bool
    {
        return true;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = app(RefreshService::class)->countPending();

        return $count > 0 ? (string) $count : null;
    }

    public function getSubheading(): ?string
    {
        return __('newsroom.refreshes.help');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('find')
                ->label(__('newsroom.refreshes.find'))
                ->icon(Heroicon::OutlinedMagnifyingGlass)
                ->requiresConfirmation()
                ->modalDescription(__('newsroom.refreshes.find_help'))
                ->action(function (RefreshService $service): void {
                    set_time_limit(300);
                    $r = $service->run(1);

                    Notification::make()
                        ->title($r['looked_at'] === 0 ? __('newsroom.refreshes.none_found') : __('newsroom.refreshes.found', $r))
                        ->success()
                        ->send();
                }),
            Action::make('pick')
                ->label(__('newsroom.refreshes.pick'))
                ->icon(Heroicon::OutlinedSparkles)
                ->schema([
                    Select::make('article_id')
                        ->label(__('newsroom.refreshes.article'))
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => Article::query()->live()->where('title', 'like', '%'.$search.'%')->latest('published_at')->limit(20)->pluck('title', 'id')->all())
                        ->getOptionLabelUsing(fn ($value): ?string => Article::query()->find($value)?->title)
                        ->required(),
                ])
                ->modalSubmitActionLabel(__('newsroom.refreshes.write'))
                ->action(function (array $data, RefreshService $service): void {
                    set_time_limit(300);
                    $refresh = $service->refresh(Article::query()->findOrFail((int) $data['article_id']), [], auth()->id());

                    Notification::make()
                        ->title($refresh->status->getLabel())
                        ->body($refresh->error)
                        ->color($refresh->status->getColor())
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Refresh::query()->with('article'))
            ->columns([
                TextColumn::make('article.title')
                    ->label(__('newsroom.refreshes.article'))
                    ->wrap()
                    ->description(fn (Refresh $r): string => implode(' · ', array_column((array) $r->reasons, 'detail'))),
                TextColumn::make('status')->label(__('newsroom.refreshes.status'))->badge(),
                TextColumn::make('changes')
                    ->label(__('newsroom.refreshes.changes'))
                    ->state(fn (Refresh $r): string => (string) count((array) $r->changes))
                    ->description(fn (Refresh $r): ?string => $r->error ?: (($p = count((array) $r->problems)) > 0 ? trans_choice('newsroom.refreshes.flagged_count', $p, ['count' => $p]) : null)),
                TextColumn::make('created_at')->label(__('newsroom.refreshes.written'))->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('newsroom.refreshes.status'))
                    ->options(RefreshStatus::class)
                    ->default(RefreshStatus::Pending->value),
            ])
            ->recordActions([
                Action::make('compare')
                    ->label(__('newsroom.refreshes.compare'))
                    ->icon(Heroicon::OutlinedEye)
                    ->visible(fn (Refresh $r): bool => (string) $r->body !== '')
                    ->modalHeading(fn (Refresh $r): string => (string) $r->title)
                    ->modalWidth('7xl')
                    ->modalContent(fn (Refresh $r): HtmlString => $this->compareHtml($r))
                    ->modalSubmitAction(fn (Refresh $r) => $r->status === RefreshStatus::Pending ? null : false)
                    ->modalSubmitActionLabel(__('newsroom.refreshes.apply'))
                    ->action(fn (Refresh $r, RefreshService $service, Action $action) => $this->applied(ActionErrors::run($action, fn () => $service->apply($r, auth()->id())))),
                Action::make('apply')
                    ->label(__('newsroom.refreshes.apply'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Refresh $r): bool => $r->status === RefreshStatus::Pending)
                    ->requiresConfirmation()
                    ->modalDescription(fn (Refresh $r): string => (count((array) $r->problems) > 0 ? __('newsroom.refreshes.apply_flagged').' ' : '').(string) $r->title)
                    ->action(fn (Refresh $r, RefreshService $service, Action $action) => $this->applied(ActionErrors::run($action, fn () => $service->apply($r, auth()->id())))),
                Action::make('dismiss')
                    ->label(__('newsroom.refreshes.dismiss'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('gray')
                    ->visible(fn (Refresh $r): bool => $r->status === RefreshStatus::Pending)
                    ->action(function (Refresh $r, RefreshService $service): void {
                        $service->dismiss($r);
                        Notification::make()->title(__('newsroom.refreshes.dismissed'))->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(__('newsroom.refreshes.empty'))
            ->emptyStateDescription(__('newsroom.refreshes.empty_help'))
            ->paginated([25, 50]);
    }

    protected function applied(?Article $article): void
    {
        if ($article !== null) {
            Notification::make()->success()->title(__('newsroom.refreshes.applied'))->body($article->title)->send();
        }
    }

    /** Why, what changed, what the check found, then the current text next to the new one. */
    protected function compareHtml(Refresh $refresh): HtmlString
    {
        $list = static fn (array $items, string $color): string => '<ul style="list-style:disc;padding-inline-start:20px;color:'.$color.'">'
            .implode('', array_map(static fn (string $i): string => '<li>'.e($i).'</li>', $items)).'</ul>';
        $block = static fn (string $title, string $body): string => '<div style="margin-bottom:12px"><p style="font-weight:600;margin-bottom:4px">'.e($title).'</p>'.$body.'</div>';

        $info = $block(__('newsroom.refreshes.why'), $list(array_column((array) $refresh->reasons, 'detail'), '#6b7280'));

        if ((array) $refresh->changes !== []) {
            $info .= $block(__('newsroom.refreshes.what_changed'), $list((array) $refresh->changes, 'inherit'));
        }

        if ((array) $refresh->problems !== []) {
            $info .= $block(__('newsroom.refreshes.flagged'), $list((array) $refresh->problems, '#d97706'));
        }

        [$current] = RefreshService::split((string) $refresh->article?->bodyHtml());
        $column = static fn (string $title, string $html): string => '<div style="flex:1;min-width:0"><p style="font-weight:700;margin-bottom:6px">'.e($title).'</p><div class="mv-read" dir="ltr">'.$html.'</div></div>';

        return new HtmlString(
            '<div style="padding:12px;border-radius:8px;background:rgba(127,127,127,.08);margin-bottom:16px;font-size:.875rem">'.$info.'</div>'
            .'<style>.mv-read{font-size:.875rem}.mv-read h2{font-size:1.05rem;font-weight:700;margin:1rem 0 .4rem}.mv-read h3{font-weight:600;margin:.8rem 0 .3rem}.mv-read p{margin:.5rem 0;line-height:1.6}'
            .'.mv-read ul,.mv-read ol{padding-inline-start:22px;margin:.5rem 0}.mv-read ul{list-style:disc}.mv-read ol{list-style:decimal}.mv-read a{text-decoration:underline}'
            .'.mv-read table{border-collapse:collapse;margin:.6rem 0}.mv-read th,.mv-read td{border:1px solid rgba(127,127,127,.3);padding:.3rem .6rem;text-align:start}</style>'
            .'<div style="display:flex;gap:24px;align-items:flex-start">'
            .$column(__('newsroom.refreshes.now'), '<p style="font-weight:600">'.e((string) $refresh->article?->title).'</p>'.$current)
            .$column(__('newsroom.refreshes.new'), '<p style="font-weight:600">'.e((string) $refresh->title).'</p><p><em>'.e((string) $refresh->summary).'</em></p>'.(string) $refresh->body)
            .'</div>'
        );
    }
}
