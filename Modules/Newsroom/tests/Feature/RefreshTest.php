<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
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
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\RefreshService;
use Modules\Newsroom\Services\ResearchService;
use Modules\Newsroom\Services\WriterService;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 19 step 1: refreshes of old articles. No real AI, feed or page calls. */

function refreshAi(array $answers): void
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

/** Research that returns two fresh sources without reading any page. */
function refreshResearch(bool $found = true): void
{
    app()->instance(ResearchService::class, new class($found) extends ResearchService
    {
        public function __construct(public bool $found)
        {
        }

        public function research(string $topic, array $links, array $context = [], bool $searchMore = false): array
        {
            return [
                'sources' => $this->found ? [
                    ['url' => 'https://news.example/etf-flows', 'title' => 'ETF flows hit a record', 'site' => 'news.example', 'text' => 'Zebra quartz violin.'],
                    ['url' => 'https://wire.example/etf-fees', 'title' => 'Fees keep falling', 'site' => 'wire.example', 'text' => 'Marble lantern harbor.'],
                ] : [],
                'notes' => ['summary' => 'Record ETF inflows this year.', 'facts' => ['US ETF assets passed $11 trillion.'], 'keywords' => ['etf']],
                'tokens' => 0,
                'models' => [],
                'skipped' => [],
            ];
        }
    });
}

/** About $words distinct words of plain text, so no 8-word phrase matches a source. */
function refreshText(int $words): string
{
    $out = [];

    for ($i = 0; $i < $words; $i++) {
        $out[] = 'word'.$i;
    }

    return implode(' ', $out);
}

function refreshArticle(string $title, string $publishedAt, string $body = ''): Article
{
    return app(ArticleService::class)->create([
        'title' => $title,
        'body' => $body !== '' ? $body : '<h2>Key points</h2><ul><li>One.</li></ul><p>'.refreshText(350).'</p>',
        'status' => ArticleStatus::Published,
        'published_at' => $publishedAt,
        'category_id' => Category::query()->value('id'),
    ]);
}

function refreshAnswer(array $overrides = []): string
{
    return json_encode([
        'refresh' => true,
        'title' => 'What is an ETF and how does it work',
        'excerpt' => 'A plain guide to exchange-traded funds.',
        'body_html' => '<h2>Key points</h2><ul><li>US ETF assets passed $11 trillion.</li></ul><p>'.refreshText(380).' <a href="/markets/old-link">old link</a> <a href="/made-up">made up</a></p>',
        'meta_title' => 'What is an ETF?',
        'meta_description' => 'How exchange-traded funds work.',
        'focus_keyword' => 'what is an etf',
        'summary' => 'Adds this year\'s asset figure.',
        'changes' => ['Updated the asset figure', 'Removed the year from the headline'],
        ...$overrides,
    ]);
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);
    Category::firstOrCreate(['slug' => 'markets'], ['name' => 'Markets', 'is_active' => true]);

    config()->set('newsroom.order', ['groq']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);
    app(SiteSettingsService::class)->save(['newsroom' => ['enabled' => true, 'mode' => 'review', 'refresh' => ['enabled' => true, 'per_day' => 3]]]);
});

it('splits an article into its own text and its sources', function () {
    $html = '<p><em><strong>Updated May 1, 2026:</strong> Old note.</em></p>'
        ."\n<h2>Key points</h2><p>Text.</p>"
        ."\n<h2>Prices at publication</h2><table><tr><td>BTC</td></tr></table>"
        ."\n<p><em>".WriterService::DISCLAIMER.'</em></p>'
        ."\n<h2>Sources</h2>\n<ul>\n<li><a href=\"https://a.example/x\" rel=\"nofollow noopener\" target=\"_blank\">Story A — a.example</a></li>\n<li><a href=\"https://b.example/y\">b.example</a></li>\n</ul>";

    [$main, $sources] = RefreshService::split($html);

    expect($main)->toBe('<h2>Key points</h2><p>Text.</p>')
        ->and($sources)->toBe([
            ['url' => 'https://a.example/x', 'title' => 'Story A', 'site' => 'a.example'],
            ['url' => 'https://b.example/y', 'title' => '', 'site' => 'b.example'],
        ]);
});

it('picks old articles with a past year and leaves young, dated and recently refreshed ones alone', function () {
    $lastYear = now()->year - 1;
    $old = refreshArticle("Best ETFs for {$lastYear}", now()->subDays(90)->toDateTimeString());
    refreshArticle("ETF guide for {$lastYear}", now()->subDays(5)->toDateTimeString());
    $news = refreshArticle("Fed holds rates in {$lastYear}", now()->subDays(90)->toDateTimeString());
    Story::create(['title' => $news->title, 'fingerprint' => 'news-1', 'status' => StoryStatus::Done, 'type' => ArticleType::News, 'article_id' => $news->id]);
    $done = refreshArticle("Bond basics {$lastYear}", now()->subDays(90)->toDateTimeString());
    Refresh::create(['article_id' => $done->id, 'status' => RefreshStatus::Dismissed, 'reasons' => []]);

    $candidates = app(RefreshService::class)->candidates(10);

    expect(array_map(fn (array $c): int => $c['article']->id, $candidates))->toBe([$old->id])
        ->and($candidates[0]['reasons'][0]['kind'])->toBe('year');
});

