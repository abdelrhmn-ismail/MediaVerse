<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use Illuminate\Support\Str;
use Modules\Analytics\Data\PageViewData;
use Modules\Analytics\Events\PageViewRecorded;
use Modules\Analytics\Models\PageView;
use Modules\Analytics\Models\Visit;
use Modules\Analytics\Models\Visitor;
use Modules\Analytics\Repositories\Contracts\TrackingRepositoryInterface;

/**
 * Records page views: bot filtering, visitor and visit (session) resolution,
 * traffic source, device and location. Runs with the site's tenancy initialized.
 */
class TrackingService
{
    public function __construct(
        protected TrackingRepositoryInterface $tracking,
        protected DeviceDetectionService $devices,
        protected GeoIpService $geo,
        protected TrafficSourceClassifier $sources,
    ) {
    }

    /**
     * Returns the page view, or null when the hit was a bot.
     */
    public function record(PageViewData $data): ?PageView
    {
        $device = $this->devices->detect($data->userAgent, $data->headers);

        if ($device['is_bot']) {
            $this->tracking->createBotHit([
                'bot_name' => $device['bot_name'],
                'bot_category' => $device['bot_category'],
                'path' => Str::limit($data->path, 500, ''),
                'hit_at' => $data->occurredAt,
            ]);

            return null;
        }

        $source = $this->sources->classify($data);
        $location = $this->geo->lookup($data->ip) ?? [];
        $now = $data->occurredAt;

        $visitor = $this->resolveVisitor($data, $source, $location);
        $visit = $this->resolveVisit($visitor, $data, $source, $device, $location);

        $pageView = $this->tracking->createPageView([
            'uuid' => $data->uuid,
            'visit_id' => $visit->id,
            'visitor_id' => $visitor->id,
            'path' => Str::limit($data->path, 500, ''),
            'page_type' => $data->pageType,
            'viewable_type' => $data->viewableType,
            'viewable_id' => $data->viewableId,
            'title' => $data->title !== null ? Str::limit($data->title, 255, '') : null,
            'viewed_at' => $now,
        ]);

        $this->tracking->updateVisitor($visitor, [
            'last_seen_at' => $now,
            'page_views_count' => (int) $visitor->page_views_count + 1,
        ]);

        PageViewRecorded::dispatch($data->pageType, $data->viewableType, $data->viewableId);

        return $pageView;
    }

    /**
     * Engagement sent by the browser beacon when the visitor leaves or hides the page.
     */
    public function recordEngagement(string $uuid, int $engagedSeconds, int $scrollDepth, ?int $screenWidth = null, ?int $screenHeight = null): bool
    {
        $pageView = $this->tracking->findPageViewByUuid($uuid);

        if ($pageView === null) {
            return false;
        }

        // Cap at 30 minutes per page so a forgotten tab does not skew averages.
        $engaged = max($pageView->engaged_seconds, min($engagedSeconds, 1800));
        $added = $engaged - $pageView->engaged_seconds;

        $this->tracking->updatePageView($pageView, [
            'engaged_seconds' => $engaged,
            'scroll_depth' => max($pageView->scroll_depth, min(max($scrollDepth, 0), 100)),
        ]);

        /** @var Visit $visit */
        $visit = $pageView->visit;
        $attributes = ['engaged_seconds' => $visit->engaged_seconds + $added];

        // Reading a single page for 10+ seconds is not a bounce.
        if ($engaged >= 10) {
            $attributes['is_bounce'] = false;
        }

        if ($screenWidth !== null && $visit->screen_width === null) {
            $attributes['screen_width'] = min($screenWidth, 65535);
            $attributes['screen_height'] = $screenHeight !== null ? min($screenHeight, 65535) : null;
        }

        $this->tracking->updateVisit($visit, $attributes);

        return true;
    }

    public function visitorHash(PageViewData $data): string
    {
        $key = (string) config('app.key');

        if (filled($data->visitorCookie)) {
            return hash('sha256', $key.'|cookie|'.$data->visitorCookie);
        }

        // No cookie: a hash that changes every day, so visitors cannot be followed across days.
        return hash('sha256', $key.'|'.$data->occurredAt->toDateString().'|'.$data->ip.'|'.$data->userAgent);
    }

    protected function resolveVisitor(PageViewData $data, array $source, array $location): Visitor
    {
        $hash = $this->visitorHash($data);

        return $this->tracking->findVisitorByHash($hash) ?? $this->tracking->createVisitor([
            'visitor_hash' => $hash,
            'first_seen_at' => $data->occurredAt,
            'last_seen_at' => $data->occurredAt,
            'first_source_type' => $source['source_type']->value,
            'first_referrer_host' => $source['referrer_host'],
            'country_code' => $location['country_code'] ?? null,
        ]);
    }

    protected function resolveVisit(Visitor $visitor, PageViewData $data, array $source, array $device, array $location): Visit
    {
        $timeout = (int) config('analytics.session_timeout_minutes', 30);
        $active = $this->tracking->findActiveVisit($visitor, $data->occurredAt->subMinutes($timeout));

        // A new campaign click, or a new day, starts a new visit.
        $newCampaign = $active !== null && $source['utm_campaign'] !== null && $source['utm_campaign'] !== $active->utm_campaign;
        $newDay = $active !== null && ! $active->last_activity_at->isSameDay($data->occurredAt);

        if ($active !== null && ! $newCampaign && ! $newDay) {
            $this->tracking->updateVisit($active, [
                'last_activity_at' => $data->occurredAt,
                'duration_seconds' => (int) $active->started_at->diffInSeconds($data->occurredAt, true),
                'page_views_count' => $active->page_views_count + 1,
                'is_bounce' => false,
                'exit_path' => Str::limit($data->path, 500, ''),
            ]);

            return $active;
        }

        $isNew = (int) $visitor->visits_count === 0;

        $visit = $this->tracking->createVisit(array_merge(
            collect($source)->except('is_internal')->map(fn ($v) => $v instanceof \BackedEnum ? $v->value : $v)->all(),
            collect($device)->except(['is_bot', 'bot_name', 'bot_category'])->all(),
            $location,
            [
                'visitor_id' => $visitor->id,
                'started_at' => $data->occurredAt,
                'last_activity_at' => $data->occurredAt,
                'page_views_count' => 1,
                'is_bounce' => true,
                'is_new_visitor' => $isNew,
                'landing_path' => Str::limit($data->path, 500, ''),
                'exit_path' => Str::limit($data->path, 500, ''),
                'language' => $data->language,
            ],
        ));

        $this->tracking->updateVisitor($visitor, ['visits_count' => (int) $visitor->visits_count + 1]);

        return $visit;
    }
}
