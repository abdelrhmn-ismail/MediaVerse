<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Models\Category;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Articles\Services\CategoryService;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;
use Modules\Newsroom\Support\Headline;
use Throwable;

/**
 * The day's plan of the selected site: which found stories become articles today, as what type,
 * from which angle, in which category, and at what time.
 *
 * The plan is filled in rounds through the day (newsroom:plan, hourly), so later news still gets
 * a place: a quarter of the day's maximum before publishing starts, the rest spread over the
 * publishing hours. Each round stays inside the daily range and the AI allowance left today.
 *
 * The AI editor picks the stories and may ask for a new category. One is made only when at least
 * MIN_STORIES_FOR_CATEGORY stories of the round need it, it is not a (near) duplicate of an
 * existing one, its parent is a main category, and the day's limit (settings) is not reached.
 * Without an AI answer the best-scored stories are planned as news.
 *
 * Editors can change, remove or add stories before they are written (Today's plan screen).
 */
class PlannerService
{
    /** Share of the day's maximum planned before the publishing hours start. */
    public const HEAD_START = 0.25;

    /** Rough cost of one article on the AI chain: research, writing, checking, one revision. */
    public const CALLS_PER_ARTICLE = 4;

    public const TOKENS_PER_ARTICLE = 16000;

    /** A new category needs at least this many planned stories of the same round. */
    public const MIN_STORIES_FOR_CATEGORY = 3;

    /** The AI sees at most this many candidates. */
    public const MAX_CANDIDATES = 60;

    public function __construct(
        protected StoryRepositoryInterface $stories,
        protected CategoryRepositoryInterface $categories,
        protected CategoryService $categoryService,
        protected NewsroomService $newsroom,
        protected AiService $ai,
    ) {
    }

    /**
     * Plans the next round of today (or the whole day with $wholeDay).
     *
     * @return array{planned: int, total: int, target: int, max: int, allowance: int|null, new_categories: list<string>, by_ai: bool, reason: string|null}
     */
    public function plan(bool $wholeDay = false, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $today = $this->stories->plannedOn($now);
        $max = $this->newsroom->dailyRange()['max'];
        $target = $wholeDay ? $max : $this->dueBy($now, $max);
        $allowance = $this->ai->articlesLeftToday(self::CALLS_PER_ARTICLE, self::TOKENS_PER_ARTICLE);
        $summary = ['planned' => 0, 'total' => $today->count(), 'target' => $target, 'max' => $max, 'allowance' => $allowance, 'new_categories' => [], 'by_ai' => false, 'reason' => null];

        $slots = $target - $today->count();

        if ($slots <= 0) {
            return [...$summary, 'reason' => $wholeDay || $target >= $max ? 'full' : 'later'];
        }

        if (! $wholeDay && $now->gte($this->window($now)['until'])) {
            return [...$summary, 'reason' => 'closed'];
        }

        if ($allowance !== null) {
            // Stories planned but not written yet will use the allowance too.
            $waiting = $today->where('status', StoryStatus::Planned)->count();
            $slots = min($slots, max(0, $allowance - $waiting));

            if ($slots <= 0) {
                return [...$summary, 'reason' => 'allowance'];
            }
        }

        $candidates = $this->stories->candidates($now->subHours(DiscoveryService::STALE_HOURS), DiscoveryService::MIN_FIT, min(self::MAX_CANDIDATES, $slots * 3));

        if ($candidates->isEmpty()) {
            return [...$summary, 'reason' => 'no_stories'];
        }

        $choices = $this->askEditor($candidates, $slots, $today);
        $summary['by_ai'] = $choices !== null;
        $choices ??= $this->byScore($candidates, $slots);

        $summary['new_categories'] = $this->settleCategories($choices, $today);
        $times = $this->times(count($choices), $now, $wholeDay);

        foreach (array_values($choices) as $i => $choice) {
            $this->stories->update($choice['story'], [
                'status' => StoryStatus::Planned,
                'plan_date' => $now->toDateString(),
                'type' => $choice['type'],
                'angle' => $choice['angle'],
                'category_id' => $choice['category_id'],
                'keywords' => $choice['keywords'],
                'publish_at' => $times[$i],
                'error' => null,
            ]);
        }

        $summary['planned'] = count($choices);
        $summary['total'] += count($choices);

        return $summary;
    }

