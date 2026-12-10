<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Analytics\Models\PageView;
use Modules\Analytics\Models\Visit;
use Modules\Analytics\Models\Visitor;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\HeadlineTestStatus;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\HeadlineTest;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\HeadlineTestService;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 19 step 3: headline tests. No AI calls (the second headline is given or comes from the writer's options). */

function headlineArticle(string $title = 'Gold rises as the dollar slips'): Article
{
    return app(ArticleService::class)->create([
        'title' => $title,
        'body' => '<p>Text.</p>',
        'status' => ArticleStatus::Published,
        'published_at' => now()->subHours(3),
        'category_id' => Category::query()->value('id'),
    ]);
}

/**
 * $visits visits at $at: each views the home page, and the first $clicks of them then open the article.
 */
function headlineTraffic(Article $article, CarbonImmutable $at, int $visits, int $clicks): void
{
    for ($i = 0; $i < $visits; $i++) {
        $visitor = Visitor::create(['visitor_hash' => hash('sha256', Str::random(20)), 'first_seen_at' => $at, 'last_seen_at' => $at]);
        $visit = Visit::create(['visitor_id' => $visitor->id, 'started_at' => $at, 'last_activity_at' => $at, 'source_type' => 'direct']);
        PageView::create(['uuid' => (string) Str::uuid(), 'visit_id' => $visit->id, 'visitor_id' => $visitor->id, 'path' => '/', 'page_type' => 'home', 'viewed_at' => $at]);

        if ($i < $clicks) {
            PageView::create([
                'uuid' => (string) Str::uuid(), 'visit_id' => $visit->id, 'visitor_id' => $visitor->id, 'path' => $article->url(), 'page_type' => 'article',
                'viewable_type' => $article->getMorphClass(), 'viewable_id' => $article->id, 'viewed_at' => $at->addSeconds(30),
            ]);
        }
    }
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);
    Category::firstOrCreate(['slug' => 'markets'], ['name' => 'Markets', 'is_active' => true]);
    app(SiteSettingsService::class)->save(['newsroom' => ['enabled' => true, 'headline_tests' => ['enabled' => false, 'days' => 2, 'at_once' => 5]]]);
});

it('takes turns quietly and keeps the headline readers click more', function () {
    $article = headlineArticle();
    $updated = $article->fresh()->updated_at;
    $start = CarbonImmutable::now();
    $test = app(HeadlineTestService::class)->start($article, 'Gold climbs 2% as the dollar slips to a two-week low', $start);

    // Day 1: A shows; 100 home views, 10 clicks.
    headlineTraffic($article, $start->addHours(5), 100, 10);
    $r = app(HeadlineTestService::class)->run($start->addDay());

    expect($r['switched'])->toBe(1)
        ->and($article->fresh()->title)->toBe('Gold climbs 2% as the dollar slips to a two-week low')
        ->and($article->fresh()->url())->toBe($article->url())
        ->and($article->fresh()->updated_at->equalTo($updated))->toBeTrue();

    // Day 2: B shows; 100 home views, 20 clicks.
    headlineTraffic($article, $start->addDay()->addHours(5), 100, 20);
    $r = app(HeadlineTestService::class)->run($start->addDays(2));

    $test->refresh();
    expect($r['decided'])->toBe(1)
        ->and($test->status)->toBe(HeadlineTestStatus::Done)
        ->and($test->winner)->toBe('b')
        ->and($test->result)->toStartWith('Clear winner')
        ->and(HeadlineTestService::rates($test))->toBe(['a' => 10.0, 'b' => 20.0, 'clicks' => 30])
        ->and($article->fresh()->title)->toBe('Gold climbs 2% as the dollar slips to a two-week low')
        ->and(app(HeadlineTestService::class)->lessons())->toBe(['"Gold climbs 2% as the dollar slips to a two-week low" beat "Gold rises as the dollar slips"']);
});

