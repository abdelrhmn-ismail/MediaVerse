<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use App\Models\Tenant;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Throwable;

/**
 * The owner's Telegram bot (free Bot API, Integrations › Telegram), one chat for all sites:
 * breaking alerts, articles waiting for review with Approve / Reject buttons, the daily report, the
 * morning brief with its buttons,
 * and alerts when the AI allowance runs out or writing keeps failing. Button presses are read by
 * newsroom:telegram every minute (getUpdates), so no public webhook address is needed.
 * Messages are English, like the other emails and reports. Sending never breaks the caller.
 */
class TelegramService
{
    public const API = 'https://api.telegram.org/bot';

    /** The same problem is sent at most once in this many hours. */
    public const PROBLEM_HOURS = 6;

    public function isConfigured(): bool
    {
        return filled(config('newsroom.telegram.token')) && filled(config('newsroom.telegram.chat_id'));
    }

    public function wants(string $alert): bool
    {
        return $this->isConfigured() && in_array($alert, (array) config('newsroom.telegram.alerts', []), true);
    }

    /**
     * @param  list<list<array{text: string, callback_data?: string, url?: string}>>  $buttons  rows of buttons
     * @return int|null the message id, null when it was not sent
     */
    public function send(string $html, array $buttons = []): ?int
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            return (int) $this->call('sendMessage', [
                'chat_id' => (string) config('newsroom.telegram.chat_id'),
                'text' => Str::limit($html, 4000),
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ] + ($buttons !== [] ? ['reply_markup' => ['inline_keyboard' => $buttons]] : []))->json('result.message_id');
        } catch (Throwable $e) {
            Log::warning('Telegram: '.$e->getMessage());

            return null;
        }
    }

    /** A fast-lane article was written (current site). */
    public function breaking(Article $article): void
    {
        if (! $this->wants('breaking')) {
            return;
        }

        $state = $article->isLive() ? 'published' : ($article->status === ArticleStatus::Pending ? 'waiting for review' : 'saved as a draft');
        $this->send("🔴 <b>Breaking · {$this->siteName()}</b>\n".e($article->title)."\n<i>{$state}</i>", self::rows(
            $this->links($article),
            $article->status === ArticleStatus::Pending ? $this->decisionButtons($article) : [],
        ));
    }

    /**
     * An article waits for review (current site), with why it did not publish on its own.
     *
     * @param  list<string>  $reasons
     */
    public function reviewRequest(Article $article, array $reasons = []): void
    {
        if (! $this->wants('review')) {
            return;
        }

        $why = $reasons !== [] ? "\n".implode("\n", array_map(static fn (string $r): string => '• '.e($r), array_slice($reasons, 0, 4))) : '';
        $this->send("📝 <b>Waiting for review · {$this->siteName()}</b>\n".e($article->title).$why, self::rows($this->links($article), $this->decisionButtons($article)));
    }

    /** Something needs the owner (AI allowance used up, writing failing); once per PROBLEM_HOURS per kind. */
    public function problem(string $kind, string $message): void
    {
        if (! $this->wants('problems') || ! Cache::add('telegram-problem:'.$kind, true, now()->addHours(self::PROBLEM_HOURS))) {
            return;
        }

        $this->send('⚠️ <b>'.e($message).'</b>');
    }

    /**
     * Reads new button presses from the owner's chat and carries them out.
     *
     * @return int how many were handled
     */
    public function poll(): int
    {
        if (! $this->isConfigured()) {
            return 0;
        }

        $offset = (int) Cache::get('telegram-offset', 0);
        $updates = (array) $this->call('getUpdates', ['offset' => $offset, 'timeout' => 0, 'allowed_updates' => ['callback_query']])->json('result', []);
        $handled = 0;

        foreach ($updates as $update) {
            Cache::forever('telegram-offset', (int) $update['update_id'] + 1);
            $callback = $update['callback_query'] ?? null;

            // Only the owner's chat may press the buttons.
            if (! is_array($callback) || (string) ($callback['message']['chat']['id'] ?? '') !== (string) config('newsroom.telegram.chat_id')) {
                continue;
            }

            $answer = $this->handle((string) ($callback['data'] ?? ''));
            $this->call('answerCallbackQuery', ['callback_query_id' => $callback['id'], 'text' => $answer]);

            if (isset($callback['message']['message_id'])) {
                $this->call('editMessageText', [
                    'chat_id' => $callback['message']['chat']['id'],
                    'message_id' => $callback['message']['message_id'],
                    'text' => Str::limit(e((string) ($callback['message']['text'] ?? '')), 3800)."\n\n<b>{$answer}</b>",
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);
            }

            $handled++;
        }

        return $handled;
    }

    /**
     * "a:{site}:{article id}" approves, "r:{site}:{article id}" rejects, "b:{site}:{brief id}:{n}"
     * carries out a button of the morning brief. Returns the answer shown.
     */
    protected function handle(string $data): string
    {
        if (preg_match('/^b:([a-z0-9_-]+):(\d+):(\d+)$/', $data, $b) === 1) {
            $site = Tenant::find($b[1]);

            return $site === null
                ? 'That site no longer exists.'
                : (string) $site->run(static fn (): string => app(BriefService::class)->actFromTelegram((int) $b[2], (int) $b[3]));
        }

        if (preg_match('/^([ar]):([a-z0-9_-]+):(\d+)$/', $data, $m) !== 1) {
            return 'Unknown button.';
        }

        $site = Tenant::find($m[2]);

        if ($site === null) {
            return 'That site no longer exists.';
        }

        return (string) $site->run(function () use ($m): string {
            $article = app(ArticleRepositoryInterface::class)->find((int) $m[3]);

            if (! $article instanceof Article) {
                return 'That article no longer exists.';
            }

            if ($article->status !== ArticleStatus::Pending) {
                return 'Already handled: '.$article->status->englishLabel().'.';
            }

            try {
                if ($m[1] === 'a') {
                    $article = app(ReviewService::class)->approve($article);

                    return $article->status === ArticleStatus::Scheduled ? '✅ Approved, scheduled' : '✅ Approved and published';
                }

                app(ReviewService::class)->reject($article, 'Rejected on Telegram');

                return '❌ Rejected (back to drafts)';
            } catch (Throwable $e) {
                return 'Could not do it: '.Str::limit($e->getMessage(), 150);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws \RuntimeException
     */
    public function call(string $method, array $data = []): Response
    {
        $response = Http::timeout(20)->asJson()->post(self::API.config('newsroom.telegram.token').'/'.$method, $data);

        if (! $response->successful() || $response->json('ok') !== true) {
            throw new \RuntimeException('Telegram answered '.$response->status().': '.($response->json('description') ?? 'no details'));
        }

        return $response;
    }

    /** @return list<array{text: string, url: string}> */
    protected function links(Article $article): array
    {
        $links = [];

        try {
            $links[] = ['text' => 'Open in admin', 'url' => ArticleResource::getUrl('edit', ['record' => $article], panel: 'site', tenant: tenant())];
        } catch (Throwable) {
            // No admin address outside a request (tests): the button is left out.
        }

        if ($article->isLive() && ($url = tenant()?->url($article->url())) !== null) {
            $links[] = ['text' => 'Read', 'url' => $url];
        }

        return $links;
    }

    /** @return list<array{text: string, callback_data: string}> */
    protected function decisionButtons(Article $article): array
    {
        $site = (string) tenant('id');

        return [
            ['text' => '✅ Approve', 'callback_data' => "a:{$site}:{$article->id}"],
            ['text' => '❌ Reject', 'callback_data' => "r:{$site}:{$article->id}"],
        ];
    }

    /**
     * @param  list<array<string, string>>  ...$rows
     * @return list<list<array<string, string>>> the rows that have buttons
     */
    protected static function rows(array ...$rows): array
    {
        return array_values(array_filter($rows, static fn (array $row): bool => $row !== []));
    }

    protected function siteName(): string
    {
        return e((string) (tenant('name') ?? 'MediaVerse'));
    }
}
