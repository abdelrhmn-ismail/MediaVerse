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
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\FastLaneService;
use Modules\Newsroom\Services\PageReader;
use Modules\Newsroom\Services\WriterService;
use Modules\Seo\Services\StructuredDataService;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 17 step 2: the fast lane for rising stories, "Developing" and live blog data. No real AI or web calls. */

function fakeFastAi(array $answers): void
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
                    return new AiReply((string) array_shift($this->factory->answers), 400, 400, 'stop');
                }
            };
        }
    });
}

function breakingPiece(): array
{
    $paragraphs = ['<p>Fed rates were cut this afternoon.</p>'];

    for ($count = 6; $count < 420; $count += 70) {
        $paragraphs[] = '<p>'.trim(str_repeat('The bank moved its policy rate lower. ', 10)).'</p>';
    }

    return [
        '{"summary": "The Fed cut rates.", "facts": [{"text": "Rate cut to 4%", "source": 1}], "keywords": ["fed rates"]}',
        json_encode(['title' => 'Fed rates cut in a surprise move', 'slug' => 'fed-rates-cut', 'excerpt' => 'The Fed cut.', 'body_html' => '<h2>Key points</h2><ul><li>Rates cut</li></ul>'.implode('', $paragraphs), 'meta_title' => 'Fed rates cut', 'meta_description' => 'Fed rates were cut in a surprise move this afternoon.', 'focus_keyword' => 'fed rates', 'tags' => ['Fed']]),
        '{"passed": true, "problems": []}',
    ];
}

function risingStory(): Story
{
    return Story::create([
        'fingerprint' => 'rising', 'title' => 'Fed cuts rates in a surprise move', 'status' => StoryStatus::New,
        'score' => 85, 'niche_fit' => 9, 'growth' => 4, 'rising_at' => now()->subMinutes(10),
        'category_id' => Category::query()->value('id'),
        'signals' => [['title' => 'Fed cuts rates', 'url' => 'https://example.com/fed', 'site' => 'example.com', 'time' => now()->subMinutes(20)->toIso8601String()]],
        'found_at' => now(), 'last_seen_at' => now(),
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

    Http::fake(['*' => Http::response('<html><head><title>Fed cuts</title></head><body><article>'
        .str_repeat('<p>The Federal Reserve cut its benchmark rate to 4% on Wednesday, the central bank said in a statement.</p>', 5)
        .'</article></body></html>', 200, ['Content-Type' => 'text/html'])]);

    Category::firstOrCreate(['slug' => 'economy'], ['name' => 'Economy', 'is_active' => true]);
});

it('writes a rising story at once as a short "Developing" piece, published in full auto', function () {
    app(SiteSettingsService::class)->save(['newsroom' => ['mode' => 'auto', 'fast_lane_per_day' => 2]]);
    $story = risingStory();
    fakeFastAi(breakingPiece());

    $result = app(FastLaneService::class)->run();
    $story->refresh();

    expect($result['written'])->toBe(1)
        ->and($story->lane)->toBe(WriterService::FAST_LANE)
        ->and($story->plan_date->isToday())->toBeTrue()
        ->and($story->article->status)->toBe(ArticleStatus::Published)
        ->and($story->article->is_breaking)->toBeTrue();
});

it('stays off when the site allows no breaking stories, and after the day\'s fast-lane limit', function () {
    app(SiteSettingsService::class)->save(['newsroom' => ['fast_lane_per_day' => 0]]);
    risingStory();

    expect(app(FastLaneService::class)->run()['written'])->toBe(0);

    app(SiteSettingsService::class)->save(['newsroom' => ['fast_lane_per_day' => 1]]);
    Story::create(['fingerprint' => 'done', 'title' => 'Earlier breaking', 'status' => StoryStatus::Done, 'lane' => WriterService::FAST_LANE, 'plan_date' => today()->toDateString(), 'found_at' => now()]);

    expect(app(FastLaneService::class)->run()['written'])->toBe(0);
});

it('ends "Developing" after twelve hours, and shows updates as a live blog until then', function () {
    $article = app(ArticleService::class)->create([
        'title' => 'Fed cuts rates',
        'body' => "<p><em><strong>Updated December 9, 2026, 18:30 UTC:</strong> Powell said more cuts may follow.</em></p>\n<p>The Fed cut.</p>",
        'status' => ArticleStatus::Published,
        'published_at' => CarbonImmutable::now()->subHours(13),
        'is_breaking' => true,
        'category_id' => Category::query()->value('id'),
    ]);
    Story::create(['fingerprint' => 'dev', 'title' => 'Fed cuts rates', 'status' => StoryStatus::Done, 'lane' => WriterService::FAST_LANE, 'article_id' => $article->id, 'found_at' => now()]);

    $node = app(StructuredDataService::class)->article($article->fresh())[1];

    expect($node['@type'])->toBe('LiveBlogPosting')
        ->and($node['liveBlogUpdate'][0]['headline'])->toBe('Powell said more cuts may follow.')
        ->and($node['liveBlogUpdate'][0]['datePublished'])->toBe('2026-12-09T18:30:00+00:00');

    expect(app(FastLaneService::class)->endDeveloping())->toBe(1)
        ->and($article->fresh()->is_breaking)->toBeFalse()
        ->and(app(StructuredDataService::class)->article($article->fresh())[1]['@type'])->toBe('NewsArticle');
});