it('keeps the original headline without enough clicks', function () {
    $article = headlineArticle();
    $start = CarbonImmutable::now();
    $test = app(HeadlineTestService::class)->start($article, 'Another headline for the gold story', $start);

    headlineTraffic($article, $start->addHours(5), 20, 2);
    app(HeadlineTestService::class)->run($start->addDay());
    headlineTraffic($article, $start->addDay()->addHours(5), 20, 6);
    app(HeadlineTestService::class)->run($start->addDays(2));

    expect($test->fresh()->winner)->toBe('a')
        ->and($test->fresh()->result)->toStartWith('Not enough data')
        ->and($article->fresh()->title)->toBe('Gold rises as the dollar slips')
        ->and(app(HeadlineTestService::class)->lessons())->toBe([]);
});

it('stops a test by hand or when an editor changes the headline', function () {
    $article = headlineArticle();
    $start = CarbonImmutable::now();
    $test = app(HeadlineTestService::class)->start($article, 'Another headline for the gold story', $start);
    app(HeadlineTestService::class)->run($start->addDay());
    expect($article->fresh()->title)->toBe('Another headline for the gold story');

    app(HeadlineTestService::class)->stop($test->fresh());
    expect($article->fresh()->title)->toBe('Gold rises as the dollar slips')
        ->and($test->fresh()->status)->toBe(HeadlineTestStatus::Stopped);

    $other = headlineArticle('Silver slides on strong jobs data');
    $second = app(HeadlineTestService::class)->start($other, 'Silver falls after a strong jobs report', $start);
    app(ArticleService::class)->update($other->fresh(), ['title' => 'Edited by a person', 'slug' => $other->slug]);
    $r = app(HeadlineTestService::class)->run($start->addDay());

    expect($r['stopped'])->toBe(1)
        ->and($second->fresh()->status)->toBe(HeadlineTestStatus::Stopped)
        ->and($other->fresh()->title)->toBe('Edited by a person');
});

it('refuses a second test, a draft, or a test without a second headline', function () {
    $article = headlineArticle();
    app(HeadlineTestService::class)->start($article, 'Another headline for the gold story');

    expect(fn () => app(HeadlineTestService::class)->start($article->fresh(), 'Third headline for the gold story'))->toThrow(ValidationException::class)
        ->and(fn () => app(HeadlineTestService::class)->start($article->fresh(), 'gold rises as the dollar slips'))->toThrow(ValidationException::class);

    $draft = app(ArticleService::class)->create(['title' => 'Draft story', 'body' => '<p>Text.</p>', 'status' => ArticleStatus::Draft, 'category_id' => Category::query()->value('id')]);
    expect(fn () => app(HeadlineTestService::class)->start($draft, 'A headline'))->toThrow(ValidationException::class);
});

it('starts tests for new newsroom articles with a runner-up headline when switched on', function () {
    app(SiteSettingsService::class)->save(['newsroom' => ['headline_tests' => ['enabled' => true, 'days' => 2, 'at_once' => 5]]]);
    $article = headlineArticle();
    Story::create([
        'fingerprint' => 'h-1', 'title' => $article->title, 'status' => StoryStatus::Done, 'type' => ArticleType::News, 'article_id' => $article->id,
        'notes' => ['headlines' => [['title' => 'Gold rises as the dollar slips', 'score' => 8], ['title' => 'Gold gains 1% while the dollar weakens', 'score' => 7]]],
    ]);
    $plain = headlineArticle('A story without options');
    Story::create(['fingerprint' => 'h-2', 'title' => $plain->title, 'status' => StoryStatus::Done, 'type' => ArticleType::News, 'article_id' => $plain->id, 'notes' => []]);

    $r = app(HeadlineTestService::class)->run();

    expect($r['started'])->toBe(1)
        ->and(HeadlineTest::query()->sole()->title_b)->toBe('Gold gains 1% while the dollar weakens')
        ->and(app(HeadlineTestService::class)->run()['started'])->toBe(0);
});