    /**
     * Today's numbers for the plan screen.
     *
     * @return array{total: int, waiting: int, written: int, max: int, due: int, allowance: int|null}
     */
    public function today(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $plan = $this->stories->plannedOn($now);
        $max = $this->newsroom->dailyRange()['max'];

        return [
            'total' => $plan->count(),
            'waiting' => $plan->where('status', StoryStatus::Planned)->count(),
            'written' => $plan->where('status', StoryStatus::Done)->count(),
            'max' => $max,
            'due' => $this->dueBy($now, $max),
            'allowance' => $this->ai->articlesLeftToday(self::CALLS_PER_ARTICLE, self::TOKENS_PER_ARTICLE),
        ];
    }

    /** @return array<int, string> active categories for the plan's category picker, "Markets › ETFs" */
    public function categoryOptions(): array
    {
        return $this->categories->allActive()->mapWithKeys(fn (Category $c): array => [$c->id => $c->fullName()])->all();
    }

    /**
     * How many stories today's plan should hold by now: a head start before the publishing hours,
     * then the rest spread evenly over them (one round ahead).
     */
    public function dueBy(CarbonImmutable $now, int $max): int
    {
        ['from' => $from, 'until' => $until] = $this->window($now);

        if ($now->lt($from)) {
            return (int) ceil($max * self::HEAD_START);
        }

        $minutes = max(60, $from->diffInMinutes($until));
        $passed = min($minutes, $from->diffInMinutes($now) + 60);

        return (int) min($max, ceil($max * (self::HEAD_START + (1 - self::HEAD_START) * $passed / $minutes)));
    }

    /**
     * An editor's change to a planned story.
     *
     * @param  array{type?: string, category_id?: int|string|null, angle?: string|null, keywords?: list<string>|null, publish_at?: mixed}  $data
     */
    public function update(Story $story, array $data): Story
    {
        $this->assertPlanned($story);

        $categoryId = filled($data['category_id'] ?? null) ? (int) $data['category_id'] : null;

        if ($categoryId !== null && $this->categories->find($categoryId) === null) {
            throw ValidationException::withMessages(['category_id' => __('newsroom.errors.unknown_category')]);
        }

        return $this->stories->update($story, [
            'type' => ($data['type'] ?? null) instanceof ArticleType ? $data['type'] : (ArticleType::tryFrom((string) ($data['type'] ?? '')) ?? $story->type ?? ArticleType::News),
            'category_id' => $categoryId,
            'angle' => filled($data['angle'] ?? null) ? Str::limit(trim((string) $data['angle']), 500, '') : null,
            'keywords' => array_values(array_filter(array_map(static fn ($k): string => trim((string) $k), (array) ($data['keywords'] ?? [])))),
            'publish_at' => filled($data['publish_at'] ?? null) ? CarbonImmutable::parse($data['publish_at']) : null,
        ]);
    }

    /** Takes a story out of the plan. It does not come back by itself ("Bring back" on Story ideas does). */
    public function remove(Story $story): void
    {
        $this->assertPlanned($story);

        $this->stories->update($story, ['status' => StoryStatus::Skipped, 'error' => 'Removed from the plan by an editor.']);
    }

