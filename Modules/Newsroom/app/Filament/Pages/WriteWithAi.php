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
        return 'Give a topic. The AI reads recent articles about it (or your links), writes from short notes, a second AI checks the facts, and the article is saved as a draft for you to review. It takes one to three minutes.';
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
                    ->label('Topic')
                    ->required()->maxLength(300)->rows(2)
                    ->placeholder('e.g. The Federal Reserve\'s latest interest rate decision and what it means for mortgages'),
                Grid::make(2)->schema([
                    Select::make('type')
                        ->label('Article type')
                        ->options(collect(ArticleType::cases())->mapWithKeys(fn (ArticleType $type): array => [$type->value => $type->getLabel().' — '.$type->purpose()])->all())
                        ->required()->native(false),
                    Select::make('category_id')
                        ->label('Category')
                        ->options(fn (): array => app(WriterService::class)->categoryOptions())
                        ->placeholder('Let the AI choose')
                        ->searchable(),
                ]),
                Textarea::make('links')
                    ->label('Source links (optional)')
                    ->rows(3)->maxLength(3000)
                    ->placeholder("https://...\nhttps://...")
                    ->helperText('One per line, up to 4. Leave empty and the newsroom finds recent articles itself (GDELT news index).'),
                Textarea::make('instructions')
                    ->label('Notes for the writer (optional)')
                    ->rows(2)->maxLength(1000)
                    ->placeholder('e.g. Focus on first-time buyers. Explain the terms simply.'),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->visible(fn (): bool => ! app(AiService::class)->isConfigured())
                ->schema([
                    TextEntry::make('no_ai')->hiddenLabel()
                        ->state('No AI provider is set up yet. A Super Admin adds the keys in the platform admin: Integrations › AI providers.'),
                ]),
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('write')
                ->footer([
                    Actions::make([
                        Action::make('write')
                            ->label('Write the article')
                            ->icon(Heroicon::OutlinedSparkles)
                            ->submit('write'),
                    ]),
                ]),
            Section::make('Result')
                ->visible(fn (): bool => $this->result !== null)
                ->schema([
                    TextEntry::make('result')->hiddenLabel()->html()
                        ->state(fn (): HtmlString => $this->resultHtml()),
                ]),
            Section::make('Latest from the newsroom')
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
            ->status($this->result['ok'] ? 'success' : 'danger')
            ->title($this->result['ok'] ? 'Draft saved' : 'The article could not be written')
            ->body($this->result['ok'] ? $this->result['title'] : $this->result['error'])
            ->send();
    }

    protected function resultHtml(): HtmlString
    {
        $r = $this->result ?? [];

        if (! ($r['ok'] ?? false)) {
            return new HtmlString('<p style="color:#dc2626">'.e((string) ($r['error'] ?? '')).'</p>'
                .(($r['models'] ?? []) !== [] ? '<p style="color:#6b7280">Models used: '.e(implode(', ', $r['models'])).'</p>' : ''));
        }

        $problems = $r['problems'] === []
            ? '<p style="color:#16a34a">The fact check found no problems.</p>'
            : '<p style="color:#d97706;font-weight:600">Check these before publishing:</p><ul style="list-style:disc;padding-left:20px">'
                .implode('', array_map(static fn (string $p): string => '<li>'.e($p).'</li>', $r['problems'])).'</ul>';

        return new HtmlString('<p style="font-size:16px;font-weight:600">'.e((string) $r['title']).'</p>'
            .'<p style="color:#6b7280">'.number_format($r['words']).' words · '.$r['sources'].' sources · '.number_format($r['tokens']).' AI tokens · '.e(implode(', ', array_unique($r['models']))).'</p>'
            .$problems
            .'<p style="margin-top:8px"><a href="'.e((string) $r['edit_url']).'" style="text-decoration:underline;font-weight:600">Open the draft to review and publish →</a></p>');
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
                StoryStatus::Done => number_format((int) ($article->word_count ?? 0)).' words'.($problems > 0 ? ' · <span style="color:#d97706">'.$problems.' to check</span>' : ''),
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
            return new HtmlString('<p style="color:#9ca3af">Nothing yet.</p>');
        }

        return new HtmlString('<table style="width:100%;font-size:14px"><thead><tr style="text-align:left">'
            .'<th style="padding:6px 8px">When</th><th style="padding:6px 8px">Article</th><th style="padding:6px 8px">Status</th><th style="padding:6px 8px"></th>'
            .'</tr></thead><tbody>'.$rows.'</tbody></table>');
    }
}
