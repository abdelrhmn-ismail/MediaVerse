<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Articles\Models\Article;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;
use Modules\Newsroom\Services\ReviewService;
use UnitEnum;

/**
 * The review queue of the selected site: articles waiting for an editor, with the newsroom's
 * confidence, why each one did not publish on its own, its sources and what the check found.
 * Approve (one or many), reject with a reason, pick one of five other headlines or have one
 * section rewritten. Each decision teaches the newsroom which articles it may publish alone.
 */
class ReviewQueue extends Page implements HasTable
{
    use InteractsWithTable;
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'newsroom.review_queue';

    protected static ?string $slug = 'review-queue';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 12;

    /** @var list<string> the five headlines of the open "Other headlines" form */
    public array $headlineOptions = [];

    /** @var array<int, Story|null> */
    protected array $storyCache = [];

    protected static function editorsOnly(): bool
    {
        return true;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Article::query()->where('status', ArticleStatus::Pending)->count();

        return $count > 0 ? (string) $count : null;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Article::query()->with(['category.parent', 'author'])->where('status', ArticleStatus::Pending))
            ->columns([
                TextColumn::make('title')
                    ->label(__('newsroom.review_queue.article'))
                    ->wrap()
                    ->searchable()
                    ->description(fn (Article $article): ?string => ($reasons = (array) ($this->story($article)?->review_reasons ?? [])) !== [] ? implode(' · ', $reasons) : null),
                TextColumn::make('confidence')
                    ->label(__('newsroom.review_queue.confidence'))
                    ->state(fn (Article $article): ?string => ($c = $this->story($article)?->confidence) !== null ? $c.'%' : null)
                    ->placeholder('—')
                    ->badge()
                    ->color(fn (?string $state): string => match (true) {
                        $state === null => 'gray',
                        (int) $state >= 75 => 'success',
                        (int) $state >= 50 => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('category_id')
                    ->label(__('newsroom.review_queue.category'))
                    ->formatStateUsing(fn (Article $article): string => $article->category?->fullName() ?? '—'),
                TextColumn::make('author.name')->label(__('newsroom.review_queue.author')),
                TextColumn::make('updated_at')->label(__('newsroom.review_queue.waiting'))->since()->sortable(),
            ])
            ->recordActions([
                Action::make('read')
                    ->label(__('newsroom.review_queue.read'))
                    ->icon(Heroicon::OutlinedEye)
                    ->modalHeading(fn (Article $article): string => $article->title)
                    ->modalWidth('5xl')
                    ->modalContent(fn (Article $article): HtmlString => $this->readHtml($article))
                    ->modalSubmitActionLabel(__('newsroom.review_queue.approve'))
                    ->action(fn (Article $article, ReviewService $review) => $this->approved($review->approve($article, auth()->id()))),
                Action::make('approve')
                    ->label(__('newsroom.review_queue.approve'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(fn (Article $article): string => $article->title)
                    ->action(fn (Article $article, ReviewService $review) => $this->approved($review->approve($article, auth()->id()))),
                ActionGroup::make([
                Action::make('reject')
                    ->label(__('newsroom.review_queue.reject'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->schema([
                        Textarea::make('reason')->label(__('newsroom.review_queue.reason'))->helperText(__('newsroom.review_queue.reason_help'))->rows(3)->required()->maxLength(500),
                    ])
                    ->action(function (Article $article, array $data, ReviewService $review): void {
                        $review->reject($article, (string) $data['reason'], auth()->id());
                        Notification::make()->title(__('newsroom.review_queue.rejected'))->send();
                    }),
                Action::make('headlines')
                    ->label(__('newsroom.review_queue.headlines'))
                    ->icon(Heroicon::OutlinedSparkles)
                    ->color('gray')
                    ->fillForm(function (Article $article, ReviewService $review): array {
                        set_time_limit(120);
                        $this->headlineOptions = $review->headlines($article);

                        return ['title' => $article->title];
                    })
                    ->schema([
                        Radio::make('title')
                            ->label(__('newsroom.review_queue.pick_headline'))
                            ->options(fn (Article $record): array => collect([$record->title, ...$this->headlineOptions])->unique()->mapWithKeys(fn (string $h): array => [$h => $h])->all())
                            ->required(),
                    ])
                    ->modalSubmitActionLabel(__('newsroom.review_queue.use_headline'))
                    ->action(function (Article $article, array $data, ReviewService $review): void {
                        if ($data['title'] !== $article->title) {
                            $review->useHeadline($article, (string) $data['title'], auth()->id());
                        }

                        Notification::make()->success()->title(__('newsroom.review_queue.headline_saved'))->send();
                    }),
                Action::make('rewrite')
                    ->label(__('newsroom.review_queue.rewrite'))
                    ->icon(Heroicon::OutlinedPencil)
                    ->color('gray')
                    ->schema([
                        Select::make('section')
                            ->label(__('newsroom.review_queue.section'))
                            ->options(fn (Article $record, ReviewService $review): array => array_map(
                                static fn (?string $heading): string => $heading ?? __('newsroom.review_queue.opening'),
                                $review->sections($record),
                            ))
                            ->required()
                            ->native(false),
                        Textarea::make('instruction')
                            ->label(__('newsroom.review_queue.instruction'))
                            ->placeholder(__('newsroom.review_queue.instruction_example'))
                            ->rows(3)->required()->maxLength(500),
                    ])
                    ->modalSubmitActionLabel(__('newsroom.review_queue.rewrite'))
                    ->action(function (Article $article, array $data, ReviewService $review): void {
                        set_time_limit(180);
                        $review->rewriteSection($article, (int) $data['section'], (string) $data['instruction'], auth()->id());
                        Notification::make()->success()->title(__('newsroom.review_queue.rewritten'))->send();
                    }),
                Action::make('edit')
                    ->label(__('newsroom.review_queue.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('gray')
                    ->url(fn (Article $article): string => ArticleResource::getUrl('edit', ['record' => $article])),
                ]),
            ])
            ->toolbarActions([
                BulkAction::make('approveSelected')
                    ->label(__('newsroom.review_queue.approve_selected'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Collection $records, ReviewService $review): void {
                        $count = $review->approveMany($records, auth()->id());
                        Notification::make()->success()->title(trans_choice('newsroom.review_queue.approved_many', $count, ['count' => $count]))->send();
                    }),
            ])
            ->defaultSort('updated_at')
            ->emptyStateHeading(__('newsroom.review_queue.empty'))
            ->emptyStateDescription(__('newsroom.review_queue.empty_help'))
            ->paginated([25, 50]);
    }

    protected function approved(Article $article): void
    {
        Notification::make()->success()
            ->title($article->status === ArticleStatus::Scheduled ? __('newsroom.review_queue.scheduled') : __('newsroom.review_queue.published'))
            ->body($article->title)
            ->send();
    }

    protected function story(Article $article): ?Story
    {
        if (! array_key_exists($article->id, $this->storyCache)) {
            $this->storyCache[$article->id] = app(StoryRepositoryInterface::class)->findByArticle($article->id);
        }

        return $this->storyCache[$article->id];
    }

    /** The draft with what the reviewer needs next to it: why it waits, what the check found, the sources. */
    protected function readHtml(Article $article): HtmlString
    {
        $story = $this->story($article);
        $list = static fn (array $items, string $color): string => '<ul style="list-style:disc;padding-inline-start:20px;color:'.$color.'">'
            .implode('', array_map(static fn (string $i): string => '<li>'.e($i).'</li>', $items)).'</ul>';
        $block = static fn (string $title, string $body): string => '<div style="margin-bottom:14px"><p style="font-weight:600;margin-bottom:4px">'.e($title).'</p>'.$body.'</div>';

        $html = '';
        $reasons = (array) ($story?->review_reasons ?? []);
        $problems = [...(array) ($story?->notes['problems'] ?? []), ...(array) ($story?->notes['warnings'] ?? [])];
        $sources = (array) ($story?->sources ?? []);

        if ($story?->confidence !== null) {
            $html .= $block(__('newsroom.review_queue.confidence_is', ['value' => $story->confidence]), $reasons !== [] ? $list($reasons, '#6b7280') : '');
        }

        if ($problems !== []) {
            $html .= $block(__('newsroom.review_queue.flagged'), $list($problems, '#d97706'));
        }

        if ($sources !== []) {
            $html .= $block(__('newsroom.review_queue.sources'), '<ul style="list-style:disc;padding-inline-start:20px">'.implode('', array_map(
                static fn (array $s): string => '<li><a href="'.e((string) ($s['url'] ?? '')).'" target="_blank" rel="noopener" style="text-decoration:underline">'.e((string) (($s['title'] ?? '') ?: ($s['site'] ?? ''))).'</a> <span style="color:#6b7280">'.e((string) ($s['site'] ?? '')).'</span></li>',
                $sources,
            )).'</ul>');
        }

        return new HtmlString(
            ($html !== '' ? '<div style="padding:12px;border-radius:8px;background:rgba(127,127,127,.08);margin-bottom:16px;font-size:.875rem">'.$html.'</div>' : '')
            .'<style>.mv-read h2{font-size:1.15rem;font-weight:700;margin:1.2rem 0 .4rem}.mv-read h3{font-weight:600;margin:1rem 0 .3rem}.mv-read p{margin:.55rem 0;line-height:1.65}'
            .'.mv-read ul,.mv-read ol{padding-inline-start:22px;margin:.5rem 0}.mv-read ul{list-style:disc}.mv-read ol{list-style:decimal}.mv-read a{text-decoration:underline}'
            .'.mv-read table{border-collapse:collapse;margin:.6rem 0}.mv-read th,.mv-read td{border:1px solid rgba(127,127,127,.3);padding:.3rem .6rem;text-align:start}'
            .'.mv-read blockquote{border-inline-start:3px solid rgba(127,127,127,.4);padding-inline-start:.8rem;opacity:.85}</style>'
            .'<div class="mv-read" dir="ltr">'
            .($article->excerpt ? '<p style="font-style:italic">'.e($article->excerpt).'</p>' : '')
            .$article->bodyHtml().'</div>'
        );
    }
}