    /** Puts a found story in today's plan, as news, after the last planned one. */
    public function add(Story $story, ?CarbonImmutable $now = null): Story
    {
        if (! in_array($story->status, [StoryStatus::New, StoryStatus::Skipped, StoryStatus::Failed], true)) {
            throw ValidationException::withMessages(['story' => __('newsroom.errors.already_planned')]);
        }

        $now ??= CarbonImmutable::now();
        $last = $this->stories->plannedOn($now)->max('publish_at');
        $at = $last !== null ? CarbonImmutable::parse($last)->addMinutes(20) : null;
        $earliest = $now->addMinutes(30);

        return $this->stories->update($story, [
            'status' => StoryStatus::Planned,
            'plan_date' => $now->toDateString(),
            'type' => $story->type ?? ArticleType::News,
            'publish_at' => $at === null || $at->lt($earliest) ? $earliest : $at,
            'error' => null,
        ]);
    }

    /**
     * The AI editor's choice, or null when no AI answered (or the answer had no usable story).
     *
     * @param  Collection<int, Story>  $candidates
     * @param  Collection<int, Story>  $today
     * @return list<array{story: Story, type: ArticleType, angle: string|null, category_id: int|null, keywords: list<string>, new_category: array{name: string, parent_id: int}|null}>|null
     */
    protected function askEditor(Collection $candidates, int $slots, Collection $today): ?array
    {
        if (! $this->ai->isConfigured()) {
            return null;
        }

        $site = tenant();
        $niche = $site?->niche instanceof SiteNiche ? $site->niche->englishLabel() : 'news';
        $sections = $this->categories->allActive();
        $candidates = $candidates->values();

        $sectionList = $sections->map(fn (Category $c): string => "{$c->id}. {$c->fullName()}".($c->isRoot() ? ' (main section)' : ''))->implode("\n");
        $types = collect(ArticleType::cases())->map(fn (ArticleType $t): string => "{$t->value}: {$t->englishPurpose()}")->implode("\n");
        $storyList = $candidates->map(fn (Story $s, int $i): string => ($i + 1).'. '.Str::limit($s->title, 160)
            ." (score {$s->score}, {$s->source_count} outlets".($s->search_volume > 0 ? ", {$s->search_volume}+ searches" : '').')')->implode("\n");
        $already = $today->map(fn (Story $s): string => '- '.Str::limit($s->title, 120))->implode("\n");
        $style = $this->newsroom->styleGuide();

        try {
            $result = $this->ai->json(
                'plan',
                'You are the editor-in-chief of '.($site?->name ?? 'a news site').", an English {$niche} news site. You plan today's articles: what readers need, no two articles about the same event, a useful mix.",
                "The site's sections (id. name):\n{$sectionList}\n\n"
                ."Article types:\n{$types}\n\n"
                .($already !== '' ? "Already in today's plan (do not repeat these events):\n{$already}\n\n" : '')
                .($style !== '' ? "House style: {$style}\n\n" : '')
                .(($performance = app(PerformanceService::class)->forPlanner()) !== '' ? "{$performance}\n\n" : '')
                ."Found stories, best scored first:\n{$storyList}\n\n"
                ."Pick at most {$slots} stories for today, most important first. Leave out stories that repeat another one or that readers of this site would not care about. "
                .'Most articles should be news or analysis; use explainer or guide only when the story calls for background. '
                .'For each story give: n and the first words of its title (to confirm which story you mean); the type; '
                .'a one-sentence angle: the direction the article takes for the reader (why it matters, what to watch). The angle must not state facts, numbers or names that are not in the headline: the writer checks the facts later; '
                .'category_id, the id of the most specific section that fits; 3 to 5 search keywords. '
                .'Only when no section fits well and the topic will come back often, add new_category with a short name and parent_id, the id of a main section it belongs under; still give the closest category_id. '
                .'Return JSON: {"plan": [{"n": 1, "title": "IRS adjusts 2027 tax", "type": "news", "angle": "...", "category_id": 4, "keywords": ["..."], "new_category": null}]}',
                min(8000, 2500 + $slots * 220),
            );
        } catch (Throwable) {
            return null;
        }

        $known = $sections->keyBy('id');
        $choices = [];
        $taken = [];

        foreach ((array) ($result->data['plan'] ?? []) as $row) {
            $n = $this->storyNumber($row, $candidates);
            $story = $n !== null ? $candidates->get($n - 1) : null;

            if ($story === null || isset($taken[$n]) || count($choices) >= $slots) {
                continue;
            }

            $taken[$n] = true;
            $categoryId = (int) ($row['category_id'] ?? 0);
            $new = is_array($row['new_category'] ?? null) ? $row['new_category'] : null;

            $choices[] = [
                'story' => $story,
                'type' => ArticleType::tryFrom(strtolower((string) ($row['type'] ?? ''))) ?? ArticleType::News,
                'angle' => filled($row['angle'] ?? null) ? Str::limit(trim((string) $row['angle']), 500, '') : null,
                'category_id' => $known->has($categoryId) ? $categoryId : null,
                'keywords' => array_slice(array_values(array_filter(array_map(static fn ($k): string => Str::limit(trim((string) $k), 60, ''), (array) ($row['keywords'] ?? [])))), 0, 6),
                'new_category' => $new !== null && filled($new['name'] ?? null)
                    ? ['name' => Str::limit(trim((string) $new['name']), 60, ''), 'parent_id' => (int) ($new['parent_id'] ?? 0)]
                    : null,
            ];
        }

        return $choices === [] ? null : $choices;
    }

