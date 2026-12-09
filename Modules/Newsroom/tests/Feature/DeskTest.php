<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Ai\AiClient;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\DeskService;
use Modules\Newsroom\Services\FollowUpService;
use Modules\Newsroom\Services\PageReader;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 15 steps 5 and 8: the day's plan is written and filed by the review mode; follow-ups. No real AI or web calls. */

/** Every AI call answers with the next item of $answers; none left = the model fails. */
function fakeDeskAi(array $answers): void
{
    app()->instance(AiClientFactory::class, new class($answers) extends AiClientFactory
    {
        public function __construct(public array $answers)
        {
        }

        public function make(string $provider, array $config): AiClient
        {
            $factory = $this;

            return new class($factory) implements AiClient
            {
                public function __construct(public object $factory)
                {
                }

                public function chat(string $model, array $messages, int $maxTokens, bool $json): AiReply
                {
                    if ($this->factory->answers === []) {
                        throw new \Modules\Newsroom\Ai\AiException('Rate limited.', \Modules\Newsroom\Ai\AiException::RATE_LIMIT);
                    }

                    return new AiReply((string) array_shift($this->factory->answers), 500, 500, 'stop');
                }
            };
        }
    });
}

/** The three answers of one article that passes the gate: notes, article, fact check. */
function passingArticle(): array
{
    $paragraphs = ['<p>Fed rates were held this week.</p>'];

    for ($count = 6; $count < 700; $count += 70) {
        $paragraphs[] = '<p>'.trim(str_repeat('The bank kept its policy steady again. ', 10)).'</p>';
    }

    return [
        '{"summary": "The Fed held rates.", "facts": [{"text": "Rate held at 4.25%", "source": 1}], "keywords": ["fed rates"]}',
        json_encode(['title' => 'Fed rates held at 4.25%', 'slug' => 'fed-rates-held', 'excerpt' => 'The Fed held.', 'body_html' => '<h2>Key points</h2><ul><li>Rates held</li></ul>'.implode('', $paragraphs), 'meta_title' => 'Fed rates held', 'meta_description' => 'Fed rates were held at 4.25% this week.', 'focus_keyword' => 'fed rates', 'tags' => ['Fed']]),
        '{"passed": true, "problems": []}',
    ];
}

function plannedStory(string $title, ?CarbonImmutable $publishAt, ?CarbonImmutable $day = null): Story
{
    return Story::create([
        'fingerprint' => md5($title),
        'title' => $title,
        'status' => StoryStatus::Planned,
        'type' => ArticleType::News,
        'plan_date' => ($day ?? CarbonImmutable::today())->toDateString(),
        'publish_at' => $publishAt,
        'category_id' => Category::query()->value('id'),
        'keywords' => ['fed rates'],
        'signals' => [['title' => $title, 'url' => 'https://example.com/'.md5($title), 'site' => 'example.com', 'time' => now()->subHour()->toIso8601String()]],
        'found_at' => now(),
        'last_seen_at' => now(),
    ]);
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);

    config()->set('newsroom.unsplash.access_key', null);
    config()->set('newsroom.order', ['groq']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);

    app()->instance(PageReader::class, new class extends PageReader
    {
        public function isPublicUrl(string $url): bool
        {
            return true;
        }
    });

    Http::fake(['*' => Http::response('<html><head><title>Fed holds rates</title></head><body><article>'
        .str_repeat('<p>The Federal Reserve held its benchmark rate at 4.25% on Wednesday, the central bank said in a statement.</p>', 5)
        .'</article></body></html>', 200, ['Content-Type' => 'text/html'])]);

    Category::firstOrCreate(['slug' => 'economy'], ['name' => 'Economy', 'is_active' => true]);
});

it('writes a planned story about an hour ahead and sends it for review in review mode', function () {
    app(SiteSettingsService::class)->save(['newsroom' => ['mode' => 'review']]);
    $story = plannedStory('Fed holds rates', CarbonImmutable::now()->addMinutes(40));
    $later = plannedStory('Gold hits a record', CarbonImmutable::now()->addHours(3));
    $old = plannedStory('Old story', CarbonImmutable::now()->subDay(), CarbonImmutable::yesterday());
    fakeDeskAi(passingArticle());

    $result = app(DeskService::class)->writeDue(5);

    expect($result['written'])->toBe(1)
        ->and($story->fresh()->status)->toBe(StoryStatus::Done)
        ->and($story->fresh()->article->status)->toBe(ArticleStatus::Pending)
        ->and($later->fresh()->status)->toBe(StoryStatus::Planned)
        ->and($old->fresh()->status)->toBe(StoryStatus::Skipped);
});

