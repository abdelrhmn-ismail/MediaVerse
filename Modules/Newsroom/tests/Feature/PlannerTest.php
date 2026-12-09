<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Models\Category;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Ai\AiClient;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\PlannerService;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 15 step 4: the daily planner. No real AI calls. */

/** The AI answers with this plan (rows as the planner expects them). */
function fakePlanAi(array $rows): void
{
    app()->instance(AiClientFactory::class, new class($rows) extends AiClientFactory
    {
        public function __construct(private array $rows)
        {
        }

        public function make(string $provider, array $config): AiClient
        {
            return new class($this->rows) implements AiClient
            {
                public function __construct(private array $rows)
                {
                }

                public function chat(string $model, array $messages, int $maxTokens, bool $json): AiReply
                {
                    return new AiReply(json_encode(['plan' => $this->rows]), 100, 100, 'stop');
                }
            };
        }
    });
}

function plannerStory(string $title, int $score): Story
{
    return Story::create([
        'fingerprint' => md5($title),
        'title' => $title,
        'status' => StoryStatus::New,
        'score' => $score,
        'niche_fit' => 8,
        'signals' => [['title' => $title, 'url' => 'https://x.test/'.md5($title), 'site' => 'X']],
        'source_count' => 2,
        'found_at' => now(),
        'last_seen_at' => now(),
    ]);
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business]);
    tenancy()->initialize($this->site);

    config()->set('newsroom.order', ['groq']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);

    app(SiteSettingsService::class)->save(['newsroom' => ['daily_min' => 5, 'daily_max' => 8, 'publish_from' => '07:00', 'publish_until' => '22:00']]);

    // A Business site starts with its niche's default categories (Markets, Stocks, ETFs, ...): plan from these two only.
    Category::query()->whereNotNull('parent_id')->delete();
    Category::query()->delete();

    $this->markets = Category::create(['name' => 'Markets', 'slug' => 'markets', 'is_active' => true]);
    $this->stocks = Category::create(['name' => 'Stocks', 'slug' => 'stocks', 'parent_id' => $this->markets->id, 'is_active' => true]);
});

it('plans a head start before the publishing hours and the rest through the day', function () {
    $planner = app(PlannerService::class);

    expect($planner->dueBy(CarbonImmutable::today()->setTime(5, 0), 8))->toBe(2)
        ->and($planner->dueBy(CarbonImmutable::today()->setTime(14, 0), 8))->toBeGreaterThan(2)->toBeLessThan(8)
        ->and($planner->dueBy(CarbonImmutable::today()->setTime(21, 30), 8))->toBe(8);
});

it('plans the stories the AI editor picks, with type, angle, category and times', function () {
    $fed = plannerStory('Fed holds interest rates steady', 80);
    $oil = plannerStory('Oil prices climb on supply worries', 70);
    plannerStory('Small story nobody needs', 20);

    fakePlanAi([
        ['n' => 1, 'title' => 'Fed holds interest rates', 'type' => 'analysis', 'angle' => 'What the pause means for borrowers.', 'category_id' => $this->markets->id, 'keywords' => ['fed', 'rates']],
        ['n' => 2, 'title' => 'Oil prices climb', 'type' => 'news', 'angle' => 'Why supply matters.', 'category_id' => 999, 'keywords' => ['oil']],
    ]);

    $r = app(PlannerService::class)->plan(wholeDay: true, now: CarbonImmutable::today()->setTime(9, 0));

    expect($r['planned'])->toBe(2)->and($r['by_ai'])->toBeTrue();

    $fed->refresh();
    expect($fed->status)->toBe(StoryStatus::Planned)
        ->and($fed->type)->toBe(ArticleType::Analysis)
        ->and($fed->category_id)->toBe($this->markets->id)
        ->and($fed->plan_date->isToday())->toBeTrue()
        ->and($fed->publish_at)->not->toBeNull();

    // An unknown category id is dropped: the writer picks one.
    expect($oil->refresh()->category_id)->toBeNull();
});

it('finds the right story when the AI shifts the numbers', function () {
    $fed = plannerStory('Fed holds interest rates steady', 80);
    $oil = plannerStory('Oil prices climb on supply worries', 70);

    // Row 1 talks about oil although story 1 is the Fed.
    fakePlanAi([['n' => 1, 'title' => 'Oil prices climb on supply', 'type' => 'news', 'angle' => 'Supply.', 'category_id' => null]]);

    app(PlannerService::class)->plan(wholeDay: true, now: CarbonImmutable::today()->setTime(9, 0));

    expect($oil->refresh()->status)->toBe(StoryStatus::Planned)
        ->and($oil->angle)->toBe('Supply.')
        ->and($fed->refresh()->status)->toBe(StoryStatus::New);
});

