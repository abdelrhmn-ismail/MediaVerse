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
}
