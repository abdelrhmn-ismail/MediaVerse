<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use App\Models\Tenant;
use Modules\Authors\Models\Author;
use Modules\Authors\Repositories\Contracts\AuthorRepositoryInterface;
use Modules\Authors\Services\AuthorService;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\ReviewMode;
use Modules\Sites\Services\SiteSettingsService;

/**
 * The current site's newsroom settings (Settings › Newsroom) and its desk author.
 */
class NewsroomService
{
    /** Most articles a day the owner allows per site. */
    public const MAX_PER_DAY = 50;

    /** Slug of the author the AI writes as ("{Site} Desk"). */
    public const DESK_SLUG = 'desk';

    public function __construct(
        protected SiteSettingsService $settings,
        protected AuthorRepositoryInterface $authors,
        protected AuthorService $authorService,
    ) {
    }

    /** On for this site and not paused for all sites (Integrations › AI providers › Pause). */
    public function isEnabled(): bool
    {
        return ! self::pausedEverywhere() && (bool) $this->settings->get('newsroom.enabled', false);
    }

    /** The kill switch for every site at once. */
    public static function pausedEverywhere(): bool
    {
        return (bool) config('newsroom.paused', false);
    }

    /** The kill switch of this site (Control room). */
    public function setEnabled(bool $enabled): void
    {
        $this->settings->save(['newsroom' => array_merge((array) $this->settings->get('newsroom', []), ['enabled' => $enabled])]);
    }

    public function mode(): ReviewMode
    {
        return ReviewMode::tryFrom((string) $this->settings->get('newsroom.mode')) ?? ReviewMode::Review;
    }

    /** @return array{min: int, max: int} articles a day */
    public function dailyRange(): array
    {
        $min = max(1, min(self::MAX_PER_DAY, (int) $this->settings->get('newsroom.daily_min', 20)));
        $max = max($min, min(self::MAX_PER_DAY, (int) $this->settings->get('newsroom.daily_max', 30)));

        return ['min' => $min, 'max' => $max];
    }

    /** @return array{min: int, max: int} words, kept between ArticleType::FLOOR and CEILING */
    public function length(ArticleType $type): array
    {
        $default = $type->defaultLength();
        $min = (int) $this->settings->get("newsroom.lengths.{$type->value}.min", $default['min']);
        $max = (int) $this->settings->get("newsroom.lengths.{$type->value}.max", $default['max']);

        $min = max(ArticleType::FLOOR, min(ArticleType::CEILING, $min));
        $max = max($min, min(ArticleType::CEILING, $max));

        return ['min' => $min, 'max' => $max];
    }

    /** @return array{from: string, until: string} "HH:MM" in the app's time zone */
    public function publishingHours(): array
    {
        return [
            'from' => (string) $this->settings->get('newsroom.publish_from', '07:00'),
            'until' => (string) $this->settings->get('newsroom.publish_until', '22:00'),
        ];
    }

    /** The writer picks the best of 5 scored headlines (one small AI call per article). */
    public function headlineOptions(): bool
    {
        return (bool) $this->settings->get('newsroom.headline_options', true);
    }

    /** Old articles are refreshed on their own (Settings › Newsroom › Autopilot). */
    public function refreshEnabled(): bool
    {
        return (bool) $this->settings->get('newsroom.refresh.enabled', false);
    }

    /** Most refreshes written a day (each is about one article's worth of AI). */
    public function refreshesPerDay(): int
    {
        return max(0, min(20, (int) $this->settings->get('newsroom.refresh.per_day', 3)));
    }

    /** New articles and sections from the site's Google searches (Settings › Newsroom › Autopilot). */
    public function searchEnabled(): bool
    {
        return (bool) $this->settings->get('newsroom.search.enabled', false);
    }

    public function searchArticlesPerDay(): int
    {
        return max(0, min(10, (int) $this->settings->get('newsroom.search.articles_per_day', 2)));
    }

