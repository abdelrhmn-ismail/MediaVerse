<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Analytics\Repositories\Contracts\ReportRepositoryInterface;
use Modules\Analytics\Services\RollupService;
use Modules\Newsroom\Filament\Pages\ReviewQueue;
use Modules\Newsroom\Models\Brief;
use Modules\Newsroom\Repositories\Contracts\BriefRepositoryInterface;
use Modules\Newsroom\Repositories\Contracts\RefreshRepositoryInterface;
use Modules\Sites\Services\SiteContext;
use Throwable;

/**
 * The morning brief (phase 19 step 5): each morning the numbers of the day before (traffic, the
 * most read articles, sources, the newsroom's day, what waits for an editor, the best search
 * opportunity) become a short brief written by the AI: what happened, what worked, what needs
 * attention. It has buttons that act on it (apply the waiting refreshes, open the review queue,
 * write the search opportunity), shows at the top of the site dashboard and is sent on Telegram.
 * Without an AI answer the brief is written from the numbers alone. The brief is English.
 */
class BriefService
{
    /** Refreshes applied by one press of the button. */
    public const APPLY_AT_ONCE = 10;

    /** Lines per part of the brief. */
    public const LINES = 3;

    public function __construct(
        protected BriefRepositoryInterface $briefs,
        protected ReportRepositoryInterface $reports,
        protected RollupService $rollup,
        protected DailyReportService $daily,
        protected RefreshRepositoryInterface $refreshRepository,
        protected RefreshService $refreshes,
        protected OpportunityService $opportunities,
        protected AiService $ai,
        protected TelegramService $telegram,
        protected SiteContext $sites,
    ) {
    }

    /** The brief about $day (default yesterday), made again when it exists. */
    public function build(?CarbonImmutable $day = null): Brief
    {
        $day = ($day ?? CarbonImmutable::yesterday())->startOfDay();
        $facts = $this->facts($day);
        $text = $this->write($facts);

        $data = [
            'facts' => $facts,
            'headline' => $text['headline'],
            'happened' => $text['happened'],
            'worked' => $text['worked'],
            'attention' => $text['attention'],
            'actions' => $this->actions($facts),
            'model' => $text['model'],
            'tokens' => $text['tokens'],
        ];

        $brief = $this->briefs->forDay($day);

        /** @var Brief $brief */
        $brief = $brief !== null ? $this->briefs->update($brief, $data) : $this->briefs->create(['day' => $day->toDateString()] + $data);

        return $brief;
    }

    /** The brief shown on the dashboard: yesterday's, or the day before's until the new one is made. */
    public function latest(): ?Brief
    {
        return $this->briefs->latestSince(CarbonImmutable::yesterday()->subDay());
    }

    /**
     * Every site's latest brief, for the platform dashboard.
     *
     * @return list<array{id: string, name: string, day: string, headline: string|null, attention: list<string>, url: string}>
     */
    public function allSites(): array
    {
        $list = [];

        foreach ($this->sites->switchableSites() as $site) {
            /** @var Brief|null $brief */
            $brief = $site->run(fn (): ?Brief => $this->latest());

            if ($brief !== null) {
                $list[] = [
                    'id' => (string) $site->getTenantKey(),
                    'name' => (string) $site->name,
                    'day' => $brief->day->translatedFormat('D j M'),
                    'headline' => $brief->headline,
                    'attention' => array_slice((array) $brief->attention, 0, 2),
                    'url' => SiteContext::dashboardUrl($site),
                ];
            }
        }

        return $list;
    }

