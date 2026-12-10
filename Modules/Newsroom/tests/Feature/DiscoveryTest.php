<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Ai\AiClient;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Enums\SourceType;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Source;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\DiscoveryService;
use Modules\Newsroom\Services\TrendsService;
use Modules\Newsroom\Support\Headline;

/** Phase 15 step 3: discovery from news feeds and Google Trends. No real AI or web calls. */

function rssFeed(array $titles): string
{
    $items = '';
    foreach ($titles as $i => $title) {
        $items .= '<item><title>'.e($title).'</title><link>https://outlet.test/'.md5($title).'</link><pubDate>'.now()->subHours($i + 1)->toRfc2822String().'</pubDate></item>';
    }

    return '<?xml version="1.0"?><rss version="2.0"><channel><title>Feed</title>'.$items.'</channel></rss>';
}

function trendsFeed(): string
{
    return '<?xml version="1.0"?><rss xmlns:ht="https://trends.google.com/trending/rss" version="2.0"><channel>'
        .'<item><title>tax brackets 2027</title><ht:approx_traffic>5K+</ht:approx_traffic><pubDate>'.now()->subHour()->toRfc2822String().'</pubDate>'
        .'<ht:news_item><ht:news_item_title>IRS adjusts 2027 tax brackets for inflation</ht:news_item_title><ht:news_item_url>https://irs-news.test/a</ht:news_item_url><ht:news_item_source>Tax Daily</ht:news_item_source></ht:news_item>'
        .'</item></channel></rss>';
}

/** The AI rates every story 8, except stories about "celebrity" (1). */
function fakeRatingAi(): void
{
    app()->instance(AiClientFactory::class, new class extends AiClientFactory
    {
        public function __construct()
        {
        }

        public function make(string $provider, array $config): AiClient
        {
            return new class implements AiClient
            {
                public function chat(string $model, array $messages, int $maxTokens, bool $json): AiReply
                {
                    preg_match_all('/^(\d+)\. (.*)$/m', $messages[1]['content'], $m, PREG_SET_ORDER);
                    $ratings = array_map(static fn (array $line): array => ['n' => (int) $line[1], 'fit' => str_contains(strtolower($line[2]), 'celebrity') ? 1 : 8], $m);

                    return new AiReply(json_encode(['ratings' => $ratings]), 100, 100, 'stop');
                }
            };
        }
    });
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business]);
    tenancy()->initialize($this->site);

    config()->set('newsroom.order', ['groq']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);
    config()->set('newsroom.discovery.google_trends', true);

    Source::create(['name' => 'Outlet A', 'type' => SourceType::Rss, 'url' => 'https://a.test/rss', 'is_active' => true]);
    Source::create(['name' => 'Outlet B', 'type' => SourceType::Rss, 'url' => 'https://b.test/rss', 'is_active' => true]);

    Http::fake([
        'a.test/*' => Http::response(rssFeed(['Fed holds interest rates steady in December meeting', 'Celebrity buys a yacht', 'IRS 2027 tax brackets adjusted for inflation'])),
        'b.test/*' => Http::response(rssFeed(['Fed holds interest rates steady as inflation cools', 'Oil prices climb on supply worries'])),
        'trends.google.com/*' => Http::response(trendsFeed()),
    ]);

    fakeRatingAi();
});

it('compares headlines by meaningful words', function () {
    expect(Headline::sameStory(Headline::words('Fed holds interest rates steady'), Headline::words('The Fed holds rates steady as inflation cools')))->toBeTrue()
        ->and(Headline::sameStory(Headline::words('Bitcoin price falls'), Headline::words('Gold price falls')))->toBeFalse()
        ->and(TrendsService::volume('2K+'))->toBe(2000)
        ->and(TrendsService::volume('1M+'))->toBe(1000000);
});

it('groups items about the same story, rates them and skips off-topic ones', function () {
    $result = app(DiscoveryService::class)->discover();

    $fed = Story::where('title', 'like', 'Fed holds%')->sole();
    expect($fed->source_count)->toBe(2)
        ->and($fed->status)->toBe(StoryStatus::New)
        ->and($fed->niche_fit)->toBe(8)
        ->and(count($fed->signals))->toBe(2);

    // The trend and the feed item about tax brackets are one story, with the trend's search volume.
    $tax = Story::where('search_volume', 5000)->sole();
    expect($tax->source_count)->toBe(2)
        ->and($tax->score)->toBeGreaterThan($fed->score - 30);

    expect(Story::where('title', 'Celebrity buys a yacht')->sole()->status)->toBe(StoryStatus::Skipped)
        ->and($result['off_topic'])->toBe(1);
});

it('adds new items to stories found earlier instead of creating them again', function () {
    app(DiscoveryService::class)->discover();
    $count = Story::count();

    $result = app(DiscoveryService::class)->discover();

    expect(Story::count())->toBe($count)
        ->and($result['new'])->toBe(0)
        ->and($result['updated'])->toBeGreaterThan(0);
});

it('skips stories the site already covered', function () {
    app(ArticleService::class)->create([
        'title' => 'Oil prices climb as supply worries grow',
        'body' => '<p>x</p>',
        'category_id' => Category::query()->value('id'),
    ]);

    app(DiscoveryService::class)->discover();

    $oil = Story::where('title', 'like', 'Oil prices%')->sole();
    expect($oil->status)->toBe(StoryStatus::Skipped)
        ->and($oil->error)->toContain('Already covered');
});

it('keeps stories unrated when no AI answers, and rates them on the next run', function () {
    config()->set('newsroom.providers.groq.key', null);

    app(DiscoveryService::class)->discover();
    expect(Story::whereNull('niche_fit')->where('status', StoryStatus::New)->count())->toBeGreaterThan(0);

    config()->set('newsroom.providers.groq.key', 'k');
    app(DiscoveryService::class)->discover();

    expect(Story::where('status', StoryStatus::New)->whereNull('niche_fit')->count())->toBe(0);
});

it('keeps only the main words of a long topic for the feed and GDELT search', function () {
    expect(\Modules\Newsroom\Services\FeedService::keywords('Bitcoin price moves this week and what is driving them'))
        ->toBe(['bitcoin', 'price', 'moves', 'driving']);
});
