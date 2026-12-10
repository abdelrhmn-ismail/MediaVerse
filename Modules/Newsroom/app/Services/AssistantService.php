<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Analytics\Data\DateRange;
use Modules\Analytics\Services\AnalyticsReportService;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Articles\Services\ArticleService;
use Modules\Articles\Services\CategoryService;
use Modules\Newsroom\Ai\NoAiAvailableException;

/**
 * The AI assistant of a site's dashboard.
 *
 * The admin writes a message; the AI answers with a short reply and at most one action
 * ({"tool": ..., "args": {...}}), because the free models have no native tool calling. The
 * action is checked here (known tool, the user's role) and run through the same services the
 * screens use. Anything that publishes, archives, pauses or changes a live article comes back
 * as a pending action and only runs after the admin clicks Confirm (confirm()).
 *
 * Every answer has the shape:
 * {reply: ?string, result: ?string, error: ?string, pending: ?array{tool, args, summary}, article_id: ?int}
 */
class AssistantService
{
    /** Messages of the conversation sent with each question. */
    public const HISTORY = 8;

    /** Longest message accepted from the admin. */
    public const MAX_MESSAGE = 2000;

    /**
     * The tools: what the AI is told, and whether only editors may use them / a click must confirm them.
     * A tool marked confirm => 'live' asks only when the article is on the site.
     *
     * @var array<string, array{about: string, args: string, editors: bool, confirm: bool|string}>
     */
    public const TOOLS = [
        'find_articles' => ['about' => 'Find articles of this site by words of their title or by id.', 'args' => '{"query": "title words or an id"}', 'editors' => false, 'confirm' => false],
        'top_articles' => ['about' => 'The most read articles of a period.', 'args' => '{"period": "yesterday" | "today" | "7d" | "28d"}', 'editors' => false, 'confirm' => false],
        'plan_summary' => ['about' => "Today's newsroom plan and pipeline in numbers (found, planned, writing, held, waiting for review, published) and whether the newsroom is on.", 'args' => '{}', 'editors' => false, 'confirm' => false],
        'create_category' => ['about' => 'Create a category, or a sub-category under a main category.', 'args' => '{"name": "ETFs", "parent": "name of the main category, or null for a main category"}', 'editors' => true, 'confirm' => false],
        'rewrite_section' => ['about' => 'Rewrite one section of an article by an instruction. Sections are "intro" (the opening) or the text of a sub-heading.', 'args' => '{"article": "id or title words", "section": "intro" | "sub-heading text", "instruction": "what to change"}', 'editors' => false, 'confirm' => 'live'],
        'publish_article' => ['about' => 'Publish an article now.', 'args' => '{"article": "id or title words"}', 'editors' => true, 'confirm' => true],
        'archive_article' => ['about' => 'Take an article off the site (archive it).', 'args' => '{"article": "id or title words"}', 'editors' => true, 'confirm' => true],
        'pause_newsroom' => ['about' => "Pause this site's AI newsroom (today's plan stops, nothing new is written or published by it).", 'args' => '{}', 'editors' => true, 'confirm' => true],
        'resume_newsroom' => ['about' => "Turn this site's AI newsroom back on.", 'args' => '{}', 'editors' => true, 'confirm' => true],
    ];

    /** Periods of top_articles. */
    public const PERIODS = ['yesterday', 'today', '7d', '28d'];

    public function __construct(
        protected AiService $ai,
        protected ArticleService $articleService,
        protected ArticleRepositoryInterface $articles,
        protected CategoryService $categoryService,
        protected CategoryRepositoryInterface $categories,
        protected PlannerService $planner,
        protected ReviewService $review,
        protected ControlRoomService $room,
        protected AnalyticsReportService $reports,
    ) {
    }