    public function searchSectionsPerDay(): int
    {
        return max(0, min(10, (int) $this->settings->get('newsroom.search.sections_per_day', 2)));
    }

    /** New newsroom articles get a headline test on their own (Settings › Newsroom › Autopilot). */
    public function seoFixEnabled(): bool
    {
        return (bool) $this->settings->get('newsroom.seo_fix.enabled', false);
    }

    public function seoFixesPerDay(): int
    {
        return max(0, (int) $this->settings->get('newsroom.seo_fix.per_day', 10));
    }

    public function alertsEnabled(): bool
    {
        return (bool) $this->settings->get('newsroom.alerts.enabled', false);
    }

    public function briefEnabled(): bool
    {
        return (bool) $this->settings->get('newsroom.brief.enabled', false);
    }

    public function headlineTestsEnabled(): bool
    {
        return (bool) $this->settings->get('newsroom.headline_tests.enabled', false);
    }

    /** Days a test runs (an even number, so both headlines get the same number of days). */
    public function headlineTestDays(): int
    {
        $days = max(2, min(14, (int) $this->settings->get('newsroom.headline_tests.days', 6)));

        return $days % 2 === 0 ? $days : $days + 1;
    }

    public function headlineTestsAtOnce(): int
    {
        return max(0, min(20, (int) $this->settings->get('newsroom.headline_tests.at_once', 5)));
    }

    public function styleGuide(): string
    {
        return trim((string) $this->settings->get('newsroom.style_guide', ''));
    }

    /** @return list<string> */
    public function bannedTopics(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', (string) $this->settings->get('newsroom.banned_topics', '')) ?: [])));
    }

    /** @return list<string> topics that never publish on their own (auto-publish by confidence) */
    public function sensitiveTopics(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', mb_strtolower((string) $this->settings->get('newsroom.sensitive_topics', ''))) ?: [])));
    }

    /** Approvals without changes a category and article type need before it publishes on its own. */
    public function trustAfter(): int
    {
        return max(1, min(20, (int) $this->settings->get('newsroom.trust_after', 5)));
    }

    public function region(): string
    {
        return strtoupper((string) $this->settings->get('newsroom.region', 'US')) ?: 'US';
    }

    /**
     * Countries whose Google Trends the radar reads: the main one first, then the extra ones
     * (Settings › Newsroom), at most five.
     *
     * @return list<string>
     */
    public function regions(): array
    {
        $more = preg_split('/[\s,]+/', strtoupper((string) $this->settings->get('newsroom.more_regions', ''))) ?: [];
        $more = array_filter($more, static fn (string $code): bool => (bool) preg_match('/^[A-Z]{2}$/', $code));

        return array_slice(array_values(array_unique([$this->region(), ...$more])), 0, 5);
    }

    /** Rising stories the fast lane may write a day (0 = fast lane off). They count in the daily maximum. */
    public function fastLanePerDay(): int
    {
        return max(0, min(10, (int) $this->settings->get('newsroom.fast_lane_per_day', 3)));
    }

    public function newCategoriesPerDay(): int
    {
        return max(0, min(5, (int) $this->settings->get('newsroom.new_categories_per_day', 2)));
    }

    /**
     * The openly labelled author the AI writes as, e.g. "Finance Desk". Created on first use.
     * No invented reporters: the bio says the articles are produced with AI and checked.
     */
    public function deskAuthor(): Author
    {
        $author = $this->authors->findBySlug(self::DESK_SLUG);

        if ($author !== null) {
            return $author;
        }

        /** @var Tenant|null $site */
        $site = tenant();
        $name = trim(($site?->name ?? 'News').' Desk');

        return $this->authorService->create([
            'name' => $name,
            'slug' => self::DESK_SLUG,
            'job_title' => 'Newsroom',
            'bio' => "Articles by {$name} are researched and drafted with AI tools from public sources, which are listed in every article, and checked before they are published.",
            'is_active' => true,
        ]);
    }
}
