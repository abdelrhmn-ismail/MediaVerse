<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Services\AiService;
use Modules\Newsroom\Services\WriterService;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Write one article with AI: the editor gives a topic (and, if they like, source links); the
 * newsroom researches, writes, checks and saves a draft by the site's desk author to review.
 */
class WriteWithAi extends Page
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'newsroom.write_with_ai';

    protected static ?string $slug = 'write-with-ai';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 15;

    protected static function editorsOnly(): bool
    {
        return true;
    }

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @var array<string, mixed>|null the last result, shown under the form */
    public ?array $result = null;

    public function getSubheading(): string
    {
        return __('newsroom.write_with_ai.give_topic_ai_reads_recent_articles');
    }

    public function mount(): void
    {
        $this->form->fill(['type' => ArticleType::News->value]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Textarea::make('topic')
                    ->label(__('newsroom.write_with_ai.topic'))
                    ->required()->maxLength(300)->rows(2)
                    ->placeholder(__('newsroom.write_with_ai.e_g_federal_reserve_s_latest')),
                Grid::make(2)->schema([
                    Select::make('type')
                        ->label(__('newsroom.write_with_ai.article_type'))
                        ->options(collect(ArticleType::cases())->mapWithKeys(fn (ArticleType $type): array => [$type->value => $type->getLabel().' — '.$type->purpose()])->all())
                        ->required()->native(false),
                    Select::make('category_id')
                        ->label(__('newsroom.write_with_ai.category'))
                        ->options(fn (): array => app(WriterService::class)->categoryOptions())
                        ->placeholder(__('newsroom.write_with_ai.let_ai_choose'))
                        ->searchable(),
                ]),
                Textarea::make('links')
                    ->label(__('newsroom.write_with_ai.source_links_optional'))
                    ->rows(3)->maxLength(3000)
                    ->placeholder("https://...\nhttps://...")
                    ->helperText(__('newsroom.write_with_ai.one_per_line_up_4_leave')),
                Textarea::make('instructions')
                    ->label(__('newsroom.write_with_ai.notes_writer_optional'))
                    ->rows(2)->maxLength(1000)
                    ->placeholder(__('newsroom.write_with_ai.e_g_focus_first_time_buyers')),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->visible(fn (): bool => ! app(AiService::class)->isConfigured())
                ->schema([
                    TextEntry::make('no_ai')->hiddenLabel()
                        ->state(__('newsroom.write_with_ai.no_ai')),
                ]),
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('write')
                ->footer([
                    Actions::make([
                        Action::make('write')
                            ->label(__('newsroom.write_with_ai.write_article'))
                            ->icon(Heroicon::OutlinedSparkles)
                            ->submit('write'),
                    ]),
                ]),
            Section::make(__('newsroom.write_with_ai.result'))
                ->visible(fn (): bool => $this->result !== null)
                ->schema([
                    TextEntry::make('result')->hiddenLabel()->html()
                        ->state(fn (): HtmlString => $this->resultHtml()),
                ]),
            Section::make(__('newsroom.write_with_ai.latest_newsroom'))
                ->schema([
                    TextEntry::make('recent')->hiddenLabel()->html()
                        ->state(fn (): HtmlString => $this->recentHtml()),
                ]),
        ]);
    }

    public function write(WriterService $writer): void
    {
        $state = $this->form->getState();
        $links = array_values(array_slice(array_filter(array_map('trim', preg_split('/\s+/', (string) ($state['links'] ?? '')) ?: []), static fn (string $url): bool => (bool) preg_match('#^https?://#i', $url)), 0, 4));

        // Research, writing and the check are three AI calls on free plans: give them time.
        set_time_limit(600);

        $result = $writer->writeFromTopic(
            topic: trim((string) $state['topic']),
            type: ArticleType::from((string) $state['type']),
            links: $links,
            categoryId: filled($state['category_id'] ?? null) ? (int) $state['category_id'] : null,
            instructions: trim((string) ($state['instructions'] ?? '')),
            adminUserId: auth()->id(),
        );

        $this->result = [
            'ok' => $result['article'] !== null,
            'held' => $result['held'],
            'error' => $result['error'],
            'title' => $result['article']?->title,
            'edit_url' => $result['article'] ? ArticleResource::getUrl('edit', ['record' => $result['article']]) : null,
            'words' => $result['words'],
            'tokens' => $result['tokens'],
            'models' => $result['models'],
            'problems' => $result['problems'],
            'sources' => count((array) ($result['story']->sources ?? [])),
        ];

        Notification::make()
            ->status($this->result['ok'] ? ($this->result['held'] ? 'warning' : 'success') : 'danger')
            ->title($this->result['ok'] ? __($this->result['held'] ? 'newsroom.common.held' : 'newsroom.common.draft_saved') : __('newsroom.common.not_written'))
            ->body($this->result['ok'] ? $this->result['title'] : $this->result['error'])
            ->send();
    }

    protected function resultHtml(): HtmlString
    {
        $r = $this->result ?? [];

        if (! ($r['ok'] ?? false)) {
            return new HtmlString('<p style="color:#dc2626">'.e((string) ($r['error'] ?? '')).'</p>'
                .(($r['models'] ?? []) !== [] ? '<p style="color:#6b7280">'.e(__('newsroom.write_with_ai.models_used', ['models' => implode(', ', $r['models'])])).'</p>' : ''));
        }

        $problems = $r['problems'] === []
            ? '<p style="color:#16a34a">'.e(__('newsroom.write_with_ai.no_problems')).'</p>'
            : '<p style="color:'.(($r['held'] ?? false) ? '#dc2626' : '#d97706').';font-weight:600">'.e(__(($r['held'] ?? false) ? 'newsroom.common.held' : 'newsroom.write_with_ai.check_these')).'</p><ul style="list-style:disc;padding-inline-start:20px">'
                .implode('', array_map(static fn (string $p): string => '<li>'.e($p).'</li>', $r['problems'])).'</ul>';

        return new HtmlString('<p style="font-size:16px;font-weight:600">'.e((string) $r['title']).'</p>'
            .'<p style="color:#6b7280">'.e(__('newsroom.write_with_ai.stats', ['words' => number_format($r['words']), 'sources' => $r['sources'], 'tokens' => number_format($r['tokens'])])).' · '.e(implode(', ', array_unique($r['models']))).'</p>'
            .$problems
            .'<p style="margin-top:8px"><a href="'.e((string) $r['edit_url']).'" style="text-decoration:underline;font-weight:600">'.e(__('newsroom.write_with_ai.open_draft')).'</a></p>');
    }

    protected function recentHtml(): HtmlString
    {
        $rows = '';

        foreach (app(WriterService::class)->recent(10) as $story) {
            $article = $story->article;
            $title = $article
                ? '<a href="'.e(ArticleResource::getUrl('edit', ['record' => $article])).'" style="text-decoration:underline">'.e($article->title).'</a>'
                : e($story->title);
            $problems = count((array) ($story->notes['problems'] ?? []));
            $detail = match ($story->status) {
                StoryStatus::Held => '<span style="color:#dc2626">'.e(\Illuminate\Support\Str::limit((string) $story->error, 160)).'</span>',
                StoryStatus::Done => e(__('newsroom.common.words', ['count' => number_format((int) ($article->word_count ?? 0))])).($problems > 0 ? ' · <span style="color:#d97706">'.e(__('newsroom.common.to_check', ['count' => $problems])).'</span>' : ''),
                StoryStatus::Failed => '<span style="color:#dc2626">'.e(\Illuminate\Support\Str::limit((string) $story->error, 120)).'</span>',
                default => '',
            };

            $rows .= '<tr style="border-top:1px solid rgba(127,127,127,.2)">'
                .'<td style="padding:6px 8px;white-space:nowrap;color:#6b7280">'.e($story->created_at?->diffForHumans() ?? '').'</td>'
                .'<td style="padding:6px 8px">'.$title.'</td>'
                .'<td style="padding:6px 8px;white-space:nowrap">'.e($story->status->getLabel()).'</td>'
                .'<td style="padding:6px 8px">'.$detail.'</td>'
                .'</tr>';
        }

        if ($rows === '') {
            return new HtmlString('<p style="color:#9ca3af">'.e(__('newsroom.write_with_ai.nothing_yet')).'</p>');
        }

        return new HtmlString('<table style="width:100%;font-size:14px"><thead><tr style="text-align:start">'
            .'<th style="padding:6px 8px">'.e(__('newsroom.write_with_ai.when')).'</th><th style="padding:6px 8px">'.e(__('newsroom.write_with_ai.article')).'</th><th style="padding:6px 8px">'.e(__('fields.status')).'</th><th style="padding:6px 8px"></th>'
            .'</tr></thead><tbody>'.$rows.'</tbody></table>');
    }
}