it('schedules the article at its planned time in full auto mode', function () {
    app(SiteSettingsService::class)->save(['newsroom' => ['mode' => 'auto']]);
    $at = CarbonImmutable::now()->addMinutes(45)->startOfMinute();
    $story = plannedStory('Fed holds rates', $at);
    fakeDeskAi(passingArticle());

    app(DeskService::class)->writeDue(5);
    $article = $story->fresh()->article;

    expect($article->status)->toBe(ArticleStatus::Scheduled)
        ->and($article->published_at->equalTo($at))->toBeTrue();
});

it('keeps the story in the plan when no AI answers', function () {
    $story = plannedStory('Fed holds rates', CarbonImmutable::now()->addMinutes(10));
    $next = plannedStory('Gold hits a record', CarbonImmutable::now()->addMinutes(20));
    fakeDeskAi([]);

    $result = app(DeskService::class)->writeDue(5);

    expect($result['waiting_for_ai'])->toBeTrue()
        ->and($result['written'] + $result['failed'])->toBe(0)
        ->and($story->fresh()->status)->toBe(StoryStatus::Planned)
        ->and($next->fresh()->status)->toBe(StoryStatus::Planned);
});

it('proposes an update when the story has new reporting, and adds it to the article', function () {
    $article = app(ArticleService::class)->create([
        'title' => 'Fed holds rates',
        'body' => "<p>The Fed held.</p>\n<h2>Sources</h2>\n<ul>\n<li><a href=\"https://a.test\">A</a></li>\n</ul>",
        'status' => ArticleStatus::Published,
        'published_at' => now()->subHours(5),
        'category_id' => Category::query()->value('id'),
    ]);
    $story = Story::create([
        'fingerprint' => 'f', 'title' => 'Fed holds rates', 'status' => StoryStatus::Done, 'article_id' => $article->id,
        'sources' => [['url' => 'https://a.test', 'title' => 'A', 'site' => 'a.test']],
        'notes' => ['facts' => [['text' => 'Rate held at 4.25%', 'source' => 1]]],
        'signals' => [
            ['title' => 'Old', 'url' => 'https://a.test', 'site' => 'a.test', 'time' => now()->subHours(6)->toIso8601String()],
            ['title' => 'Fed signals a cut', 'url' => 'https://b.test/1', 'site' => 'b.test', 'time' => now()->subHour()->toIso8601String()],
            ['title' => 'Powell speaks', 'url' => 'https://c.test/2', 'site' => 'c.test', 'time' => now()->subMinutes(30)->toIso8601String()],
        ],
        'found_at' => now()->subHours(6), 'last_seen_at' => now(),
    ]);
    fakeDeskAi([
        '{"summary": "Powell hinted at a cut.", "facts": [{"text": "Powell said a cut is possible in March", "source": 1}]}',
        '{"changed": true, "summary": "Powell said a rate cut is possible in March.", "update_html": "<p>Fed chair Jerome Powell said on Thursday that a rate cut is possible in March, according to b.test.</p>", "outdated": []}',
    ]);
    $followUps = app(FollowUpService::class);

    expect($followUps->proposeUpdates())->toBe(['checked' => 1, 'proposed' => 1, 'applied' => 0])
        ->and($story->fresh()->notes['update']['summary'])->toBe('Powell said a rate cut is possible in March.')
        // Looked at recently: not asked again.
        ->and($followUps->proposeUpdates())->toBe(['checked' => 0, 'proposed' => 0, 'applied' => 0]);

    $body = $followUps->apply($story->fresh())->fresh()->body;

    expect($body)->toStartWith('<p><em><strong>Updated ')
        ->and($body)->toContain('<h2>Update</h2>')
        ->and(strpos($body, '<h2>Update</h2>'))->toBeLessThan(strpos($body, '<h2>Sources</h2>'))
        ->and($body)->toContain('https://b.test/1')
        ->and($story->fresh()->notes)->not->toHaveKey('update')
        ->and($story->fresh()->notes['updates'])->toHaveCount(1);
});
