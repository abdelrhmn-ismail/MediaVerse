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

    /** Page types that list articles (a click from one of them reached an article through its headline). */
    public const LIST_PAGES = ['home', 'category', 'tag', 'topic'];

    /** Views of the home page and of one category page (where an article's headline is shown) in the period. */
    public function listPageViews(CarbonInterface $from, CarbonInterface $to, string $categoryType, ?int $categoryId): int;

    /** Views of one item (an article) whose previous page in the same visit was a list page (LIST_PAGES). */
    public function viewsFromListPages(string $viewableType, int $viewableId, CarbonInterface $from, CarbonInterface $to): int;

    /**
     * Items of one type with at least $min page views since then, most viewed first.
     *
     * @return array<int, int> id => views
     */
    public function itemsViewedSince(string $viewableType, CarbonInterface $since, int $min, int $limit): array;

    /** Visits that started between two times (raw data, so it works for today's hours). */
    public function visitsBetween(CarbonInterface $from, CarbonInterface $to): int;

    /**
     * Visits between two times grouped by one visit column (referrer_host, source_type, country_name), most first.
     *
     * @return array<string, int> value => visits
     */
    public function visitsByBetween(string $column, CarbonInterface $from, CarbonInterface $to, int $limit): array;

    /**
     * Of these referring sites, the ones that sent a visit before $before.
     *
     * @param  list<string>  $hosts
     * @return list<string>
     */
    public function referrersSeenBefore(array $hosts, CarbonInterface $before): array;
}
