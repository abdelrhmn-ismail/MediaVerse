<?php

declare(strict_types=1);

namespace Modules\Analytics\Repositories\Contracts;

use Carbon\CarbonInterface;
use Modules\Analytics\Models\Event;
use Modules\Analytics\Models\PageView;
use Modules\Analytics\Models\Visit;
use Modules\Analytics\Models\Visitor;

/**
 * Writes raw analytics data (visitors, visits, page views, events, bot hits) in the site database.
 */
interface TrackingRepositoryInterface
{
    public function findVisitorByHash(string $hash): ?Visitor;

    public function createVisitor(array $attributes): Visitor;

    public function updateVisitor(Visitor $visitor, array $attributes): void;

    /** The visitor's visit still active since $since (last activity after it). */
    public function findActiveVisit(Visitor $visitor, CarbonInterface $since): ?Visit;

    public function createVisit(array $attributes): Visit;

    public function updateVisit(Visit $visit, array $attributes): void;

    public function createPageView(array $attributes): PageView;

    public function findPageViewByUuid(string $uuid): ?PageView;

    public function updatePageView(PageView $pageView, array $attributes): void;

    public function createBotHit(array $attributes): void;

    /** A search or a goal (analytics_events). */
    public function createEvent(array $attributes): Event;

    /** The last page the visit viewed (the page a form was sent from). */
    public function latestPageViewOfVisit(Visit $visit): ?PageView;

    /** Delete raw rows older than $before. Returns the number of deleted visits. */
    public function pruneBefore(CarbonInterface $before): int;
}
