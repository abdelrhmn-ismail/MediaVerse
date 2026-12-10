<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Pages;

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
use Illuminate\Support\HtmlString;
use Modules\Articles\Models\Article;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;
use Modules\Newsroom\Enums\SeoFixStatus;
use Modules\Newsroom\Models\SeoFix;
use Modules\Newsroom\Services\SeoFixService;
use Modules\Seo\Filament\ActionErrors;
use UnitEnum;

/**
 * SEO fixes (phase 19 step 7): what the AI fixed on each article, the old value next to the new
 * one, and Apply / Dismiss. Fixes are written from SEO health (Fix with AI) or each night.
 */
class SeoFixes extends Page implements HasTable
{
    use InteractsWithTable;
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'newsroom.seo_fixes';

    protected static ?string $slug = 'seo-fixes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = 'SEO tools';

    protected static ?int $navigationSort = 11;

    protected static function editorsOnly(): bool
    {
        return true;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = app(SeoFixService::class)->countPending();

        return $count > 0 ? (string) $count : null;
    }

    public function getSubheading(): ?string
    {
        return __('newsroom.seo_fixes.help');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('run')
                ->label(__('newsroom.seo_fixes.run'))
                ->icon(Heroicon::OutlinedSparkles)
                ->requiresConfirmation()
                ->modalDescription(__('newsroom.seo_fixes.run_help'))
                ->action(function (SeoFixService $service): void {
                    set_time_limit(300);
                    $r = $service->run(3);

                    Notification::make()
                        ->title($r['written'] === 0 ? __('newsroom.seo_fixes.none_found') : __('newsroom.seo_fixes.found', $r))
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => SeoFix::query()->with('article'))
            ->columns([
                TextColumn::make('article.title')
                    ->label(__('newsroom.seo_fixes.article'))
                    ->wrap()
                    ->description(fn (SeoFix $f): string => implode(' · ', array_map(static fn (string $k): string => __('newsroom.seo_fixes.kind.'.$k), (array) $f->problems))),
                TextColumn::make('status')->label(__('newsroom.seo_fixes.status'))->badge(),
                TextColumn::make('changes')
                    ->label(__('newsroom.seo_fixes.changes'))
                    ->state(fn (SeoFix $f): string => (string) count((array) $f->changes))
                    ->description(fn (SeoFix $f): ?string => $f->error ?: (($s = count((array) $f->skipped)) > 0 ? trans_choice('newsroom.seo_fixes.skipped_count', $s, ['count' => $s]) : null)),
                TextColumn::make('created_at')->label(__('newsroom.seo_fixes.written'))->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('newsroom.seo_fixes.status'))
                    ->options(SeoFixStatus::class)
                    ->default(SeoFixStatus::Pending->value),
            ])
            ->recordActions([
                Action::make('compare')
                    ->label(__('newsroom.seo_fixes.compare'))
                    ->icon(Heroicon::OutlinedEye)
                    ->modalHeading(fn (SeoFix $f): string => (string) $f->article?->title)
                    ->modalWidth('4xl')
                    ->modalContent(fn (SeoFix $f): HtmlString => $this->compareHtml($f))
                    ->modalSubmitAction(fn (SeoFix $f) => $f->status === SeoFixStatus::Pending ? null : false)
                    ->modalSubmitActionLabel(__('newsroom.seo_fixes.apply'))
                    ->action(fn (SeoFix $f, SeoFixService $service, Action $action) => $this->applied(ActionErrors::run($action, fn () => $service->apply($f, auth()->id())))),
                Action::make('apply')
                    ->label(__('newsroom.seo_fixes.apply'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (SeoFix $f): bool => $f->status === SeoFixStatus::Pending)
                    ->requiresConfirmation()
                    ->action(fn (SeoFix $f, SeoFixService $service, Action $action) => $this->applied(ActionErrors::run($action, fn () => $service->apply($f, auth()->id())))),
                Action::make('dismiss')
                    ->label(__('newsroom.seo_fixes.dismiss'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('gray')
                    ->visible(fn (SeoFix $f): bool => $f->status === SeoFixStatus::Pending)
                    ->action(function (SeoFix $f, SeoFixService $service): void {
                        $service->dismiss($f);
                        Notification::make()->title(__('newsroom.seo_fixes.dismissed'))->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(__('newsroom.seo_fixes.empty'))
            ->emptyStateDescription(__('newsroom.seo_fixes.empty_help'))
            ->paginated([25, 50]);
    }

    protected function applied(?Article $article): void
    {
        if ($article !== null) {
            Notification::make()->success()->title(__('newsroom.seo_fixes.applied'))->body($article->title)->send();
        }
    }

    /** Each field: the old value next to the new one (English, as saved). */
    protected function compareHtml(SeoFix $fix): HtmlString
    {
        $cell = static fn (mixed $v): string => match (true) {
            is_array($v) => '<ol style="list-style:decimal;padding-inline-start:18px">'.implode('', array_map(static fn ($i): string => '<li>'.e((string) $i ?: '—').'</li>', $v)).'</ol>',
            $v === null || $v === '' => '<span style="opacity:.5">—</span>',
            default => e((string) $v),
        };
        $rows = '';

        foreach ((array) $fix->changes as $field => $change) {
            $rows .= '<tr><td style="font-weight:600;white-space:nowrap">'.e(__('newsroom.seo_fixes.kind.'.$field)).'</td>'
                .'<td dir="ltr" style="text-align:left">'.$cell($change['before'] ?? null).'</td>'
                .'<td dir="ltr" style="text-align:left">'.$cell($change['after'] ?? null).'</td></tr>';
        }

        $skipped = (array) $fix->skipped !== []
            ? '<div style="margin-top:12px;color:#d97706"><p style="font-weight:600">'.e(__('newsroom.seo_fixes.skipped')).'</p><ul dir="ltr" style="list-style:disc;padding-left:20px;text-align:left">'
                .implode('', array_map(static fn (string $s): string => '<li>'.e($s).'</li>', (array) $fix->skipped)).'</ul></div>'
            : '';

        return new HtmlString(
            '<style>.mv-fix{width:100%;border-collapse:collapse;font-size:.875rem}.mv-fix th,.mv-fix td{border:1px solid rgba(127,127,127,.25);padding:.45rem .6rem;vertical-align:top;text-align:start}</style>'
            .'<table class="mv-fix"><thead><tr><th></th><th>'.e(__('newsroom.seo_fixes.before')).'</th><th>'.e(__('newsroom.seo_fixes.after')).'</th></tr></thead><tbody>'.$rows.'</tbody></table>'
            .$skipped
        );
    }
}