    /**
     * The story a plan row is about. Models sometimes shift the numbers, so the title words the
     * row repeats decide: the numbered story when they match it, otherwise the best matching one.
     * Null when the row matches no story.
     *
     * @param  array<string, mixed>  $row
     * @param  Collection<int, Story>  $candidates
     */
    protected function storyNumber(array $row, Collection $candidates): ?int
    {
        $n = (int) ($row['n'] ?? 0);
        $echo = Headline::words((string) ($row['title'] ?? ''));

        if ($echo === []) {
            return $candidates->has($n - 1) ? $n : null;
        }

        $overlap = static fn (Story $story): float => count(array_intersect($echo, Headline::words($story->title))) / count($echo);

        if ($candidates->has($n - 1) && $overlap($candidates->get($n - 1)) >= 0.6) {
            return $n;
        }

        $best = $candidates->map($overlap)->sortDesc();
        $index = $best->keys()->first();

        return $index !== null && $best->first() >= 0.6 ? $index + 1 : null;
    }

    /**
     * Without the AI: the best-scored stories, as news, category left to the writer.
     *
     * @param  Collection<int, Story>  $candidates
     * @return list<array{story: Story, type: ArticleType, angle: null, category_id: int|null, keywords: list<string>, new_category: null}>
     */
    protected function byScore(Collection $candidates, int $slots): array
    {
        return $candidates->take($slots)->map(fn (Story $story): array => [
            'story' => $story,
            'type' => ArticleType::News,
            'angle' => null,
            'category_id' => $story->category_id,
            'keywords' => (array) ($story->keywords ?? []),
            'new_category' => null,
        ])->values()->all();
    }

