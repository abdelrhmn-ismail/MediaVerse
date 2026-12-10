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
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Articles\Services\ArticleService;
use Modules\Comments\Repositories\Contracts\CommentRepositoryInterface;
use Modules\Distribution\Services\DistributionService;
use Modules\Newsroom\Enums\RefreshStatus;
use Modules\Newsroom\Enums\RuleAction;
use Modules\Newsroom\Enums\RuleTrigger;
use Modules\Newsroom\Models\Rule;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Repositories\Contracts\RuleRepositoryInterface;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;
use Modules\Newsroom\Support\Headline;
use Modules\Seo\Repositories\Contracts\SearchConsoleRepositoryInterface;
use Modules\Seo\Services\SearchConsoleReportService;
use Throwable;

/**
 * The site's rules (phase 19 step 4): "when this happens, do that", from fixed parts (RuleTrigger,
 * RuleAction). `newsroom:rules` looks at every active rule each 15 minutes; a rule fires at most
 * once per article (or category) in its cooldown, and at most MAX_PER_RUN times per look (once
 * for the actions that use the AI). Every firing is logged with what it did.
 */
class RuleService
{
    public const MAX_PER_RUN = 5;

    /** Actions that use the AI fire once per look, so a rule cannot flood the plan or the allowance. */
    public const MAX_AI_PER_RUN = 1;

    /** Google clicks the 14 days before need, so a small number does not count as a fall. */
    public const MIN_CLICKS = 10;

    /** "Published in": articles published this long before the look still count (a missed look). */
    public const PUBLISHED_WINDOW_HOURS = 6;

    public function __construct(
        protected RuleRepositoryInterface $rules,
        protected ArticleRepositoryInterface $articleRepository,
        protected CategoryRepositoryInterface $categories,
        protected ArticleService $articles,
        protected TrackingRepositoryInterface $tracking,
        protected CommentRepositoryInterface $comments,
        protected SearchConsoleRepositoryInterface $searchConsole,
        protected SearchConsoleReportService $searchReport,
        protected DistributionService $distribution,
        protected TelegramService $telegram,
        protected RefreshService $refreshes,
        protected StoryRepositoryInterface $stories,
        protected PlannerService $planner,
    ) {
    }

    /** @param  array<string, mixed>  $data */
    public function create(array $data): Rule
    {
        /** @var Rule $rule */
        $rule = $this->rules->create($this->clean($data));

        return $rule;
    }

    /** @param  array<string, mixed>  $data */
    public function update(Rule $rule, array $data): Rule
    {
        /** @var Rule $rule */
        $rule = $this->rules->update($rule, $this->clean($data));

        return $rule;
    }

    public function setActive(Rule $rule, bool $active): void
    {
        $this->rules->update($rule, ['is_active' => $active]);
    }