it('makes a new sub-category only when three stories need it and it is not a duplicate', function () {
    $etf = fn (string $title, int $n) => ['n' => $n, 'title' => $title, 'type' => 'news', 'angle' => 'x', 'category_id' => $this->markets->id, 'new_category' => ['name' => 'ETFs', 'parent_id' => $this->markets->id]];

    $stories = [plannerStory('ETF inflows hit record', 90), plannerStory('Bitcoin ETF fees cut again', 85), plannerStory('Bond ETF sees outflows', 80)];
    fakePlanAi([$etf('ETF inflows hit record', 1), $etf('Bitcoin ETF fees cut again', 2), $etf('Bond ETF sees outflows', 3)]);

    $r = app(PlannerService::class)->plan(wholeDay: true, now: CarbonImmutable::today()->setTime(9, 0));
    $category = Category::where('name', 'ETFs')->first();

    expect($r['new_categories'])->toBe(['Markets › ETFs'])
        ->and($category->parent_id)->toBe($this->markets->id)
        ->and($category->show_in_menu)->toBeFalse()
        ->and($stories[0]->refresh()->category_id)->toBe($category->id);

    // "ETF" is the same as "ETFs": no second category.
    expect(app(PlannerService::class)->nearDuplicate('ETF', Category::all()))->not->toBeNull()
        ->and(app(PlannerService::class)->nearDuplicate('Commodities', Category::all()))->toBeNull();
});

it('does not make a category for fewer than three stories, and uses the parent instead', function () {
    $story = plannerStory('Gold miners rally', 90);
    fakePlanAi([['n' => 1, 'title' => 'Gold miners rally', 'type' => 'news', 'angle' => 'x', 'category_id' => null, 'new_category' => ['name' => 'Mining', 'parent_id' => $this->markets->id]]]);

    $r = app(PlannerService::class)->plan(wholeDay: true, now: CarbonImmutable::today()->setTime(9, 0));

    expect($r['new_categories'])->toBe([])
        ->and(Category::where('name', 'Mining')->exists())->toBeFalse()
        ->and($story->refresh()->category_id)->toBe($this->markets->id);
});

it('stays inside the daily maximum and the AI allowance', function () {
    foreach (range(1, 12) as $i) {
        plannerStory("Story number {$i} about markets", 100 - $i);
    }

    // No AI answer: the best-scored stories are planned as news, up to the daily maximum (8).
    config()->set('newsroom.providers.groq.key', null);
    $r = app(PlannerService::class)->plan(wholeDay: true, now: CarbonImmutable::today()->setTime(9, 0));

    expect($r['planned'])->toBe(8)->and($r['by_ai'])->toBeFalse()
        ->and(Story::where('status', StoryStatus::Planned)->where('type', ArticleType::News)->count())->toBe(8);

    expect(app(PlannerService::class)->plan(wholeDay: true, now: CarbonImmutable::today()->setTime(10, 0))['reason'])->toBe('full');
});

it('lets editors change, remove and add planned stories', function () {
    $planner = app(PlannerService::class);
    $story = plannerStory('Fed holds interest rates steady', 80);
    $other = plannerStory('Oil prices climb', 60);

    $planner->add($story);
    expect($story->refresh()->status)->toBe(StoryStatus::Planned);

    $planner->update($story, ['type' => 'explainer', 'category_id' => $this->stocks->id, 'angle' => 'New angle', 'keywords' => ['fed'], 'publish_at' => now()->addHours(3)->toDateTimeString()]);
    expect($story->refresh()->type)->toBe(ArticleType::Explainer)->and($story->category_id)->toBe($this->stocks->id);

    expect(fn () => $planner->update($story, ['category_id' => 9999]))->toThrow(ValidationException::class);
    expect(fn () => $planner->remove($other))->toThrow(ValidationException::class);

    $planner->remove($story);
    expect($story->refresh()->status)->toBe(StoryStatus::Skipped);

    // A removed story is not planned again by the next round.
    config()->set('newsroom.providers.groq.key', null);
    $planner->plan(wholeDay: true);
    expect($story->refresh()->status)->toBe(StoryStatus::Skipped);
});