    /**
     * Answers one message of the admin.
     *
     * @param  list<array{role: string, text: string}>  $history  earlier messages, oldest first
     * @return array{reply: string|null, result: string|null, error: string|null, pending: array{tool: string, args: array<string, mixed>, summary: string}|null, article_id: int|null}
     */
    public function ask(string $message, array $history, ?int $userId, ?int $articleId = null): array
    {
        $message = Str::limit(trim($message), self::MAX_MESSAGE, '');

        if ($message === '') {
            return self::outcome(error: __('newsroom.assistant.errors.empty'));
        }

        try {
            $result = $this->ai->json(
                'assistant',
                $this->systemPrompt($userId),
                $this->userPrompt($message, $history, $articleId),
                800,
                ['article_id' => $articleId],
            );
        } catch (NoAiAvailableException) {
            return self::outcome(error: __('newsroom.assistant.errors.no_ai'));
        }

        $reply = Str::limit(trim(strip_tags((string) ($result->data['reply'] ?? ''))), self::MAX_MESSAGE);
        $action = $result->data['action'] ?? null;

        if (! is_array($action) || ! is_string($action['tool'] ?? null) || trim($action['tool']) === '') {
            return self::outcome(reply: $reply !== '' ? $reply : __('newsroom.assistant.errors.no_answer'), articleId: $articleId);
        }

        $args = is_array($action['args'] ?? null) ? $action['args'] : [];

        return ['reply' => $reply !== '' ? $reply : null] + $this->handle(trim($action['tool']), $args, $userId, false, $articleId);
    }

    /**
     * Runs a pending action after the admin clicked Confirm. The tool and the role are checked again.
     *
     * @param  array{tool?: mixed, args?: mixed}  $pending
     * @return array{reply: string|null, result: string|null, error: string|null, pending: array{tool: string, args: array<string, mixed>, summary: string}|null, article_id: int|null}
     */
    public function confirm(array $pending, ?int $userId): array
    {
        return $this->handle((string) ($pending['tool'] ?? ''), is_array($pending['args'] ?? null) ? $pending['args'] : [], $userId, true);
    }

