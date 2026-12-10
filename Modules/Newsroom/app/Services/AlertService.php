<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Modules\Analytics\Repositories\Contracts\TrackingRepositoryInterface;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Newsroom\Enums\AlertKind;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Alert;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Repositories\Contracts\AlertRepositoryInterface;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;
use Modules\Seo\Repositories\Contracts\SearchConsoleRepositoryInterface;
use Throwable;

/**
 * Smart alerts (phase 19 step 6). Each hour the site's numbers are compared with what is usual:
 *  - visits today until this hour against the same hours of the same weekday in the last 4 weeks;
 *  - a referring site that never sent visitors before sends many today;
 *  - an article with many views in the last hour;
 *  - Google impressions of the last 7 days against the 7 before (Search Console);
 *  - many of today's AI articles held back by the fact check.
 * Before an alert is saved, the AI reads the numbers around it (sources, referrers, countries,
 * the most read and the newly published articles) and writes the likely reason in one or two
 * sentences. Alerts show on the site dashboard and go to Telegram; the same alert (kind and
 * subject) waits AlertKind::quietHours() before it may come again. The AI allowance alert is
 * TelegramService::problem() (sent when writing finds no model).
 */
class AlertService
{
    /** Visits are compared only from this hour on (too few visits earlier in the day). */
    public const FROM_HOUR = 3;

    /** Today at least this many times the usual, or at most DOWN of it. */
    public const UP = 1.6;

    public const DOWN = 0.5;

    /** Fewer visits than this (today and usual) is too small to tell. */
    public const MIN_VISITS = 40;

    /** Weeks of the same weekday that make the usual number, and how many must have visits. */
    public const WEEKS = 4;

    public const MIN_WEEKS = 2;

    /** Visits today from a site that never sent any before. */
    public const NEW_SOURCE_VISITS = 10;

    /** Views of one article in the last hour. */
    public const TAKE_OFF_VIEWS = 60;

    /** Google impressions: a fall of this share, from at least IMPRESSIONS_MIN in the 7 days before. */
    public const IMPRESSIONS_DROP = 0.3;

    public const IMPRESSIONS_MIN = 1000;

    /** Held by the fact check today: at least this many, and this share of what was written. */
    public const HELD_MIN = 4;

    public const HELD_SHARE = 0.4;

    /** AI calls for reasons per look (the rest are saved without one). */
    public const MAX_AI = 3;

    public function __construct(
        protected AlertRepositoryInterface $alerts,
        protected TrackingRepositoryInterface $tracking,
        protected ArticleRepositoryInterface $articles,
        protected StoryRepositoryInterface $stories,
        protected SearchConsoleRepositoryInterface $searchConsole,
        protected AiService $ai,
        protected TelegramService $telegram,
    ) {
    }

