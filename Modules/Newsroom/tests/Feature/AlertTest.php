<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Analytics\Models\PageView;
use Modules\Analytics\Models\Visit;
use Modules\Analytics\Models\Visitor;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Ai\AiClient;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Enums\AlertKind;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Alert;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\AlertService;
use Modules\Seo\Models\SearchConsolePage;

/** Phase 19 step 6: smart alerts. Fake AI and a fake Telegram; no outside calls. */

function alertAi(string $reason = 'Most of it came from one source.'): void
{
    app()->instance(AiClientFactory::class, new class($reason) extends AiClientFactory
    {
        public function __construct(public string $reason)
        {
        }

        public function make(string $provider, array $config): AiClient
        {
            $reason = $this->reason;

            return new class($reason) implements AiClient
            {
                public function __construct(public string $reason)
                {
                }

                public function chat(string $model, array $messages, int $maxTokens, bool $json): AiReply
                {
                    return new AiReply((string) json_encode(['reason' => $this->reason]), 50, 50, 'stop');
                }
            };
        }
    });
}

/** $count visits at $at (one visitor each), from $host when given; returns the last visit. */
function alertVisits(int $count, CarbonImmutable $at, ?string $host = null, ?Article $article = null): void
{
    for ($i = 0; $i < $count; $i++) {
        $visitor = Visitor::create(['visitor_hash' => hash('sha256', Str::random(20)), 'first_seen_at' => $at, 'last_seen_at' => $at]);
        $visit = Visit::create([
            'visitor_id' => $visitor->id, 'started_at' => $at, 'last_activity_at' => $at,
            'source_type' => $host !== null ? 'referral' : 'direct', 'referrer_host' => $host,
        ]);

        if ($article !== null) {
            PageView::create([
                'uuid' => (string) Str::uuid(), 'visit_id' => $visit->id, 'visitor_id' => $visitor->id, 'path' => $article->url(), 'page_type' => 'article',
                'viewable_type' => $article->getMorphClass(), 'viewable_id' => $article->id, 'viewed_at' => $at,
            ]);
        }
    }
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);
    Category::firstOrCreate(['slug' => 'markets'], ['name' => 'Markets', 'is_active' => true]);

    config()->set('newsroom.order', ['groq']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);
    Http::preventStrayRequests();
    alertAi();
});

it('alerts on a jump in visits against the same weekday, with the likely reason, once in the quiet hours', function () {
    $now = CarbonImmutable::parse('2026-12-09 15:20');

    foreach ([1, 2, 3] as $w) {
        alertVisits(40, $now->subWeeks($w)->setTime(10, 0));
        alertVisits(30, $now->subWeeks($w)->setTime(16, 0)); // after this hour: not counted
    }

    alertVisits(50, $now->setTime(9, 0));
    alertVisits(30, $now->setTime(11, 0), 'news.example');

    $r = app(AlertService::class)->run($now);
    $alert = Alert::query()->where('kind', AlertKind::VisitsUp)->sole();

    expect($r['new'])->toBeGreaterThanOrEqual(1)
        ->and($alert->title)->toContain('80 visits today (00:00–15:00), usually 40')
        ->and($alert->reason)->toBe('Most of it came from one source.')
        ->and($alert->facts['referrers'])->toBe(['news.example' => 30])
        ->and(app(AlertService::class)->run($now->addHour())['new'])->toBe(0);
});

it('stays quiet on a usual day, early in the day and without enough weeks to compare', function () {
    $now = CarbonImmutable::parse('2026-12-09 15:20');
    alertVisits(40, $now->subWeek()->setTime(10, 0));
    alertVisits(200, $now->setTime(9, 0));

    expect(collect(app(AlertService::class)->detect($now))->pluck('kind')->all())->not->toContain(AlertKind::VisitsUp);

    alertVisits(40, $now->subWeeks(2)->setTime(10, 0));
    expect(collect(app(AlertService::class)->detect($now->setTime(2, 30)))->pluck('kind')->all())->not->toContain(AlertKind::VisitsUp)
        ->and(collect(app(AlertService::class)->detect($now))->pluck('kind')->all())->toContain(AlertKind::VisitsUp);
});

it('alerts on a drop in visits', function () {
    $now = CarbonImmutable::parse('2026-12-09 15:20');

    foreach ([1, 2] as $w) {
        alertVisits(100, $now->subWeeks($w)->setTime(10, 0));
    }

    alertVisits(30, $now->setTime(10, 0));

    expect(collect(app(AlertService::class)->detect($now))->pluck('kind')->all())->toBe([AlertKind::VisitsDown]);
});

it('alerts on a new referring site and an article taking off, and sends them on Telegram', function () {
    config(['newsroom.telegram.token' => 'token', 'newsroom.telegram.chat_id' => '42', 'newsroom.telegram.alerts' => ['unusual']]);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 9]])]);
    $article = app(ArticleService::class)->create([
        'title' => 'Bitcoin tops $150,000', 'body' => '<p>Text.</p>', 'status' => ArticleStatus::Published,
        'published_at' => now()->subHours(3), 'category_id' => Category::query()->value('id'),
    ]);
    alertVisits(3, CarbonImmutable::now()->subMonth(), 'old.example');
    alertVisits(12, CarbonImmutable::now()->subMinutes(30), 'old.example');
    alertVisits(60, CarbonImmutable::now()->subMinutes(20), 'fresh.example', $article);

    $r = app(AlertService::class)->run();
    $kinds = Alert::query()->pluck('kind')->all();

    expect($kinds)->toContain(AlertKind::NewSource, AlertKind::TakingOff)
        ->and(Alert::query()->where('kind', AlertKind::NewSource)->pluck('subject')->all())->toBe(['fresh.example'])
        ->and(Alert::query()->where('kind', AlertKind::TakingOff)->sole()->url)->toBe($article->url())
        ->and($r['sent'])->toBe($r['new']);
    Http::assertSent(fn (Request $request): bool => str_contains((string) $request['text'], 'Bitcoin tops $150,000'));
});

it('alerts on falling Google impressions and on many articles held by the fact check', function () {
    foreach (range(0, 13) as $d) {
        SearchConsolePage::create(['date' => now()->subDays(1 + $d)->toDateString(), 'path' => '/markets/a', 'clicks' => 10, 'impressions' => $d < 7 ? 100 : 400, 'position' => 8]);
    }

    foreach (range(1, 5) as $i) {
        Story::create([
            'fingerprint' => "held-{$i}", 'title' => "Held story {$i}", 'status' => $i <= 4 ? StoryStatus::Held : StoryStatus::Done,
            'plan_date' => now()->toDateString(), 'error' => 'The number in the title is not in the sources.', 'found_at' => now(), 'last_seen_at' => now(), 'signals' => [],
        ]);
    }

    $kinds = collect(app(AlertService::class)->detect(CarbonImmutable::now()))->pluck('kind')->all();

    expect($kinds)->toContain(AlertKind::ImpressionsDown, AlertKind::FactCheckSpike);
});
