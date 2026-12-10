<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Locked;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;
use Modules\Newsroom\Services\AiService;
use Modules\Newsroom\Services\AssistantService;
use UnitEnum;

/**
 * The AI assistant of the site's dashboard: a chat that works through the site's services
 * (AssistantService). Open for writers too; the service limits each tool by the user's role.
 * The conversation lives in the component and in the session (per site), no table.
 */
class Assistant extends Page
{
    use RequiresSelectedSite;
    use TranslatedPage;

    /** Messages kept in the conversation. */
    public const KEEP = 40;

    protected static string $lang = 'newsroom.assistant';

    protected static ?string $slug = 'assistant';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 16;

    protected string $view = 'newsroom::filament.assistant';

    public string $message = '';

    /** @var list<array{role: string, kind: string, text: string, article_id: int|null}> */
    #[Locked]
    public array $messages = [];

    /** @var array{tool: string, args: array<string, mixed>, summary: string}|null waiting for Confirm / Cancel */
    #[Locked]
    public ?array $pending = null;

    /** The article the conversation is about ("this post"), from ?article= or the last one found. */
    #[Locked]
    public ?int $articleId = null;

    public function getSubheading(): string
    {
        return __('newsroom.assistant.subheading');
    }

    public function mount(): void
    {
        $saved = (array) session($this->sessionKey(), []);
        $this->messages = array_values((array) ($saved['messages'] ?? []));
        $this->pending = is_array($saved['pending'] ?? null) ? $saved['pending'] : null;
        $this->articleId = isset($saved['article_id']) ? (int) $saved['article_id'] : null;

        if (filled(request()->query('article')) && ctype_digit((string) request()->query('article'))) {
            $this->articleId = (int) request()->query('article');
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('clear')
                ->label(__('newsroom.assistant.clear'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('gray')
                ->visible(fn (): bool => $this->messages !== [])
                ->action(function (): void {
                    $this->messages = [];
                    $this->pending = null;
                    $this->articleId = null;
                    $this->save();
                }),
        ];
    }

    protected function getViewData(): array
    {
        return [
            'configured' => app(AiService::class)->isConfigured(),
            'links' => collect($this->messages)->pluck('article_id')->push($this->articleId)->filter()->unique()
                ->mapWithKeys(fn (int $id): array => [$id => ArticleResource::getUrl('edit', ['record' => $id])])->all(),
        ];
    }

    public function send(AssistantService $assistant): void
    {
        $text = trim($this->message);

        if ($text === '') {
            return;
        }

        // A free model under a per-minute limit may make the answer wait up to a minute.
        set_time_limit(300);

        $history = array_map(static fn (array $m): array => ['role' => $m['role'], 'text' => $m['text']], $this->messages);
        $this->push('user', 'text', $text);
        $this->message = '';
        $this->pending = null;

        $this->show($assistant->ask($text, $history, auth()->id(), $this->articleId));
    }

    public function confirm(AssistantService $assistant): void
    {
        if ($this->pending === null) {
            return;
        }

        set_time_limit(300);

        $pending = $this->pending;
        $this->pending = null;
        $this->push('user', 'text', __('newsroom.assistant.confirmed'));

        $this->show($assistant->confirm($pending, auth()->id()));
    }

    public function cancel(): void
    {
        if ($this->pending === null) {
            return;
        }

        $this->pending = null;
        $this->push('assistant', 'text', __('newsroom.assistant.cancelled'));
        $this->save();
    }

    /**
     * @param  array{reply: string|null, result: string|null, error: string|null, pending: array{tool: string, args: array<string, mixed>, summary: string}|null, article_id: int|null}  $answer
     */
    protected function show(array $answer): void
    {
        if ($answer['article_id'] !== null) {
            $this->articleId = $answer['article_id'];
        }

        if (filled($answer['reply'])) {
            $this->push('assistant', 'text', $answer['reply']);
        }

        if (filled($answer['result'])) {
            $this->push('assistant', 'result', $answer['result'], $answer['article_id']);
        }

        if (filled($answer['error'])) {
            $this->push('assistant', 'error', $answer['error'], $answer['article_id']);
        }

        $this->pending = $answer['pending'];
        $this->save();
    }

    protected function push(string $role, string $kind, string $text, ?int $articleId = null): void
    {
        $this->messages[] = ['role' => $role, 'kind' => $kind, 'text' => $text, 'article_id' => $articleId];
        $this->messages = array_slice($this->messages, -self::KEEP);
    }

    protected function save(): void
    {
        session([$this->sessionKey() => ['messages' => $this->messages, 'pending' => $this->pending, 'article_id' => $this->articleId]]);
    }

    protected function sessionKey(): string
    {
        return 'newsroom.assistant.'.tenant('id');
    }
}
