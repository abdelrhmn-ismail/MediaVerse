<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Analytics\Repositories\Contracts\TrackingRepositoryInterface;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Support\ContentCache;
use Modules\Newsroom\Enums\HeadlineTestStatus;
use Modules\Newsroom\Models\HeadlineTest;
use Modules\Newsroom\Repositories\Contracts\HeadlineTestRepositoryInterface;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;

/**
 * Headline tests (phase 19 step 3). An article gets a second headline (the best runner-up of the
 * writer's five, or one the AI or an editor gives). The two take turns, a day each, for a few
 * days. Each period counts:
 * - list views: views of the home page and the article's category page (where its headline shows);
 * - clicks: views of the article whose previous page in the visit was a list page.
 * The headline with more clicks per list view wins when the gap is clear and there were enough
 * clicks; otherwise the original stays. Only the final headline is a real change (IndexNow,
 * updated date); the turns change the headline quietly and keep the URL.
 * Google is not used to decide: it refreshes titles in its results at its own pace.
 * Clear winners are given to the writer when it picks headlines (lessons()).
 */
class HeadlineTestService
{
    /** Clicks both headlines need together before a winner is named. */
    public const MIN_CLICKS = 20;

    /** How much better (relative) the winner's click rate must be. */
    public const MIN_LIFT = 0.1;

    /** A headline stays up at least this long (a second run on the same day changes nothing). */
    public const MIN_TURN_HOURS = 20;

    /** Newsroom articles published in this many hours can get a test on their own. */
    public const NEW_HOURS = 48;

    public function __construct(
        protected HeadlineTestRepositoryInterface $tests,
        protected StoryRepositoryInterface $stories,
        protected ArticleRepositoryInterface $articleRepository,
        protected ArticleService $articles,
        protected TrackingRepositoryInterface $tracking,
        protected ReviewService $review,
        protected NewsroomService $newsroom,
    ) {
    }

    /**
     * Starts a test. Without a second headline, the writer's best runner-up is used, or the AI
     * writes five and the first is used.
     *
     * @throws ValidationException
     */
    public function start(Article $article, ?string $titleB = null, ?CarbonImmutable $now = null): HeadlineTest
    {
        $now ??= CarbonImmutable::now();

        if (! $article->isLive()) {
            throw ValidationException::withMessages(['article' => __('newsroom.errors.test_not_live')]);
        }

        if ($this->tests->runningFor((int) $article->id) !== null) {
            throw ValidationException::withMessages(['article' => __('newsroom.errors.test_running')]);
        }

        $titleB = trim((string) $titleB) !== '' ? Str::limit(trim((string) $titleB), 250, '') : $this->challenger($article);

        if ($titleB === null || mb_strtolower($titleB) === mb_strtolower($article->title)) {
            throw ValidationException::withMessages(['title_b' => __('newsroom.errors.test_no_challenger')]);
        }

        /** @var HeadlineTest $test */
        $test = $this->tests->create([
            'article_id' => $article->id,
            'status' => HeadlineTestStatus::Running,
            'title_a' => $article->title,
            'title_b' => $titleB,
            'showing' => 'a',
            'switched_at' => $now,
            'ends_at' => $now->addDays($this->newsroom->headlineTestDays()),
            'periods' => [],
        ]);

        return $test;
    }

    /**
     * The daily turn: each running test records the period that just ended, then shows the other
     * headline, or is decided when its days are over. New newsroom articles get a test on their own
     * when tests are switched on.
     *
     * @return array{switched: int, decided: int, stopped: int, started: int}
     */
    public function run(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $result = ['switched' => 0, 'decided' => 0, 'stopped' => 0, 'started' => 0];

        foreach ($this->tests->running() as $test) {
            $article = $test->article;

            // Gone, unpublished, or its headline was changed by hand: the test ends, nothing is changed.
            if ($article === null || ! $article->isLive() || ! in_array($article->title, [$test->title_a, $test->title_b], true)) {
                $this->tests->update($test, ['status' => HeadlineTestStatus::Stopped, 'result' => 'Stopped: the article or its headline was changed by hand.']);
                $result['stopped']++;

                continue;
            }

            if ($now->lt($test->ends_at) && $now->lt(CarbonImmutable::instance($test->switched_at)->addHours(self::MIN_TURN_HOURS))) {
                continue;
            }

            $this->record($test, $article, $now);

            if ($now->gte($test->ends_at)) {
                $this->decide($test, $article);
                $result['decided']++;

                continue;
            }

            $this->show($test, $article, $test->showing === 'a' ? 'b' : 'a', $now);
            $result['switched']++;
        }

        if ($this->newsroom->headlineTestsEnabled()) {
            $result['started'] = $this->startForNewArticles($now);
        }

        return $result;
    }

    /** Ends a test by hand: the original headline is back. */
    public function stop(HeadlineTest $test): void
    {
        if ($test->status !== HeadlineTestStatus::Running) {
            return;
        }

        if ($test->article !== null && $test->article->title === $test->title_b) {
            $this->articleRepository->saveTitleQuietly($test->article, $test->title_a);
            ContentCache::flush();
        }

        $this->tests->update($test, ['status' => HeadlineTestStatus::Stopped, 'showing' => 'a', 'result' => 'Stopped by an editor: the original headline is back.']);
    }

    /**
     * Clear winners of the site's last tests, for the writer's headline choice.
     *
     * @return list<string>
     */
    public function lessons(int $limit = 6): array
    {
        return self::lessonLines($this->tests->decidedWithWinner($limit));
    }