    /**
     * Carries out one button of the brief.
     *
     * @return array{kind: string, applied?: int, failed?: int, title?: string, time?: string}
     *
     * @throws ValidationException
     */
    public function act(Brief $brief, int $index, ?int $adminUserId = null): array
    {
        $actions = (array) $brief->actions;
        $action = $actions[$index] ?? null;

        if ($action === null || $action['kind'] === 'review') {
            throw ValidationException::withMessages(['brief' => __('newsroom.errors.brief_action')]);
        }

        if (isset($action['done'])) {
            throw ValidationException::withMessages(['brief' => __('newsroom.errors.brief_done')]);
        }

        if ($action['kind'] === 'refreshes') {
            $result = ['kind' => 'refreshes', 'applied' => 0, 'failed' => 0];

            foreach ($this->refreshRepository->pending(self::APPLY_AT_ONCE) as $refresh) {
                try {
                    $this->refreshes->apply($refresh, $adminUserId);
                    $result['applied']++;
                } catch (Throwable) {
                    // An outdated refresh stays for an editor on the Refreshes screen.
                    $result['failed']++;
                }
            }

            $done = "Applied {$result['applied']} refresh(es)".($result['failed'] > 0 ? ", {$result['failed']} left for an editor" : '').'.';
        } else {
            $story = $this->opportunities->planArticle((string) $action['query'], (int) ($action['impressions'] ?? 0));
            $result = ['kind' => 'opportunity', 'title' => $story->title, 'time' => (string) $story->publish_at?->format('H:i')];
            $done = "Planned \"{$story->title}\" for {$result['time']}.";
        }

        $actions[$index]['done'] = $done;
        $this->briefs->update($brief, ['actions' => $actions]);

        return $result;
    }

    /** A button pressed on Telegram (the site is current). Returns the answer shown there. */
    public function actFromTelegram(int $briefId, int $index): string
    {
        $brief = $this->briefs->find($briefId);

        if (! $brief instanceof Brief) {
            return 'That brief no longer exists.';
        }

        try {
            $result = $this->act($brief, $index);
        } catch (ValidationException $e) {
            return 'Could not do it: '.Str::limit(strip_tags((string) collect($e->errors())->flatten()->first()), 150);
        } catch (Throwable $e) {
            return 'Could not do it: '.Str::limit($e->getMessage(), 150);
        }

        return $result['kind'] === 'refreshes'
            ? "✅ Applied {$result['applied']} refresh(es)".(($result['failed'] ?? 0) > 0 ? ", {$result['failed']} left for an editor" : '')
            : "✅ Planned \"{$result['title']}\" for {$result['time']}";
    }

    /** Sends the brief to the owner's Telegram, once. Returns whether it was sent. */
    public function send(Brief $brief, Tenant $site): bool
    {
        if ($brief->sent_at !== null || ! $this->telegram->wants('brief')) {
            return false;
        }

        $sent = $this->telegram->send(self::message($brief, (string) $site->name), $this->buttons($brief, $site)) !== null;

        if ($sent) {
            $this->briefs->update($brief, ['sent_at' => now()]);
        }

        return $sent;
    }

    public static function message(Brief $brief, string $siteName): string
    {
        $part = static fn (string $title, ?array $lines): string => $lines !== null && $lines !== []
            ? "\n\n<b>{$title}</b>\n".implode("\n", array_map(static fn (string $l): string => '• '.e($l), $lines))
            : '';

        return '☀️ <b>Morning brief · '.e($siteName).'</b> · '.$brief->day->format('D j M')
            .($brief->headline !== null ? "\n".e($brief->headline) : '')
            .$part('What happened', $brief->happened)
            .$part('What worked', $brief->worked)
            .$part('Needs attention', $brief->attention);
    }