    /** Whether this admin may use the tool (editors-only tools need a user who can publish). */
    public function mayUse(string $tool, ?int $userId): bool
    {
        return isset(self::TOOLS[$tool]) && (! self::TOOLS[$tool]['editors'] || $this->articleService->canPublish($userId));
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array{reply: string|null, result: string|null, error: string|null, pending: array{tool: string, args: array<string, mixed>, summary: string}|null, article_id: int|null}
     */
    protected function handle(string $tool, array $args, ?int $userId, bool $confirmed, ?int $articleId = null): array
    {
        if (! isset(self::TOOLS[$tool])) {
            return self::outcome(error: __('newsroom.assistant.errors.unknown_tool', ['tool' => Str::limit($tool, 40)]));
        }

        if (! $this->mayUse($tool, $userId)) {
            return self::outcome(error: __('newsroom.assistant.errors.not_allowed'));
        }

        try {
            return match ($tool) {
                'find_articles' => $this->findArticles((string) ($args['query'] ?? '')),
                'top_articles' => $this->topArticles((string) ($args['period'] ?? 'yesterday')),
                'plan_summary' => $this->planSummary(),
                'create_category' => $this->createCategory((string) ($args['name'] ?? ''), filled($args['parent'] ?? null) ? (string) $args['parent'] : null),
                'rewrite_section' => $this->rewriteSection($args, $userId, $confirmed, $articleId),
                'publish_article' => $this->publishArticle($args['article'] ?? null, $userId, $confirmed, $articleId),
                'archive_article' => $this->archiveArticle($args['article'] ?? null, $userId, $confirmed, $articleId),
                'pause_newsroom' => $this->setNewsroom(false, $confirmed),
                'resume_newsroom' => $this->setNewsroom(true, $confirmed),
            };
        } catch (ValidationException $e) {
            return self::outcome(error: (string) collect($e->errors())->flatten()->first());
        } catch (NoAiAvailableException) {
            return self::outcome(error: __('newsroom.assistant.errors.no_ai'));
        }
    }

    protected function findArticles(string $query): array
    {
        $query = trim($query);
        $found = $this->search($query, 8);

        if ($found === []) {
            return self::outcome(error: __('newsroom.assistant.errors.article_not_found', ['query' => Str::limit($query, 60)]));
        }

        return self::outcome(
            result: trans_choice('newsroom.assistant.results.found', count($found), ['count' => count($found)])."\n".implode("\n", array_map(self::articleLine(...), $found)),
            articleId: count($found) === 1 ? $found[0]->id : null,
        );
    }

    protected function topArticles(string $period): array
    {
        $period = in_array($period, self::PERIODS, true) ? $period : 'yesterday';
        $rows = $this->reports->siteTop('article', DateRange::preset($period, false), 5);

        if ($rows->isEmpty()) {
            return self::outcome(result: __('newsroom.assistant.results.no_views', ['period' => __('newsroom.assistant.periods.'.$period)]));
        }

        $lines = $rows->values()->map(fn (object $row, int $i): string => __('newsroom.assistant.results.top_line', [
            'n' => $i + 1,
            'title' => (string) ($row->label ?: '#'.$row->value),
            'views' => number_format((int) $row->page_views),
            'visitors' => number_format((int) $row->visitors),
        ]))->implode("\n");

        return self::outcome(result: __('newsroom.assistant.results.top', ['period' => __('newsroom.assistant.periods.'.$period)])."\n".$lines);
    }

    protected function planSummary(): array
    {
        $p = $this->room->pipeline();
        $state = match (true) {
            $this->room->pausedEverywhere() => __('newsroom.assistant.results.paused_everywhere'),
            $this->room->isEnabled() => __('newsroom.assistant.results.newsroom_on'),
            default => __('newsroom.assistant.results.newsroom_off'),
        };

        return self::outcome(result: $state."\n".__('newsroom.assistant.results.plan', [
            'found' => $p['found'],
            'planned' => $p['planned'],
            'writing' => $p['writing'],
            'held' => $p['held'],
            'failed' => $p['failed'],
            'review' => $p['review'],
            'published' => $p['published'],
        ]));
    }

    protected function createCategory(string $name, ?string $parentName): array
    {
        $name = Str::limit(trim(strip_tags($name)), 60, '');

        if ($name === '') {
            throw ValidationException::withMessages(['name' => __('newsroom.assistant.errors.category_name')]);
        }

        $existing = $this->categories->allActive();
        $parent = null;

        if ($parentName !== null) {
            $parent = $this->planner->nearDuplicate($parentName, $existing->filter(fn (Category $c): bool => $c->isRoot()));

            if ($parent === null) {
                throw ValidationException::withMessages(['parent' => __('newsroom.assistant.errors.parent_not_found', ['name' => Str::limit($parentName, 60)])]);
            }
        }

        $duplicate = $this->planner->nearDuplicate($name, $existing);

        if ($duplicate !== null) {
            throw ValidationException::withMessages(['name' => __('newsroom.assistant.errors.category_exists', ['name' => $duplicate->fullName()])]);
        }

        $category = $this->categoryService->create([
            'name' => Str::ucfirst($name),
            'parent_id' => $parent?->id,
            'is_active' => true,
        ]);

        return self::outcome(result: $parent !== null
            ? __('newsroom.assistant.results.sub_category_created', ['name' => $category->name, 'parent' => $parent->name])
            : __('newsroom.assistant.results.category_created', ['name' => $category->name]));
    }

    /** @param  array<string, mixed>  $args */
    protected function rewriteSection(array $args, ?int $userId, bool $confirmed, ?int $articleId): array
    {
        $article = $this->resolveArticle($args['article'] ?? null, $articleId);

        if (is_array($article)) {
            return $article;
        }

        if (! $this->articleService->canEdit($article, $userId)) {
            return self::outcome(error: __('newsroom.assistant.errors.not_allowed'));
        }

        $instruction = Str::limit(trim(strip_tags((string) ($args['instruction'] ?? ''))), 1000, '');

        if ($instruction === '') {
            throw ValidationException::withMessages(['instruction' => __('newsroom.assistant.errors.no_instruction')]);
        }

        $sections = $this->review->sections($article);
        $index = self::sectionIndex($sections, $args['section'] ?? null);

        if ($index === null) {
            $names = array_map(static fn (?string $h): string => $h ?? __('newsroom.assistant.intro'), $sections);

            return self::outcome(error: __('newsroom.assistant.errors.section_not_found', ['sections' => implode(' · ', $names)]), articleId: $article->id);
        }

        $sectionName = $sections[$index] ?? __('newsroom.assistant.intro');

        // A live article changes on the site at once: ask first.
        if ($article->isLive() && ! $confirmed) {
            return self::pending('rewrite_section', ['article' => $article->id, 'section' => $index, 'instruction' => $instruction],
                __('newsroom.assistant.confirm.rewrite_live', ['section' => $sectionName, 'title' => $article->title]), $article->id);
        }

        $article = $this->review->rewriteSection($article, $index, $instruction, $userId);

        return self::outcome(result: __('newsroom.assistant.results.rewritten', ['section' => $sectionName, 'title' => $article->title]), articleId: $article->id);
    }

    protected function publishArticle(mixed $ref, ?int $userId, bool $confirmed, ?int $articleId): array
    {
        $article = $this->resolveArticle($ref, $articleId);

        if (is_array($article)) {
            return $article;
        }

        if (in_array($article->status, [ArticleStatus::Published, ArticleStatus::Scheduled], true)) {
            return self::outcome(error: __('newsroom.assistant.errors.already_published', ['title' => $article->title]), articleId: $article->id);
        }

        if (! $confirmed) {
            return self::pending('publish_article', ['article' => $article->id], __('newsroom.assistant.confirm.publish', ['title' => $article->title]), $article->id);
        }

        // A newsroom article waiting for review goes through the review queue, so the decision is remembered.
        $article = $article->status === ArticleStatus::Pending
            ? $this->review->approve($article, $userId)
            : $this->articleService->publish($article, $userId);

        return self::outcome(result: __('newsroom.assistant.results.published', ['title' => $article->title]), articleId: $article->id);
    }

    protected function archiveArticle(mixed $ref, ?int $userId, bool $confirmed, ?int $articleId): array
    {
        $article = $this->resolveArticle($ref, $articleId);

        if (is_array($article)) {
            return $article;
        }

        if ($article->status === ArticleStatus::Archived) {
            return self::outcome(error: __('newsroom.assistant.errors.already_archived', ['title' => $article->title]), articleId: $article->id);
        }

        if (! $confirmed) {
            return self::pending('archive_article', ['article' => $article->id], __('newsroom.assistant.confirm.archive', ['title' => $article->title]), $article->id);
        }

        $article = $this->articleService->archive($article, $userId);

        return self::outcome(result: __('newsroom.assistant.results.archived', ['title' => $article->title]), articleId: $article->id);
    }

    protected function setNewsroom(bool $on, bool $confirmed): array
    {
        if ($on && $this->room->pausedEverywhere()) {
            return self::outcome(error: __('newsroom.assistant.results.paused_everywhere'));
        }

        if ($this->room->isEnabled() === $on) {
            return self::outcome(result: __($on ? 'newsroom.assistant.results.newsroom_on' : 'newsroom.assistant.results.newsroom_off'));
        }

        if (! $confirmed) {
            return self::pending($on ? 'resume_newsroom' : 'pause_newsroom', [], __($on ? 'newsroom.assistant.confirm.resume' : 'newsroom.assistant.confirm.pause'));
        }

        $this->room->setEnabled($on);

        return self::outcome(result: __($on ? 'newsroom.assistant.results.resumed' : 'newsroom.assistant.results.paused'));
    }

    /**
     * The article meant by an id or words of its title; with nothing given, the article of the
     * conversation. Returns an answer (error / question) when there is no single match.
     *
     * @return Article|array{reply: string|null, result: string|null, error: string|null, pending: null, article_id: int|null}
     */
    protected function resolveArticle(mixed $ref, ?int $articleId): Article|array
    {
        $ref = is_scalar($ref) ? trim((string) $ref) : '';

        if ($ref === '' && $articleId !== null) {
            $ref = (string) $articleId;
        }

        if ($ref === '') {
            return self::outcome(error: __('newsroom.assistant.errors.which_article'));
        }

        $found = $this->search($ref, 6);

        if ($found === []) {
            return self::outcome(error: __('newsroom.assistant.errors.article_not_found', ['query' => Str::limit($ref, 60)]));
        }

        if (count($found) > 1) {
            return self::outcome(error: __('newsroom.assistant.errors.many_articles')."\n".implode("\n", array_map(self::articleLine(...), $found)));
        }

        return $found[0];
    }

    /** @return list<Article> an id ("12", "#12") or the words of a title */
    protected function search(string $query, int $limit): array
    {
        if (preg_match('/^#?(\d+)$/', $query, $m) === 1) {
            $article = $this->articles->find((int) $m[1]);

            return $article instanceof Article ? [$article] : [];
        }

        $words = preg_split('/[\s,.:;!?"\'«»()]+/u', mb_strtolower($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values($this->articles->withTitleWords($words, $limit)->all());
    }

    /**
     * The section index for "intro", a number or a sub-heading's text; null when none matches.
     *
     * @param  array<int, string|null>  $sections
     */
    protected static function sectionIndex(array $sections, mixed $wanted): ?int
    {
        $wanted = is_scalar($wanted) ? mb_strtolower(trim((string) $wanted)) : '';

        if ($wanted === '' || in_array($wanted, ['intro', 'introduction', 'opening', 'lead', 'lede', 'first'], true)) {
            $first = array_search(null, $sections, true);

            return $first === false ? null : (int) $first;
        }

        if (ctype_digit($wanted) && array_key_exists((int) $wanted, $sections)) {
            return (int) $wanted;
        }

        foreach ($sections as $i => $heading) {
            if ($heading !== null && (mb_strtolower($heading) === $wanted || str_contains(mb_strtolower($heading), $wanted))) {
                return $i;
            }
        }

        return null;
    }

    protected function systemPrompt(?int $userId): string
    {
        $tools = collect(self::TOOLS)
            ->filter(fn (array $tool, string $name): bool => $this->mayUse($name, $userId))
            ->map(fn (array $tool, string $name): string => "- {$name} {$tool['args']}: {$tool['about']}")
            ->implode("\n");
        $site = (string) (tenancy()->tenant?->name ?? 'the site');

        return "You are the assistant inside the admin dashboard of {$site}, an English news site. Today is ".now()->toDateString().".\n"
            ."You help the site's team with these tools (the only ones you may use):\n{$tools}\n\n"
            ."Rules:\n"
            ."- Use at most one tool per answer. Fill its args from the conversation; for an article give its id when the conversation shows it, otherwise words of its title.\n"
            ."- When something the tool needs is missing or unclear, ask one short question and set action to null.\n"
            ."- The app runs the tool and shows its result itself (publishing, archiving and pausing wait for the admin's click): never say an action is done, and never invent numbers or articles.\n"
            ."- For anything the tools cannot do, say so briefly and set action to null.\n"
            ."- Write the reply in the same language as the admin's last message (Arabic or English), short and plain.\n"
            ."- When you call a tool, you do not know its result yet: the reply is one short sentence saying what you are doing (e.g. \"Here is today's plan.\"), never numbers, names or results you have not seen.\n\n"
            .'Return JSON: {"reply": "...", "action": {"tool": "create_category", "args": {"name": "ETFs", "parent": "Markets"}}} or {"reply": "...", "action": null}';
    }

    /** @param  list<array{role: string, text: string}>  $history */
    protected function userPrompt(string $message, array $history, ?int $articleId): string
    {
        $lines = collect(array_slice($history, -self::HISTORY))
            ->map(static fn (array $m): string => (($m['role'] ?? '') === 'user' ? 'Admin' : 'Assistant').': '.Str::limit((string) ($m['text'] ?? ''), 600))
            ->implode("\n");
        $article = $articleId !== null ? $this->articles->find($articleId) : null;

        return ($article instanceof Article ? "Article open in this conversation: #{$article->id} \"{$article->title}\" ({$article->status->value})\n\n" : '')
            .($lines !== '' ? "Conversation so far:\n{$lines}\n\n" : '')
            ."Admin's new message: {$message}";
    }

    protected static function articleLine(Article $article): string
    {
        return "#{$article->id} · {$article->title} ({$article->status->getLabel()})";
    }

    /** @param  array<string, mixed>  $args */
    protected static function pending(string $tool, array $args, string $summary, ?int $articleId = null): array
    {
        return ['reply' => null, 'result' => null, 'error' => null, 'pending' => ['tool' => $tool, 'args' => $args, 'summary' => $summary], 'article_id' => $articleId];
    }

    protected static function outcome(?string $reply = null, ?string $result = null, ?string $error = null, ?int $articleId = null): array
    {
        return ['reply' => $reply, 'result' => $result, 'error' => $error, 'pending' => null, 'article_id' => $articleId];
    }
}