    /**
     * Turns the AI's new-category requests into categories, within the rules, and points each
     * choice at its final category. Returns the names of the categories made.
     *
     * @param  list<array<string, mixed>>  $choices
     * @param  Collection<int, Story>  $today
     * @return list<string>
     */
    protected function settleCategories(array &$choices, Collection $today): array
    {
        $existing = $this->categories->allActive();
        $madeToday = $today->pluck('category')->filter(fn (?Category $c): bool => $c !== null && $c->created_at?->isToday() === true)->unique('id')->count();
        $budget = $this->newsroom->newCategoriesPerDay() - $madeToday;
        $made = [];

        $groups = [];
        foreach ($choices as $i => $choice) {
            if ($choice['new_category'] !== null) {
                $groups[Str::slug(Str::singular($choice['new_category']['name']))][] = $i;
            }
        }

        uasort($groups, static fn (array $a, array $b): int => count($b) <=> count($a));

        foreach ($groups as $members) {
            $request = $choices[$members[0]]['new_category'];
            $categoryId = $this->nearDuplicate($request['name'], $existing)?->id;

            if ($categoryId === null) {
                $parent = $existing->firstWhere('id', $request['parent_id']);

                if (count($members) < self::MIN_STORIES_FOR_CATEGORY || $budget <= 0 || ! $parent instanceof Category || ! $parent->isRoot()) {
                    continue;
                }

                $category = $this->categoryService->create([
                    'name' => Str::ucfirst($request['name']),
                    'parent_id' => $parent->id,
                    'is_active' => true,
                    'show_in_menu' => false,
                ]);
                $category->setRelation('parent', $parent);
                $existing->push($category);
                $budget--;
                $made[] = $category->fullName();
                $categoryId = $category->id;
            }

            foreach ($members as $i) {
                $choices[$i]['category_id'] = $categoryId;
            }
        }

        // A request that was not granted falls back to the closest section, or to the parent it named.
        foreach ($choices as $i => $choice) {
            if ($choice['category_id'] === null && $choice['new_category'] !== null && $existing->contains('id', $choice['new_category']['parent_id'])) {
                $choices[$i]['category_id'] = $choice['new_category']['parent_id'];
            }
        }

        return $made;
    }

    /**
     * An existing category with the same or almost the same name ("ETF" / "ETFs", "Fx" / "FX"),
     * so the planner never makes a second one.
     *
     * @param  Collection<int, Category>  $existing
     */
    public function nearDuplicate(string $name, Collection $existing): ?Category
    {
        $wanted = Str::slug(Str::singular($name));

        foreach ($existing as $category) {
            $have = Str::slug(Str::singular($category->name));

            similar_text($wanted, $have, $percent);

            if ($wanted === $have || $wanted === $category->slug || $percent >= 85
                || (min(strlen($wanted), strlen($have)) >= 5 && levenshtein($wanted, $have) <= 1)) {
                return $category;
            }
        }

        return null;
    }

    /**
     * Publish times for the new stories: spread over the next hour of the publishing window
     * (two hours for the head start, the rest of the window for a whole-day plan), every 5 minutes.
     *
     * @return list<CarbonImmutable>
     */
    protected function times(int $count, CarbonImmutable $now, bool $wholeDay): array
    {
        ['from' => $from, 'until' => $until] = $this->window($now);
        $start = $now->addMinutes(30)->max($from);

        if ($start->gte($until)) {
            $until = $start->addHour();
        }

        $span = match (true) {
            $wholeDay => $start->diffInMinutes($until),
            $now->lt($from) => 120,
            default => 60,
        };
        // A late first round (many stories at once) is spread wider: at least 10 minutes apart.
        $span = max(5, min(max($span, $count * 10), $start->diffInMinutes($until)));
        $step = $count > 1 ? $span / $count : 0;
        $times = [];

        for ($i = 0; $i < $count; $i++) {
            $at = $start->addMinutes((int) round($i * $step));
            $times[] = $at->setTime($at->hour, intdiv($at->minute, 5) * 5);
        }

        return $times;
    }

    /** @return array{from: CarbonImmutable, until: CarbonImmutable} today's publishing hours */
    protected function window(CarbonImmutable $now): array
    {
        $hours = $this->newsroom->publishingHours();
        $from = $this->at($now, $hours['from'], 7);
        $until = $this->at($now, $hours['until'], 22);

        return ['from' => $from, 'until' => $until->gt($from) ? $until : $from->addHours(15)];
    }

    protected function at(CarbonImmutable $day, string $time, int $defaultHour): CarbonImmutable
    {
        return preg_match('/^(\d{1,2}):(\d{2})$/', trim($time), $m) === 1
            ? $day->setTime(min(23, (int) $m[1]), min(59, (int) $m[2]))
            : $day->setTime($defaultHour, 0);
    }

    protected function assertPlanned(Story $story): void
    {
        if ($story->status !== StoryStatus::Planned) {
            throw ValidationException::withMessages(['story' => __('newsroom.errors.not_planned')]);
        }
    }
}
