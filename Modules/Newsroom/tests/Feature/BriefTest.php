<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Ai\AiClient;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Enums\RefreshStatus;
use Modules\Newsroom\Models\Brief;
use Modules\Newsroom\Models\Refresh;
use Modules\Newsroom\Services\BriefService;
use Modules\Newsroom\Services\TelegramService;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 19 step 5: the morning brief. Fake AI and a fake Telegram; no outside calls. */

function briefAi(?string $answer): void
{
    app()->instance(AiClientFactory::class, new class($answer) extends AiClientFactory
    {
        public function __construct(public ?string $answer)
        {
        }

        public function make(string $provider, array $config): AiClient
        {
            $answer = $this->answer;

            return new class($answer) implements AiClient
            {
                public function __construct(public ?string $answer)
                {
                }

                public function chat(string $model, array $messages, int $maxTokens, bool $json): AiReply
                {
                    if ($this->answer === null) {
                        throw new \Modules\Newsroom\Ai\AiException('Rate limited.', \Modules\Newsroom\Ai\AiException::RATE_LIMIT);
                    }

                    return new AiReply($this->answer, 100, 100, 'stop');
                }
            };
        }
    });
}

/** A refresh waiting for an editor whose article was edited after it was written (it cannot be applied). */
function briefOutdatedRefresh(): Refresh
{
    $article = app(ArticleService::class)->create([
        'title' => 'Gold in 2025: what changed',
        'body' => '<p>Text.</p>',
        'status' => ArticleStatus::Published,
        'published_at' => now()->subMonths(3),
        'category_id' => Category::query()->value('id'),
    ]);

    return Refresh::create([
        'article_id' => $article->id, 'status' => RefreshStatus::Pending, 'reasons' => [],
        'title' => 'Gold in 2026: what changed', 'body' => '<p>New text.</p>', 'created_at' => now()->subDay(),
    ]);
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);
    Category::firstOrCreate(['slug' => 'markets'], ['name' => 'Markets', 'is_active' => true]);

    config()->set('newsroom.order', ['groq']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);
    app(SiteSettingsService::class)->save(['newsroom' => ['enabled' => true, 'brief' => ['enabled' => true]]]);
    Http::preventStrayRequests();
});

it('writes the brief with the AI and adds buttons for what waits', function () {
    briefOutdatedRefresh();
    app(ArticleService::class)->create(['title' => 'Waiting one', 'body' => '<p>Text.</p>', 'status' => ArticleStatus::Pending, 'category_id' => Category::query()->value('id')]);
    briefAi(json_encode([
        'headline' => 'A quiet day.',
        'happened' => ['No visits yet.', '<b>Two</b> lines.', 'Three.', 'Four is too many.'],
        'worked' => [],
        'attention' => ['1 article waits for review.'],
    ]));

    $brief = app(BriefService::class)->build();

    expect($brief->headline)->toBe('A quiet day.')
        ->and($brief->happened)->toBe(['No visits yet.', 'Two lines.', 'Three.'])
        ->and($brief->worked)->toBe([])
        ->and($brief->model)->not->toBeNull()
        ->and($brief->day->toDateString())->toBe(now()->subDay()->toDateString())
        ->and(array_column($brief->actions, 'kind'))->toBe(['refreshes', 'review'])
        ->and($brief->facts['waiting_for_review'])->toBe(1)
        ->and($brief->facts['traffic']['visits_same_day_last_week'])->toBeNull();

    // Made again the same day: the same row is updated.
    app(BriefService::class)->build();
    expect(Brief::count())->toBe(1);
});

it('writes the brief from the numbers when no AI answers', function () {
    briefAi(null);
    briefOutdatedRefresh();

    $brief = app(BriefService::class)->build();

    expect($brief->model)->toBeNull()
        ->and($brief->headline)->toBe('0 visits yesterday.')
        ->and($brief->attention)->toContain('1 refresh(es) of older articles wait for an editor.');
});

it('applies the waiting refreshes from the button once, and leaves outdated ones', function () {
    briefAi(null);
    briefOutdatedRefresh();
    $brief = app(BriefService::class)->build();

    $r = app(BriefService::class)->act($brief, 0);

    expect($r)->toBe(['kind' => 'refreshes', 'applied' => 0, 'failed' => 1])
        ->and($brief->fresh()->actions[0]['done'])->toContain('Applied 0 refresh(es), 1 left for an editor')
        ->and(Refresh::query()->sole()->status)->toBe(RefreshStatus::Pending)
        ->and(fn () => app(BriefService::class)->act($brief->fresh(), 0))->toThrow(ValidationException::class)
        ->and(fn () => app(BriefService::class)->act($brief->fresh(), 5))->toThrow(ValidationException::class);
});

it('sends the brief on Telegram once, and a button pressed there acts on it', function () {
    config(['newsroom.telegram.token' => 'token', 'newsroom.telegram.chat_id' => '42', 'newsroom.telegram.alerts' => ['brief']]);
    briefAi(null);
    briefOutdatedRefresh();
    $brief = app(BriefService::class)->build();

    Http::fake(function (Request $request) use ($brief) {
        if (str_ends_with($request->url(), '/getUpdates')) {
            return Http::response(['ok' => true, 'result' => [[
                'update_id' => 10,
                'callback_query' => ['id' => 'cb1', 'data' => "b:finance:{$brief->id}:0", 'message' => ['message_id' => 5, 'text' => 'Morning brief', 'chat' => ['id' => 42]]],
            ]]]);
        }

        return Http::response(['ok' => true, 'result' => ['message_id' => 5]]);
    });

    expect(app(BriefService::class)->send($brief, $this->site))->toBeTrue()
        ->and(app(BriefService::class)->send($brief->fresh(), $this->site))->toBeFalse();

    Http::assertSent(fn (Request $r): bool => str_ends_with($r->url(), '/sendMessage')
        && str_contains((string) $r['text'], 'Morning brief · Finance')
        && ($r['reply_markup']['inline_keyboard'][0][0]['callback_data'] ?? null) === "b:finance:{$brief->id}:0");

    expect(app(TelegramService::class)->poll())->toBe(1)
        ->and(isset($brief->fresh()->actions[0]['done']))->toBeTrue();

    Http::assertSent(fn (Request $r): bool => str_ends_with($r->url(), '/answerCallbackQuery') && str_contains((string) $r['text'], 'Applied 0 refresh(es)'));
});

it('writes briefs only for sites that have them on', function () {
    briefAi(null);
    app(SiteSettingsService::class)->save(['newsroom' => ['brief' => ['enabled' => false]]]);

    $this->artisan('newsroom:brief', ['--no-send' => true])->assertSuccessful();
    tenancy()->initialize($this->site);
    expect(Brief::count())->toBe(0);

    $this->artisan('newsroom:brief', ['--site' => ['finance'], '--no-send' => true])->assertSuccessful();
    tenancy()->initialize($this->site);
    expect(Brief::count())->toBe(1);
});