    /**
     * @param  iterable<HeadlineTest>  $tests
     * @return list<string>
     */
    public static function lessonLines(iterable $tests): array
    {
        $lines = [];

        foreach ($tests as $t) {
            $lines[] = '"'.($t->winner === 'b' ? $t->title_b : $t->title_a).'" beat "'.($t->winner === 'b' ? $t->title_a : $t->title_b).'"';
        }

        return $lines;
    }

    /**
     * Clicks per list view of each headline so far.
     *
     * @return array{a: float|null, b: float|null, clicks: int}
     */
    public static function rates(HeadlineTest $test): array
    {
        $t = $test->totals();
        $rate = static fn (array $v): ?float => $v['list_views'] > 0 ? round($v['clicks'] / $v['list_views'] * 100, 2) : null;

        return ['a' => $rate($t['a']), 'b' => $rate($t['b']), 'clicks' => $t['a']['clicks'] + $t['b']['clicks']];
    }

    /** Counts the period since the current headline went up. */
    protected function record(HeadlineTest $test, Article $article, CarbonImmutable $now): void
    {
        $from = CarbonImmutable::instance($test->switched_at);

        if ($now->lte($from)) {
            return;
        }

        $periods = (array) $test->periods;
        $periods[] = [
            'variant' => $test->showing,
            'from' => $from->toIso8601String(),
            'to' => $now->toIso8601String(),
            'list_views' => $this->tracking->listPageViews($from, $now, (new Category)->getMorphClass(), $article->category_id),
            'clicks' => $this->tracking->viewsFromListPages($article->getMorphClass(), (int) $article->id, $from, $now),
        ];

        $this->tests->update($test, ['periods' => $periods, 'switched_at' => $now]);
    }

    /** Names the winner, or keeps the original when there is not enough data or no clear gap. */
    protected function decide(HeadlineTest $test, Article $article): void
    {
        $rates = self::rates($test);
        $winner = 'a';

        if ($rates['a'] === null || $rates['b'] === null || $rates['clicks'] < self::MIN_CLICKS) {
            $result = "Not enough data ({$rates['clicks']} clicks from list pages, ".self::MIN_CLICKS.' needed): the original headline stays.';
        } elseif ($rates['b'] > $rates['a'] * (1 + self::MIN_LIFT)) {
            $winner = 'b';
            $result = "Clear winner: the new headline ({$rates['b']}% of list views clicked against {$rates['a']}%).";
        } elseif ($rates['a'] > $rates['b'] * (1 + self::MIN_LIFT)) {
            $result = "Clear winner: the original headline ({$rates['a']}% of list views clicked against {$rates['b']}%).";
        } else {
            $result = "No clear difference ({$rates['a']}% against {$rates['b']}%): the original headline stays.";
        }

        if ($winner === 'b') {
            // The final headline is a real change: saved normally (same URL), Google is told.
            $this->articleRepository->saveTitleQuietly($article, $test->title_a);
            $this->articles->update($article, ['title' => $test->title_b, 'slug' => $article->slug]);
        } elseif ($article->title !== $test->title_a) {
            $this->articleRepository->saveTitleQuietly($article, $test->title_a);
            ContentCache::flush();
        }

        $this->tests->update($test, ['status' => HeadlineTestStatus::Done, 'winner' => $winner, 'showing' => $winner, 'result' => $result]);
    }

    protected function show(HeadlineTest $test, Article $article, string $variant, CarbonImmutable $now): void
    {
        $this->articleRepository->saveTitleQuietly($article, $variant === 'b' ? $test->title_b : $test->title_a);
        ContentCache::flush();
        $this->tests->update($test, ['showing' => $variant, 'switched_at' => $now]);
    }

    /** New newsroom articles whose writer had a good runner-up headline, up to the running limit. */
    protected function startForNewArticles(CarbonImmutable $now): int
    {
        $room = $this->newsroom->headlineTestsAtOnce() - $this->tests->running()->count();

        if ($room <= 0) {
            return 0;
        }

        $tested = $this->tests->testedArticleIds();
        $started = 0;

        foreach ($this->stories->publishedSince($now->subHours(self::NEW_HOURS), 30) as $story) {
            $article = $story->article;

            if ($started >= $room || $article === null || in_array((int) $article->id, $tested, true) || $article->is_breaking) {
                continue;
            }

            $challenger = $this->runnerUp((array) (($story->notes ?? [])['headlines'] ?? []), $article->title);

            if ($challenger !== null) {
                $this->start($article, $challenger, $now);
                $started++;
            }
        }

        return $started;
    }

    /** The writer's best runner-up, or five new ones from the AI. */
    protected function challenger(Article $article): ?string
    {
        $story = $this->stories->findByArticle((int) $article->id);
        $runnerUp = $this->runnerUp((array) (($story?->notes ?? [])['headlines'] ?? []), $article->title);

        if ($runnerUp !== null) {
            return $runnerUp;
        }

        foreach ($this->review->headlines($article) as $title) {
            if (mb_strtolower($title) !== mb_strtolower($article->title)) {
                return $title;
            }
        }

        return null;
    }

    /** @param  list<array{title?: string, score?: int}>  $options */
    protected function runnerUp(array $options, string $current): ?string
    {
        foreach ($options as $option) {
            $title = trim((string) ($option['title'] ?? ''));

            if ($title !== '' && mb_strtolower($title) !== mb_strtolower($current)) {
                return $title;
            }
        }

        return null;
    }
}
