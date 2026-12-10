<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Ai\AiClient;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\RefreshStatus;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Refresh;
use Modules\Newsroom\Services\OpportunityService;
use Modules\Newsroom\Services\RefreshService;
use Modules\Newsroom\Services\ResearchService;
use Modules\Seo\Models\SearchConsoleQuery;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 19 step 2: opportunities from the site's Google searches. No real AI, Google or page calls. */

function opportunityAi(array $answers): void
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

                    return new AiReply((string) array_shift($this->factory->answers), 100, 100, 'stop');
                }
            };
        }
    });
}

function opportunityResearch(): void
{
    app()->instance(ResearchService::class, new class extends ResearchService
    {
        public function __construct()
        {
        }

        public function research(string $topic, array $links, array $context = [], bool $searchMore = false): array
        {
            return [
                'sources' => [['url' => 'https://news.example/fees', 'title' => 'ETF fees explained', 'site' => 'news.example', 'text' => 'Quartz zebra lantern.']],
                'notes' => ['summary' => 'Fees of index ETFs.', 'facts' => ['The average index ETF fee is 0.15%.'], 'keywords' => ['etf fees']],
                'tokens' => 0,
                'models' => [],
                'skipped' => [],
            ];
        }
    });
}

function opportunityArticle(string $title, string $body = '<p>Text about funds.</p>'): Article
{
    return app(ArticleService::class)->create([
        'title' => $title,
        'body' => $body,
        'status' => ArticleStatus::Published,
        'published_at' => now()->subDays(60),
        'category_id' => Category::query()->value('id'),
    ]);
}

function searchRow(string $path, string $query, int $impressions, float $position): void
{
    SearchConsoleQuery::create(['path' => $path, 'query' => $query, 'clicks' => 1, 'impressions' => $impressions, 'position' => $position]);
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);
    Category::firstOrCreate(['slug' => 'markets'], ['name' => 'Markets', 'is_active' => true]);

    config()->set('newsroom.order', ['groq']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);
    app(SiteSettingsService::class)->save(['newsroom' => ['enabled' => true, 'mode' => 'review', 'search' => ['enabled' => true, 'articles_per_day' => 2, 'sections_per_day' => 2]]]);
});

it('offers searches without a good page, except planned and already covered ones', function () {
    $page = opportunityArticle('Gold prices this week');
    searchRow($page->url(), 'how to buy gold etf', 120, 34.2);
    searchRow($page->url(), 'gold prices this week', 300, 25.0);
    searchRow($page->url(), 'silver price forecast', 80, 41.0);
    searchRow($page->url(), 'gold price', 500, 6.0);
    searchRow($page->url(), 'rare search', 10, 50.0);

    app(OpportunityService::class)->planArticle('silver price forecast');

    $ideas = array_column(app(OpportunityService::class)->articleIdeas(), 'query');

    expect($ideas)->toBe(['how to buy gold etf']);
});

it('plans a search as a guide or an explainer, once', function () {
    $guide = app(OpportunityService::class)->planArticle('how to buy gold etf', 120);
    $explainer = app(OpportunityService::class)->planArticle('what is a bond ladder');

    expect($guide->status)->toBe(StoryStatus::Planned)
        ->and($guide->lane)->toBe(OpportunityService::LANE)
        ->and($guide->type)->toBe(ArticleType::Guide)
        ->and($guide->keywords)->toBe(['how to buy gold etf'])
        ->and($guide->plan_date->toDateString())->toBe(now()->toDateString())
        ->and($explainer->type)->toBe(ArticleType::Explainer);

    expect(fn () => app(OpportunityService::class)->planArticle('How to buy gold ETF '))->toThrow(ValidationException::class);
});

it('offers sections for searches close to page one that the article does not answer yet', function () {
    $open = opportunityArticle('ETFs explained');
    $answered = opportunityArticle('Bond funds', '<h2>Bond fund fees</h2><p>Text.</p>');
    $refreshed = opportunityArticle('Gold funds');
    searchRow($open->url(), 'etf fees', 200, 11.0);
    searchRow($answered->url(), 'bond fund fees', 150, 9.5);
    searchRow($refreshed->url(), 'gold fund fees', 150, 9.5);
    Refresh::create(['article_id' => $refreshed->id, 'status' => RefreshStatus::Dismissed, 'reasons' => []]);

    $ideas = app(OpportunityService::class)->sectionIdeas();

    expect(array_map(fn (array $i): int => $i['article']->id, $ideas))->toBe([$open->id])
        ->and($ideas[0]['query'])->toBe('etf fees');
});

it('writes a section before the FAQ and files it like a refresh', function () {
    opportunityResearch();
    $section = '<h2>ETF fees</h2><p>'.implode(' ', array_map(fn (int $i): string => 'fee'.$i, range(1, 120))).'</p>';
    opportunityAi([
        json_encode(['add' => true, 'section_html' => $section, 'summary' => 'Adds what ETF fees cost.']),
        json_encode(['passed' => true, 'problems' => []]),
    ]);
    $article = opportunityArticle('ETFs explained', '<h2>Key points</h2><p>Intro words here.</p><h2>FAQ</h2><h3>Q?</h3><p>A.</p>');

    $this->travel(1)->minutes();
    $refresh = app(OpportunityService::class)->addSection($article, 'etf fees', 11.0, 200);

    expect($refresh->status)->toBe(RefreshStatus::Pending)
        ->and($refresh->reasons[0]['kind'])->toBe('search')
        ->and($refresh->body)->toContain('<h2>ETF fees</h2>')
        ->and(strpos($refresh->body, '<h2>ETF fees</h2>'))->toBeLessThan(strpos($refresh->body, '<h2>FAQ</h2>'))
        ->and($refresh->changes[0])->toContain('etf fees')
        ->and($refresh->title)->toBe('ETFs explained')
        ->and(app(RefreshService::class)->countSectionsSince(now()->startOfDay()))->toBe(1);

    $this->travel(1)->minutes();
    $updated = app(RefreshService::class)->apply($refresh->fresh());

    expect($updated->body)->toContain('<h2>ETF fees</h2>')
        ->and($updated->body)->toContain('Adds what ETF fees cost.')
        ->and($updated->title)->toBe('ETFs explained');
});

it('leaves the article alone when the AI says it already answers the search', function () {
    opportunityResearch();
    opportunityAi([json_encode(['add' => false, 'why' => 'Already answered in Key points.'])]);
    $article = opportunityArticle('ETFs explained');

    $refresh = app(OpportunityService::class)->addSection($article, 'etf fees');

    expect($refresh->status)->toBe(RefreshStatus::Skipped)
        ->and($refresh->error)->toBe('Already answered in Key points.');
});

it('plans new articles up to the daily limit in the morning run', function () {
    app(SiteSettingsService::class)->save(['newsroom' => ['search' => ['enabled' => true, 'articles_per_day' => 1, 'sections_per_day' => 0]]]);
    $page = opportunityArticle('Gold prices this week');
    searchRow($page->url(), 'how to buy gold etf', 120, 34.2);
    searchRow($page->url(), 'silver price forecast', 80, 41.0);

    expect(app(OpportunityService::class)->run())->toBe(['planned' => 1, 'sections' => 0])
        ->and(app(OpportunityService::class)->run())->toBe(['planned' => 0, 'sections' => 0]);
});
