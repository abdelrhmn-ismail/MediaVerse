<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Analytics\Models\PageView;
use Modules\Analytics\Models\Visit;
use Modules\Analytics\Models\Visitor;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Comments\Enums\CommentStatus;
use Modules\Comments\Models\Comment;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Enums\RuleAction;
use Modules\Newsroom\Enums\RuleTrigger;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\RuleRun;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\RuleService;

/** Phase 19 step 4: rules ("when this happens, do that"). No outside calls (Telegram is faked). */

function ruleArticle(string $title, ?int $categoryId = null, ?string $publishedAt = null): Article
{
    return app(ArticleService::class)->create([
        'title' => $title,
        'body' => '<p>Text.</p>',
        'status' => ArticleStatus::Published,
        'published_at' => $publishedAt ?? now()->subHours(2),
        'category_id' => $categoryId ?? Category::query()->value('id'),
    ]);
}

function ruleViews(Article $article, int $count, CarbonImmutable $at): void
{
    $visitor = Visitor::create(['visitor_hash' => hash('sha256', Str::random(20)), 'first_seen_at' => $at, 'last_seen_at' => $at]);
    $visit = Visit::create(['visitor_id' => $visitor->id, 'started_at' => $at, 'last_activity_at' => $at, 'source_type' => 'direct']);

    for ($i = 0; $i < $count; $i++) {
        PageView::create([
            'uuid' => (string) Str::uuid(), 'visit_id' => $visit->id, 'visitor_id' => $visitor->id, 'path' => $article->url(), 'page_type' => 'article',
            'viewable_type' => $article->getMorphClass(), 'viewable_id' => $article->id, 'viewed_at' => $at,
        ]);
    }
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);
    Category::firstOrCreate(['slug' => 'markets'], ['name' => 'Markets', 'is_active' => true]);
});

it('refuses incomplete rules, wrong pairs, bad numbers and a missing category', function () {
    $rules = app(RuleService::class);

    expect(fn () => $rules->create(['name' => '', 'trigger' => 'views_hour', 'threshold' => 10, 'action' => 'repost']))->toThrow(ValidationException::class)
        ->and(fn () => $rules->create(['name' => 'X', 'trigger' => 'quiet_category', 'threshold' => 3, 'action' => 'feature']))->toThrow(ValidationException::class)
        ->and(fn () => $rules->create(['name' => 'X', 'trigger' => 'views_hour', 'threshold' => 10, 'action' => 'plan_story']))->toThrow(ValidationException::class)
        ->and(fn () => $rules->create(['name' => 'X', 'trigger' => 'clicks_drop', 'threshold' => 5, 'action' => 'telegram']))->toThrow(ValidationException::class)
        ->and(fn () => $rules->create(['name' => 'X', 'trigger' => 'published_in', 'action' => 'feature']))->toThrow(ValidationException::class);

    $rule = $rules->create(['name' => 'Popular', 'trigger' => 'views_hour', 'threshold' => 5, 'action' => 'feature', 'message' => 'ignored', 'cooldown_hours' => 9999]);

    expect($rule->trigger)->toBe(RuleTrigger::ViewsHour)
        ->and($rule->action)->toBe(RuleAction::Feature)
        ->and($rule->message)->toBeNull()
        ->and($rule->cooldown_hours)->toBe(720);
});

it('features an article that takes off, once in the wait time', function () {
    $hot = ruleArticle('Bitcoin jumps');
    $quiet = ruleArticle('Bonds flat');
    ruleViews($hot, 6, CarbonImmutable::now()->subMinutes(20));
    ruleViews($quiet, 2, CarbonImmutable::now()->subMinutes(20));
    $rule = app(RuleService::class)->create(['name' => 'Popular', 'trigger' => 'views_hour', 'threshold' => 5, 'action' => 'feature', 'cooldown_hours' => 24]);

    expect(app(RuleService::class)->run())->toBe(['rules' => 1, 'fired' => 1, 'failed' => 0])
        ->and($hot->fresh()->is_featured)->toBeTrue()
        ->and($quiet->fresh()->is_featured)->toBeFalse()
        ->and(RuleRun::query()->sole()->result)->toContain('Marked as featured')
        ->and($rule->fresh()->fired_count)->toBe(1)
        ->and(app(RuleService::class)->run()['fired'])->toBe(0);
});

it('sends a Telegram message for new articles in a category, not for older ones', function () {
    config(['newsroom.telegram.token' => 'token', 'newsroom.telegram.chat_id' => '42']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 7]])]);
    $markets = Category::where('slug', 'markets')->value('id');
    ruleArticle('Old markets story', $markets, now()->subDays(2)->toDateTimeString());

    $this->travel(1)->minutes();
    app(RuleService::class)->create(['name' => 'Markets watch', 'trigger' => 'published_in', 'category_id' => $markets, 'action' => 'telegram', 'message' => 'New in Markets']);
    $this->travel(1)->minutes();
    ruleArticle('Stocks close higher', $markets, now()->toDateTimeString());

    expect(app(RuleService::class)->run()['fired'])->toBe(1);
    Http::assertSent(fn ($request): bool => str_contains((string) $request['text'], 'New in Markets') && str_contains((string) $request['text'], 'Stocks close higher'));
});

it('plans one story for a quiet category from the stories found', function () {
    Story::create(['fingerprint' => 'q-1', 'title' => 'Markets rally as rate cut hopes grow', 'status' => StoryStatus::New, 'found_at' => now(), 'last_seen_at' => now(), 'score' => 60, 'keywords' => ['markets'],
        'signals' => [['title' => 'Markets rally', 'url' => 'https://example.com/markets-rally', 'site' => 'example.com', 'time' => now()->toIso8601String()]]]);
    app(RuleService::class)->create(['name' => 'Quiet', 'trigger' => 'quiet_category', 'threshold' => 3, 'action' => 'plan_story']);

    $r = app(RuleService::class)->run();
    $story = Story::where('fingerprint', 'q-1')->sole();

    expect($r['fired'])->toBe(1)
        ->and($story->status)->toBe(StoryStatus::Planned)
        ->and(Category::find($story->category_id)?->slug)->toBe('markets');
});

it('counts comments and logs what it did', function () {
    $article = ruleArticle('Gold hits a record');
    foreach (range(1, 3) as $i) {
        Comment::create(['article_id' => $article->id, 'author_name' => "Reader {$i}", 'author_email' => "r{$i}@example.com", 'body' => 'Nice.', 'status' => CommentStatus::Approved]);
    }
    $rule = app(RuleService::class)->create(['name' => 'Talked about', 'trigger' => 'comments', 'threshold' => 3, 'action' => 'telegram']);

    app(RuleService::class)->run();

    expect(app(RuleService::class)->log($rule)->first()->result)->toContain('3 comments in the last 24 hours')
        ->and(app(RuleService::class)->log($rule)->first()->result)->toContain('Telegram is not set up');
});