    /**
     * The numbers of the day (English keys and names; they go to the AI as they are).
     *
     * @return array<string, mixed>
     */
    public function facts(CarbonImmutable $day): array
    {
        // The hourly roll-up may not have finished the day yet.
        try {
            $this->rollup->rollupDay($day);
        } catch (Throwable) {
            // The brief uses what is there.
        }

        $now = $this->reports->sum('total', $day, $day);
        $before = $this->reports->sum('total', $day->subWeek(), $day->subWeek());
        $newsroom = $this->daily->forSite($day);

        try {
            $ideas = array_map(static fn (array $i): array => ['search' => $i['query'], 'impressions_28_days' => $i['impressions']], $this->opportunities->articleIdeas(3));
        } catch (Throwable) {
            $ideas = [];
        }

        return [
            'site' => (string) (tenant('name') ?? ''),
            'niche' => (string) (tenant('niche')?->value ?? ''),
            'day' => $day->format('l, F j, Y'),
            'traffic' => [
                'visits' => $now['visits'],
                'visitors' => $now['visitors'],
                'page_views' => $now['page_views'],
                // No visits a week before (a new site, tracking not on yet): nothing to compare with.
                'visits_same_day_last_week' => $before['visits'] > 0 ? $before['visits'] : null,
                'change_percent' => $before['visits'] > 0 ? (int) round(($now['visits'] - $before['visits']) / $before['visits'] * 100) : null,
            ],
            'most_read' => $this->reports->top('article', $day, $day, 3)
                ->map(static fn ($row): array => ['title' => (string) $row->label, 'views' => (int) $row->page_views])->values()->all(),
            'sources' => $this->reports->top('source_type', $day, $day, 4, 'visits')
                ->map(static fn ($row): array => ['source' => (string) $row->value, 'visits' => (int) $row->visits])->values()->all(),
            'newsroom' => [
                'published' => $newsroom['published'],
                'written_by_ai' => $newsroom['written'],
                'published_on_their_own' => $newsroom['auto'],
                'held' => $newsroom['held'],
                'failed' => $newsroom['failed'],
            ],
            'waiting_for_review' => $newsroom['waiting_review'],
            'refreshes_waiting' => $this->refreshes->countPending(),
            'search_opportunities' => $ideas,
        ];
    }

    /**
     * @param  array<string, mixed>  $facts
     * @return list<array{kind: string, count?: int, query?: string, impressions?: int}>
     */
    protected function actions(array $facts): array
    {
        $actions = [];

        if ($facts['refreshes_waiting'] > 0) {
            $actions[] = ['kind' => 'refreshes', 'count' => (int) $facts['refreshes_waiting']];
        }

        if ($facts['waiting_for_review'] > 0) {
            $actions[] = ['kind' => 'review', 'count' => (int) $facts['waiting_for_review']];
        }

        if (($idea = $facts['search_opportunities'][0] ?? null) !== null) {
            $actions[] = ['kind' => 'opportunity', 'query' => (string) $idea['search'], 'impressions' => (int) $idea['impressions_28_days']];
        }

        return $actions;
    }

    /**
     * The AI's brief, or one from the numbers alone.
     *
     * @param  array<string, mixed>  $facts
     * @return array{headline: string, happened: list<string>, worked: list<string>, attention: list<string>, model: string|null, tokens: int}
     */
    protected function write(array $facts): array
    {
        try {
            $result = $this->ai->json(
                'brief',
                'You are the managing editor of '.($facts['site'] ?: 'a news site').'. Each morning you give the owner a short brief about yesterday. '
                .'Use ONLY the numbers given; never guess causes you cannot see in them, never invent numbers. Plain, short sentences.',
                "Yesterday's numbers (JSON):\n".json_encode($facts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)."\n\n"
                .'Write the brief. "headline": one sentence with the main point of the day. '
                .'"happened": up to 3 lines on what happened (traffic against the same day last week when that number is given, what was published). '
                .'"worked": up to 3 lines on what worked (name the most read articles by title, the sources that brought visitors). '
                .'"attention": up to 3 lines on what needs the owner: articles waiting for review, refreshes waiting, articles the newsroom held back (written but stopped by its checks) or failed to write, a search people make that the site has no page for. '
                .'Each line one short sentence with its number. Leave a list empty when there is nothing to say. '
                .'Return JSON: {"headline": "...", "happened": ["..."], "worked": ["..."], "attention": ["..."]}.',
                900,
            );

            $lines = static fn (mixed $list): array => array_values(array_slice(array_filter(array_map(
                static fn (mixed $l): string => Str::limit(trim(strip_tags((string) (is_scalar($l) ? $l : ''))), 300, ''),
                (array) $list,
            )), 0, self::LINES));
            $headline = Str::limit(trim(strip_tags((string) ($result->data['headline'] ?? ''))), 480, '');

            if ($headline !== '') {
                return [
                    'headline' => $headline,
                    'happened' => $lines($result->data['happened'] ?? []),
                    'worked' => $lines($result->data['worked'] ?? []),
                    'attention' => $lines($result->data['attention'] ?? []),
                    'model' => $result->modelKey(),
                    'tokens' => $result->reply->tokens(),
                ];
            }
        } catch (Throwable) {
            // No AI today: the brief is written from the numbers.
        }

        return self::plain($facts) + ['model' => null, 'tokens' => 0];
    }