    /**
     * One look at the site's numbers.
     *
     * @return array{found: int, new: int, sent: int}
     */
    public function run(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $result = ['found' => 0, 'new' => 0, 'sent' => 0];
        $asked = 0;

        foreach ($this->detect($now) as $found) {
            $result['found']++;

            if ($this->alerts->existsSince($found['kind'], $found['subject'], $now->subHours($found['kind']->quietHours()))) {
                continue;
            }

            [$reason, $model] = $asked < self::MAX_AI ? $this->reason($found) : [null, null];
            $asked++;

            /** @var Alert $alert */
            $alert = $this->alerts->create([
                'kind' => $found['kind'],
                'subject' => Str::limit($found['subject'], 250, ''),
                'title' => Str::limit($found['title'], 490, ''),
                'facts' => $found['facts'],
                'reason' => $reason,
                'url' => $found['url'],
                'model' => $model,
            ]);
            $result['new']++;

            if ($this->send($alert)) {
                $result['sent']++;
            }
        }

        return $result;
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Alert> the dashboard's open alerts (last 3 days) */
    public function open(int $limit = 8): \Illuminate\Database\Eloquent\Collection
    {
        return $this->alerts->openSince(CarbonImmutable::now()->subDays(3), $limit);
    }

    public function close(Alert $alert): void
    {
        $this->alerts->update($alert, ['seen_at' => now()]);
    }

    public function closeAll(): int
    {
        return $this->alerts->closeAll();
    }

    /**
     * Everything unusual now (before the quiet hours are checked).
     *
     * @return list<array{kind: AlertKind, subject: string, title: string, facts: array<string, mixed>, url: string|null}>
     */
    public function detect(CarbonImmutable $now): array
    {
        return [
            ...$this->visits($now),
            ...$this->newSources($now),
            ...$this->takingOff($now),
            ...$this->impressions(),
            ...$this->factCheck($now),
        ];
    }

    /** @return list<array{kind: AlertKind, subject: string, title: string, facts: array<string, mixed>, url: string|null}> */
    protected function visits(CarbonImmutable $now): array
    {
        $day = $now->startOfDay();
        $until = $now->startOfHour();

        if ($until->hour < self::FROM_HOUR) {
            return [];
        }

        $today = $this->tracking->visitsBetween($day, $until);
        $weeks = [];

        for ($w = 1; $w <= self::WEEKS; $w++) {
            $from = $day->subWeeks($w);
            $visits = $this->tracking->visitsBetween($from, $from->addSeconds((int) $day->diffInSeconds($until)));

            if ($visits > 0) {
                $weeks[] = $visits;
            }
        }

        if (count($weeks) < self::MIN_WEEKS) {
            return [];
        }

        $usual = (int) round(array_sum($weeks) / count($weeks));
        $hours = '00:00–'.$until->format('H:i');
        $kind = match (true) {
            $today >= self::MIN_VISITS && $today >= $usual * self::UP => AlertKind::VisitsUp,
            $usual >= self::MIN_VISITS && $today <= $usual * self::DOWN => AlertKind::VisitsDown,
            default => null,
        };

        if ($kind === null) {
            return [];
        }

        $change = $usual > 0 ? (int) round(($today - $usual) / $usual * 100) : 0;
        $lastWeek = $day->subWeek();

        return [[
            'kind' => $kind,
            'subject' => '',
            'title' => number_format($today)." visits today ({$hours}), usually ".number_format($usual).' by this hour on a '.$day->format('l').' ('.($change >= 0 ? '+' : '')."{$change}%).",
            'facts' => [
                'visits_today' => $today,
                'usual_visits' => $usual,
                'same_weekday_weeks' => $weeks,
                'hours' => $hours,
            ] + $this->trafficContext($day, $until) + [
                'sources_same_hours_last_week' => $this->tracking->visitsByBetween('source_type', $lastWeek, $lastWeek->addSeconds((int) $day->diffInSeconds($until)), 6),
            ],
            'url' => null,
        ]];
    }

    /** @return list<array{kind: AlertKind, subject: string, title: string, facts: array<string, mixed>, url: string|null}> */
    protected function newSources(CarbonImmutable $now): array
    {
        $day = $now->startOfDay();
        $hosts = array_filter($this->tracking->visitsByBetween('referrer_host', $day, $now, 20), static fn (int $v): bool => $v >= self::NEW_SOURCE_VISITS);
        $seen = $this->tracking->referrersSeenBefore(array_map('strval', array_keys($hosts)), $day);
        $list = [];

        foreach ($hosts as $host => $visits) {
            if (in_array((string) $host, $seen, true)) {
                continue;
            }

            $list[] = [
                'kind' => AlertKind::NewSource,
                'subject' => (string) $host,
                'title' => "{$host} sent {$visits} visits today and never sent any before.",
                'facts' => ['new_referrer' => (string) $host, 'visits_from_it_today' => $visits] + $this->trafficContext($day, $now),
                'url' => null,
            ];
        }

        return $list;
    }

    /** @return list<array{kind: AlertKind, subject: string, title: string, facts: array<string, mixed>, url: string|null}> */
    protected function takingOff(CarbonImmutable $now): array
    {
        $views = $this->tracking->itemsViewedSince((new Article)->getMorphClass(), $now->subHour(), self::TAKE_OFF_VIEWS, 3);

        if ($views === []) {
            return [];
        }

        $articles = $this->articles->liveByIds(array_keys($views));
        $list = [];

        foreach ($views as $id => $count) {
            if (($article = $articles->get($id)) === null) {
                continue;
            }

            $list[] = [
                'kind' => AlertKind::TakingOff,
                'subject' => (string) $id,
                'title' => "\"{$article->title}\" has {$count} views in the last hour.",
                'facts' => [
                    'article' => $article->title,
                    'published' => $article->published_at?->format('M j, H:i'),
                    'views_last_hour' => $count,
                ] + $this->trafficContext($now->subHour(), $now),
                'url' => $article->url(),
            ];
        }

        return $list;
    }

    /** @return list<array{kind: AlertKind, subject: string, title: string, facts: array<string, mixed>, url: string|null}> */
    protected function impressions(): array
    {
        $last = $this->searchConsole->lastDate();

        if ($last === null) {
            return [];
        }

        $last = CarbonImmutable::instance($last);
        $recent = $this->searchConsole->totals($last->subDays(6), $last);
        $before = $this->searchConsole->totals($last->subDays(13), $last->subDays(7));

        if ($before['impressions'] < self::IMPRESSIONS_MIN || $recent['impressions'] > $before['impressions'] * (1 - self::IMPRESSIONS_DROP)) {
            return [];
        }

        $pages = fn (CarbonImmutable $from, CarbonImmutable $to): array => $this->searchConsole->pages($from, $to, 5)
            ->map(static fn ($p): array => ['page' => $p->path, 'clicks' => (int) $p->clicks, 'impressions' => (int) $p->impressions])->values()->all();
        $drop = (int) round((1 - $recent['impressions'] / $before['impressions']) * 100);

        return [[
            'kind' => AlertKind::ImpressionsDown,
            'subject' => $last->toDateString(),
            'title' => 'Google impressions fell '.$drop.'% in the last 7 days ('.number_format($recent['impressions']).' against '.number_format($before['impressions']).').',
            'facts' => [
                'last_7_days' => $recent,
                'the_7_days_before' => $before,
                'top_pages_last_7_days' => $pages($last->subDays(6), $last),
                'top_pages_the_7_days_before' => $pages($last->subDays(13), $last->subDays(7)),
                'articles_published_last_7_days' => $this->articles->countPublishedBetween($last->subDays(6)->startOfDay(), $last->endOfDay()),
            ],
            'url' => null,
        ]];
    }

    /** @return list<array{kind: AlertKind, subject: string, title: string, facts: array<string, mixed>, url: string|null}> */
    protected function factCheck(CarbonImmutable $now): array
    {
        $stories = $this->stories->plannedOn($now);
        $held = $stories->filter(static fn (Story $s): bool => $s->status === StoryStatus::Held);
        $written = $held->count() + $stories->filter(static fn (Story $s): bool => $s->status === StoryStatus::Done)->count();

        if ($held->count() < self::HELD_MIN || $held->count() < $written * self::HELD_SHARE) {
            return [];
        }

        return [[
            'kind' => AlertKind::FactCheckSpike,
            'subject' => $now->toDateString(),
            'title' => "{$held->count()} of today's {$written} AI articles were held back by the fact check.",
            'facts' => [
                'held' => $held->count(),
                'written' => $written,
                'held_articles' => $held->take(6)->map(static fn (Story $s): array => [
                    'title' => $s->title,
                    'lane' => $s->lane,
                    'problems' => Str::limit((string) $s->error, 300),
                ])->values()->all(),
            ],
            'url' => null,
        ]];
    }

    /**
     * The numbers around an alert: where the visits came from, countries, the most read and the newly published articles.
     *
     * @return array<string, mixed>
     */
    protected function trafficContext(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $views = $this->tracking->itemsViewedSince((new Article)->getMorphClass(), $from, 1, 5);
        $articles = $views === [] ? collect() : $this->articles->liveByIds(array_keys($views));

        return [
            'sources' => $this->tracking->visitsByBetween('source_type', $from, $to, 6),
            'referrers' => $this->tracking->visitsByBetween('referrer_host', $from, $to, 6),
            'countries' => $this->tracking->visitsByBetween('country_name', $from, $to, 5),
            'most_read' => collect($views)->map(static fn (int $v, int $id): ?array => ($a = $articles->get($id)) !== null ? ['title' => $a->title, 'views' => $v] : null)->filter()->values()->all(),
            'published_today' => $this->articles->countPublishedBetween($to->startOfDay(), $to),
        ];
    }

    /**
     * The AI's likely reason, from the numbers only.
     *
     * @param  array{kind: AlertKind, title: string, facts: array<string, mixed>}  $found
     * @return array{0: string|null, 1: string|null}
     */
    protected function reason(array $found): array
    {
        try {
            $result = $this->ai->json(
                'alert',
                'You are the analyst of '.(tenant('name') ?? 'a news site').'. You explain unusual numbers to the owner in plain words. '
                .'Use ONLY the numbers given; never invent events or numbers. When the numbers do not show a cause, say so.',
                "Alert: {$found['title']}\n\nThe numbers around it (JSON):\n"
                .json_encode($found['facts'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)."\n\n"
                .'In one or two short sentences, give the most likely reason that these numbers show (for example one source or article that explains most of it), and what the owner could do if it is useful. '
                .'Return JSON: {"reason": "..."}.',
                300,
            );
            $reason = Str::limit(trim(strip_tags((string) ($result->data['reason'] ?? ''))), 600, '');

            return $reason !== '' ? [$reason, $result->modelKey()] : [null, null];
        } catch (Throwable) {
            return [null, null];
        }
    }

    protected function send(Alert $alert): bool
    {
        if (! $this->telegram->wants('unusual')) {
            return false;
        }

        $path = $alert->url;
        $text = ($alert->kind->isGood() ? '📈' : '📉').' <b>'.e((string) (tenant('name') ?? '')).'</b>: '.e($alert->title)
            .($alert->reason !== null ? "\n<i>".e($alert->reason).'</i>' : '')
            .($path !== null ? "\n".e((string) tenant()?->url($path)) : '');

        if ($this->telegram->send($text) === null) {
            return false;
        }

        $this->alerts->update($alert, ['sent_at' => now()]);

        return true;
    }
}