it('writes a refresh that waits for an editor, then applies it with the same URL', function () {
    refreshResearch();
    refreshAi([refreshAnswer(), json_encode(['passed' => true, 'problems' => []])]);

    $body = '<h2>Key points</h2><ul><li>One.</li></ul><p>'.refreshText(350).' <a href="/markets/old-link">old link</a></p>'
        ."\n<h2>Sources</h2>\n<ul>\n<li><a href=\"https://sec.example/etfs\" rel=\"nofollow noopener\" target=\"_blank\">ETFs — sec.example</a></li>\n</ul>";
    $article = refreshArticle('What is an ETF and how does it work in 2025', now()->subDays(200)->toDateTimeString(), $body);
    $url = $article->url();

    $this->travel(1)->minutes();
    $refresh = app(RefreshService::class)->refresh($article, [['kind' => 'year', 'detail' => 'The title names a past year.']]);

    expect($refresh->status)->toBe(RefreshStatus::Pending)
        ->and($refresh->changes)->toHaveCount(2)
        ->and($refresh->sources)->toHaveCount(2)
        ->and($refresh->body)->toContain('href="/markets/old-link"')
        ->and($refresh->body)->not->toContain('/made-up')
        ->and($article->fresh()->title)->toBe('What is an ETF and how does it work in 2025');

    $this->travel(1)->minutes();
    $updated = app(RefreshService::class)->apply($refresh->fresh());

    expect($updated->url())->toBe($url)
        ->and($updated->title)->toBe('What is an ETF and how does it work')
        ->and($updated->body)->toStartWith('<p><em><strong>Updated ')
        ->and($updated->body)->toContain('Adds this year')
        ->and($updated->body)->toContain('https://news.example/etf-flows')
        ->and($updated->body)->toContain('https://sec.example/etfs')
        ->and($updated->body)->toContain(WriterService::DISCLAIMER)
        ->and($updated->fresh()->seo->meta_title)->toBe('What is an ETF?')
        ->and($updated->fresh()->seo->focus_keyword)->toBe('what is an etf')
        ->and($refresh->fresh()->status)->toBe(RefreshStatus::Applied);
});

it('applies a clean refresh on its own in automatic mode', function () {
    app(SiteSettingsService::class)->save(['newsroom' => ['mode' => 'auto']]);
    refreshResearch();
    refreshAi([refreshAnswer(), json_encode(['passed' => true, 'problems' => []])]);
    $article = refreshArticle('What is an ETF in 2025', now()->subDays(200)->toDateTimeString());

    $this->travel(1)->minutes();
    $refresh = app(RefreshService::class)->refresh($article);

    expect($refresh->fresh()->status)->toBe(RefreshStatus::Applied)
        ->and($article->fresh()->title)->toBe('What is an ETF and how does it work');
});

it('leaves an article alone when the AI finds nothing worth changing, and fails without sources', function () {
    refreshResearch();
    refreshAi([json_encode(['refresh' => false, 'why' => 'A dated report of a past event.'])]);
    $article = refreshArticle('Old report', now()->subDays(200)->toDateTimeString());

    $skipped = app(RefreshService::class)->refresh($article);

    expect($skipped->status)->toBe(RefreshStatus::Skipped)
        ->and($skipped->error)->toBe('A dated report of a past event.');

    refreshResearch(false);
    $failed = app(RefreshService::class)->refresh($article);

    expect($failed->status)->toBe(RefreshStatus::Failed)
        ->and($failed->error)->toContain('No fresh sources');
});

it('will not apply a refresh over an editor\'s later change', function () {
    refreshResearch();
    refreshAi([refreshAnswer(), json_encode(['passed' => true, 'problems' => []])]);
    $article = refreshArticle('What is an ETF in 2025', now()->subDays(200)->toDateTimeString());

    $this->travel(1)->minutes();
    $refresh = app(RefreshService::class)->refresh($article);

    $this->travel(1)->minutes();
    app(ArticleService::class)->update($article->fresh(), ['excerpt' => 'Edited by a person.']);

    expect(fn () => app(RefreshService::class)->apply($refresh->fresh()))->toThrow(ValidationException::class);
});

it('keeps to the daily limit', function () {
    app(SiteSettingsService::class)->save(['newsroom' => ['refresh' => ['enabled' => true, 'per_day' => 1]]]);
    $lastYear = now()->year - 1;
    refreshArticle("Best ETFs for {$lastYear}", now()->subDays(90)->toDateTimeString());
    $other = refreshArticle('Something else', now()->subDays(90)->toDateTimeString());
    Refresh::create(['article_id' => $other->id, 'status' => RefreshStatus::Skipped, 'reasons' => []]);

    expect(app(RefreshService::class)->run())->toBe(['looked_at' => 0, 'written' => 0, 'applied' => 0, 'skipped' => 0, 'failed' => 0]);
});

it('does not change an article\'s updated time when it is viewed', function () {
    $article = refreshArticle('Viewed article', now()->subDays(3)->toDateTimeString());
    $before = $article->fresh()->updated_at;

    Carbon::setTestNow(now()->addHour());
    app(ArticleService::class)->recordView($article->id);
    Carbon::setTestNow();

    expect($article->fresh()->views_count)->toBe(1)
        ->and($article->fresh()->updated_at->equalTo($before))->toBeTrue();
});