    /**
     * The brief from the numbers alone.
     *
     * @param  array<string, mixed>  $facts
     * @return array{headline: string, happened: list<string>, worked: list<string>, attention: list<string>}
     */
    public static function plain(array $facts): array
    {
        $t = $facts['traffic'];
        $n = $facts['newsroom'];
        $change = $t['change_percent'] !== null ? ' ('.($t['change_percent'] >= 0 ? '+' : '').$t['change_percent'].'% on the same day last week)' : '';

        $happened = [number_format($t['page_views']).' page views from '.number_format($t['visitors']).' visitors.'];

        if ($n['published'] > 0) {
            $happened[] = "{$n['published']} article(s) published".($n['published_on_their_own'] > 0 ? ", {$n['published_on_their_own']} on their own" : '').'.';
        }

        $worked = [];

        if (($top = $facts['most_read'][0] ?? null) !== null) {
            $worked[] = "Most read: \"{$top['title']}\" ({$top['views']} views).";
        }

        if (($source = $facts['sources'][0] ?? null) !== null) {
            $worked[] = "Most visits came from {$source['source']} ({$source['visits']}).";
        }

        $attention = [];

        if ($facts['waiting_for_review'] > 0) {
            $attention[] = "{$facts['waiting_for_review']} article(s) wait for review.";
        }

        if ($facts['refreshes_waiting'] > 0) {
            $attention[] = "{$facts['refreshes_waiting']} refresh(es) of older articles wait for an editor.";
        }

        if ($n['failed'] > 0) {
            $attention[] = "{$n['failed']} article(s) failed to be written.";
        }

        if (($idea = $facts['search_opportunities'][0] ?? null) !== null && count($attention) < self::LINES) {
            $attention[] = "People search \"{$idea['search']}\" and the site has no good page for it.";
        }

        return [
            'headline' => number_format($t['visits']).' visits yesterday'.$change.'.',
            'happened' => $happened,
            'worked' => $worked,
            'attention' => array_slice($attention, 0, self::LINES),
        ];
    }

    /**
     * Telegram buttons: actions answer in the chat, the review queue opens in the admin.
     *
     * @return list<list<array<string, string>>>
     */
    protected function buttons(Brief $brief, Tenant $site): array
    {
        $rows = [];

        foreach ((array) $brief->actions as $i => $action) {
            if (isset($action['done'])) {
                continue;
            }

            if ($action['kind'] === 'review') {
                if (($url = $this->pageUrl(ReviewQueue::class)) !== null) {
                    $rows[] = [['text' => "📝 Review {$action['count']} article(s)", 'url' => $url]];
                }

                continue;
            }

            $text = $action['kind'] === 'refreshes'
                ? "🔄 Apply {$action['count']} refresh(es)"
                : '✍️ Write: '.Str::limit((string) $action['query'], 40);
            $rows[] = [['text' => $text, 'callback_data' => "b:{$site->getTenantKey()}:{$brief->id}:{$i}"]];
        }

        try {
            $rows[] = [['text' => 'Open the site dashboard', 'url' => SiteContext::dashboardUrl($site)]];
        } catch (Throwable) {
            // No admin address outside a request (tests).
        }

        return $rows;
    }

    /** @param  class-string<\Filament\Pages\Page>  $page */
    public function pageUrl(string $page): ?string
    {
        try {
            return $page::getUrl(panel: 'site', tenant: tenant());
        } catch (Throwable) {
            // No admin address outside a request (tests).
            return null;
        }
    }
}
