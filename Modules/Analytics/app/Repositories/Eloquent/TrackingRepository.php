<?php

declare(strict_types=1);

namespace Modules\Analytics\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Modules\Analytics\Models\BotHit;
use Modules\Analytics\Models\Event;
use Modules\Analytics\Models\PageView;
use Modules\Analytics\Models\Visit;
use Modules\Analytics\Models\Visitor;
use Modules\Analytics\Repositories\Contracts\TrackingRepositoryInterface;

class TrackingRepository implements TrackingRepositoryInterface
{
    public function findVisitorByHash(string $hash): ?Visitor
    {
        return Visitor::query()->where('visitor_hash', $hash)->first();
    }

    public function createVisitor(array $attributes): Visitor
    {
        return Visitor::query()->create($attributes);
    }

    public function updateVisitor(Visitor $visitor, array $attributes): void
    {
        $visitor->fill($attributes)->save();
    }

    public function findActiveVisit(Visitor $visitor, CarbonInterface $since): ?Visit
    {
        return Visit::query()
            ->where('visitor_id', $visitor->id)
            ->where('last_activity_at', '>=', $since)
            ->latest('last_activity_at')
            ->first();
    }

    public function createVisit(array $attributes): Visit
    {
        return Visit::query()->create($attributes);
    }

    public function updateVisit(Visit $visit, array $attributes): void
    {
        $visit->fill($attributes)->save();
    }

    public function createPageView(array $attributes): PageView
    {
        return PageView::query()->create($attributes);
    }

    public function findPageViewByUuid(string $uuid): ?PageView
    {
        return PageView::query()->where('uuid', $uuid)->first();
    }

    public function updatePageView(PageView $pageView, array $attributes): void
    {
        $pageView->fill($attributes)->save();
    }

    public function createBotHit(array $attributes): void
    {
        BotHit::query()->create($attributes);
    }

    public function createEvent(array $attributes): Event
    {
        return Event::query()->create($attributes);
    }

    public function latestPageViewOfVisit(Visit $visit): ?PageView
    {
        return PageView::query()->where('visit_id', $visit->id)->latest('viewed_at')->latest('id')->first();
    }

    public function pruneBefore(CarbonInterface $before): int
    {
        BotHit::query()->where('hit_at', '<', $before)->delete();
        Event::query()->where('occurred_at', '<', $before)->delete();
        PageView::query()->where('viewed_at', '<', $before)->delete();
        $visits = Visit::query()->where('last_activity_at', '<', $before)->delete();
        Visitor::query()->where('last_seen_at', '<', $before)->whereDoesntHave('visits')->delete();

        return $visits;
    }

    public function listPageViews(CarbonInterface $from, CarbonInterface $to, string $categoryType, ?int $categoryId): int
    {
        return PageView::query()
            ->whereBetween('viewed_at', [$from, $to])
            ->where(fn ($q) => $q->where('page_type', 'home')
                ->when($categoryId !== null, fn ($q) => $q->orWhere(fn ($q) => $q->where('viewable_type', $categoryType)->where('viewable_id', $categoryId))))
            ->count();
    }

    public function viewsFromListPages(string $viewableType, int $viewableId, CarbonInterface $from, CarbonInterface $to): int
    {
        $lists = implode(',', array_fill(0, count(self::LIST_PAGES), '?'));

        return PageView::query()
            ->from('analytics_page_views as pv')
            ->where('pv.viewable_type', $viewableType)
            ->where('pv.viewable_id', $viewableId)
            ->whereBetween('pv.viewed_at', [$from, $to])
            ->whereRaw(
                "(select prev.page_type from analytics_page_views prev where prev.visit_id = pv.visit_id and (prev.viewed_at < pv.viewed_at or (prev.viewed_at = pv.viewed_at and prev.id < pv.id)) order by prev.viewed_at desc, prev.id desc limit 1) in ({$lists})",
                self::LIST_PAGES,
            )
            ->count();
    }

    public function itemsViewedSince(string $viewableType, CarbonInterface $since, int $min, int $limit): array
    {
        return PageView::query()
            ->where('viewable_type', $viewableType)
            ->where('viewed_at', '>=', $since)
            ->selectRaw('viewable_id, COUNT(*) views')
            ->groupBy('viewable_id')
            ->havingRaw('COUNT(*) >= ?', [$min])
            ->orderByDesc('views')
            ->limit($limit)
            ->pluck('views', 'viewable_id')
            ->mapWithKeys(static fn ($views, $id): array => [(int) $id => (int) $views])
            ->all();
    }

    public function visitsBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        return Visit::query()->where('started_at', '>=', $from)->where('started_at', '<', $to)->count();
    }

    public function visitsByBetween(string $column, CarbonInterface $from, CarbonInterface $to, int $limit): array
    {
        if (! in_array($column, ['referrer_host', 'source_type', 'country_name'], true)) {
            throw new \InvalidArgumentException("Visits cannot be grouped by {$column}.");
        }

        return Visit::query()
            ->where('started_at', '>=', $from)
            ->where('started_at', '<', $to)
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->selectRaw("{$column} value, COUNT(*) visits")
            ->groupBy($column)
            ->orderByDesc('visits')
            ->limit($limit)
            ->pluck('visits', 'value')
            ->mapWithKeys(static fn ($visits, $value): array => [(string) $value => (int) $visits])
            ->all();
    }

    public function referrersSeenBefore(array $hosts, CarbonInterface $before): array
    {
        if ($hosts === []) {
            return [];
        }

        return Visit::query()
            ->whereIn('referrer_host', $hosts)
            ->where('started_at', '<', $before)
            ->distinct()
            ->pluck('referrer_host')
            ->map(static fn ($host): string => (string) $host)
            ->all();
    }
}