    public function delete(Rule $rule): void
    {
        $this->rules->delete($rule);
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, \Modules\Newsroom\Models\RuleRun> */
    public function log(Rule $rule, int $limit = 30): \Illuminate\Database\Eloquent\Collection
    {
        return $this->rules->recentRuns($rule, $limit);
    }

    /**
     * One look at every active rule.
     *
     * @return array{rules: int, fired: int, failed: int}
     */
    public function run(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $result = ['rules' => 0, 'fired' => 0, 'failed' => 0];

        foreach ($this->rules->active() as $rule) {
            $result['rules']++;
            $type = $rule->trigger->aboutCategories() ? 'category' : 'article';
            $done = $this->rules->firedFor($rule, $type, $now->subHours(max(1, $rule->cooldown_hours)));
            $fired = 0;
            $max = in_array($rule->action, [RuleAction::Refresh, RuleAction::PlanStory], true) ? self::MAX_AI_PER_RUN : self::MAX_PER_RUN;

            foreach ($this->targets($rule, $now) as $target) {
                if ($fired >= $max || in_array((int) $target['model']->id, $done, true)) {
                    continue;
                }

                try {
                    $text = $this->act($rule, $target['model'], $target['why']);
                    $ok = true;
                } catch (Throwable $e) {
                    $text = 'Failed: '.$e->getMessage();
                    $ok = false;
                    $result['failed']++;
                }

                $name = $target['model'] instanceof Article ? $target['model']->title : $target['model']->name;
                $this->rules->logRun($rule, $type, (int) $target['model']->id, Str::limit((string) $name, 250, ''), $ok, Str::limit($target['why'].' '.$text, 500, ''));
                $fired++;
                $result['fired']++;
            }
        }

        return $result;
    }

    /**
     * What the rule's trigger finds now.
     *
     * @return list<array{model: Article|Category, why: string}>
     */
    public function targets(Rule $rule, CarbonImmutable $now): array
    {
        $n = $rule->threshold;

        return match ($rule->trigger) {
            RuleTrigger::ViewsHour => $this->viewed($now->subHour(), $n, 'views in the last hour'),
            RuleTrigger::ViewsDay => $this->viewed($now->subDay(), $n, 'views in the last 24 hours'),
            RuleTrigger::Comments => $this->articles(
                $this->comments->articlesWithCommentsSince($now->subDay(), $n, 20),
                'comments in the last 24 hours',
            ),
            RuleTrigger::ClicksDrop => $this->clicksDrop($n),
            RuleTrigger::PublishedIn => $this->publishedIn($rule, $now),
            RuleTrigger::QuietCategory => $this->quietCategories($n, $now),
        };
    }

    /** @return list<array{model: Article, why: string}> */
    protected function viewed(CarbonImmutable $since, int $min, string $what): array
    {
        return $this->articles($this->tracking->itemsViewedSince((new Article)->getMorphClass(), $since, max(1, $min), 20), $what);
    }

    /**
     * @param  array<int, int>  $counts  article id => count
     * @return list<array{model: Article, why: string}>
     */
    protected function articles(array $counts, string $what): array
    {
        if ($counts === []) {
            return [];
        }

        $articles = $this->articleRepository->liveByIds(array_keys($counts));
        $list = [];

        foreach ($counts as $id => $count) {
            if (($article = $articles->get($id)) !== null) {
                $list[] = ['model' => $article, 'why' => number_format($count)." {$what}."];
            }
        }

        return $list;
    }

    /** @return list<array{model: Article, why: string}> */
    protected function clicksDrop(int $percent): array
    {
        $last = $this->searchConsole->lastDate();

        if ($last === null) {
            return [];
        }

        $last = CarbonImmutable::instance($last);
        $recent = $this->searchConsole->clicksByPath($last->subDays(13), $last);
        $before = $this->searchConsole->clicksByPath($last->subDays(27), $last->subDays(14));
        $list = [];

        foreach ($before as $path => $clicks) {
            $now = (int) ($recent[$path] ?? 0);

            if ($clicks >= self::MIN_CLICKS && $now <= $clicks * (1 - $percent / 100) && ($article = $this->searchReport->articleAt((string) $path)) !== null) {
                $list[] = ['model' => $article, 'why' => "Google clicks fell from {$clicks} to {$now} (14 days against the 14 before)."];
            }
        }

        return $list;
    }

    /** @return list<array{model: Article, why: string}> */
    protected function publishedIn(Rule $rule, CarbonImmutable $now): array
    {
        if ($rule->category_id === null) {
            return [];
        }

        $ids = [(int) $rule->category_id, ...$this->categories->allActive()->where('parent_id', $rule->category_id)->pluck('id')->map(static fn ($id): int => (int) $id)->all()];
        // Only articles published after the rule was made (no burst for old ones), within the window.
        $since = CarbonImmutable::instance($rule->created_at)->max($now->subHours(self::PUBLISHED_WINDOW_HOURS));

        return $this->articleRepository->livePublishedSinceIn($since, $ids, 20)
            ->map(static fn (Article $a): array => ['model' => $a, 'why' => 'Published in '.$a->category?->name.'.'])
            ->values()->all();
    }

    /** @return list<array{model: Category, why: string}> */
    protected function quietCategories(int $days, CarbonImmutable $now): array
    {
        $last = $this->articleRepository->lastPublishedPerCategory();
        $list = [];

        foreach ($this->categories->allActive() as $category) {
            $at = isset($last[$category->id]) ? CarbonImmutable::parse($last[$category->id]) : null;

            if ($at === null || $at->lt($now->subDays($days))) {
                $list[] = ['model' => $category, 'why' => $at === null ? 'No article yet.' : 'No new article since '.$at->format('M j').'.'];
            }
        }

        return $list;
    }

    /** Does what the rule says; returns what happened (English, kept in the log). */
    protected function act(Rule $rule, Article|Category $target, string $why): string
    {
        if ($target instanceof Category) {
            return match ($rule->action) {
                RuleAction::PlanStory => $this->planStory($target),
                RuleAction::Telegram => $this->notify($rule, $target->name, $why, null),
                default => 'Nothing to do for a category.',
            };
        }

        return match ($rule->action) {
            RuleAction::Repost => ($n = $this->distribution->postAgain($target)) > 0 ? "Posted again to {$n} channel(s)." : 'No channel is set up (Settings › Distribution).',
            RuleAction::Telegram => $this->notify($rule, $target->title, $why, $target->url()),
            RuleAction::Feature => $this->mark($target, 'is_featured', 'featured'),
            RuleAction::Breaking => $this->mark($target, 'is_breaking', 'breaking'),
            RuleAction::Refresh => $this->refresh($rule, $target, $why),
            RuleAction::PlanStory => 'Nothing to do for an article.',
        };
    }

    protected function mark(Article $article, string $flag, string $label): string
    {
        if ($article->{$flag}) {
            return "Already {$label}.";
        }

        $this->articles->update($article, [$flag => true]);

        return "Marked as {$label}.";
    }

    protected function refresh(Rule $rule, Article $article, string $why): string
    {
        $refresh = $this->refreshes->refresh($article, [['kind' => 'rule', 'detail' => "Rule \"{$rule->name}\": {$why}"]]);
        $error = in_array($refresh->status, [RefreshStatus::Failed, RefreshStatus::Skipped], true) ? ' ('.Str::limit((string) $refresh->error, 150).')' : '';

        return 'Refresh: '.mb_strtolower($refresh->status->englishLabel()).$error.'.';
    }

    protected function notify(Rule $rule, string $name, string $why, ?string $path): string
    {
        if (! $this->telegram->isConfigured()) {
            return 'Telegram is not set up (Integrations › Channels).';
        }

        $site = (string) (tenant('name') ?? '');
        $text = '<b>'.e($rule->message ?: $rule->name).'</b>'
            ."\n".e($site.': '.$name)
            ."\n".e($why)
            .($path !== null ? "\n".e(url($path)) : '');

        return $this->telegram->send($text) !== null ? 'Telegram message sent.' : 'Telegram did not accept the message.';
    }

    /** The best new story of the last day that fits the category goes into today's plan. */
    protected function planStory(Category $category): string
    {
        $words = Headline::words($category->name);
        $best = $this->stories->candidates(CarbonImmutable::now()->subDay(), 0, 60)
            ->first(fn (Story $s): bool => $words !== [] && array_intersect($words, Headline::words($s->title.' '.implode(' ', (array) $s->keywords))) !== []);

        if ($best === null) {
            return 'No new story about this category was found in the last day.';
        }

        $this->stories->update($best, ['category_id' => $category->id]);
        $story = $this->planner->add($best);

        return 'Planned "'.Str::limit($story->title, 120).'" for '.$story->publish_at?->format('H:i').'.';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    protected function clean(array $data): array
    {
        $trigger = $data['trigger'] instanceof RuleTrigger ? $data['trigger'] : RuleTrigger::tryFrom((string) ($data['trigger'] ?? ''));
        $action = $data['action'] instanceof RuleAction ? $data['action'] : RuleAction::tryFrom((string) ($data['action'] ?? ''));
        $name = trim((string) ($data['name'] ?? ''));

        if ($trigger === null || $action === null || $name === '') {
            throw ValidationException::withMessages(['trigger' => __('newsroom.errors.rule_incomplete')]);
        }

        if (! $action->fits($trigger)) {
            throw ValidationException::withMessages(['action' => __('newsroom.errors.rule_action_fit')]);
        }

        $range = $trigger->range();
        $threshold = (int) ($data['threshold'] ?? 0);

        if ($range !== null && ($threshold < $range['min'] || $threshold > $range['max'])) {
            throw ValidationException::withMessages(['threshold' => __('newsroom.errors.rule_threshold', $range)]);
        }

        $categoryId = isset($data['category_id']) && $data['category_id'] !== '' ? (int) $data['category_id'] : null;

        if ($trigger->needsCategory() && ($categoryId === null || $this->categories->find($categoryId) === null)) {
            throw ValidationException::withMessages(['category_id' => __('newsroom.errors.rule_category')]);
        }

        return [
            'name' => Str::limit($name, 120, ''),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'trigger' => $trigger,
            'threshold' => $range !== null ? $threshold : 0,
            'category_id' => $trigger->needsCategory() ? $categoryId : null,
            'action' => $action,
            'message' => $action === RuleAction::Telegram ? (Str::limit(trim((string) ($data['message'] ?? '')), 500, '') ?: null) : null,
            'cooldown_hours' => max(1, min(720, (int) ($data['cooldown_hours'] ?? 24))),
        ];
    }
}
