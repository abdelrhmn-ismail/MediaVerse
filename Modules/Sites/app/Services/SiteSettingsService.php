<?php

declare(strict_types=1);

namespace Modules\Sites\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Modules\Core\Support\ContentCache;
use Modules\Core\Support\SiteMedia;
use Modules\Sites\Repositories\Contracts\SiteSettingRepositoryInterface;

/**
 * The current site's settings, grouped: branding, contact, social, seo, schema, verification, privacy,
 * robots, indexing, indexnow, layout, code, comments, markets, analytics, newsroom, performance, distribution.
 * Read with dot notation: get('seo.title_template').
 *
 * Cached per site (the cache key prefix is already per site, see CachePrefixBootstrapper).
 */
class SiteSettingsService
{
    public const GROUPS = ['branding', 'contact', 'social', 'seo', 'schema', 'verification', 'privacy', 'robots', 'indexing', 'indexnow', 'layout', 'code', 'comments', 'markets', 'analytics', 'newsroom', 'performance', 'distribution'];

    protected const CACHE_KEY = 'site_settings';

    /** Values used when a setting has never been saved. */
    protected const DEFAULTS = [
        'seo' => [
            'title_template' => '%title% %separator% %site%',
            'separator' => '|',
            'index' => true,
            'follow' => true,
            'max_image_preview' => 'large',
        ],
        'schema' => [
            'organization_type' => 'NewsMediaOrganization',
        ],
        'privacy' => [
            'analytics_enabled' => true,
            'respect_dnt' => true,
        ],
        // robots.txt & crawlers (SEO tools).
        'robots' => [
            'block_ai_crawlers' => false,
            'extra_rules' => null,
        ],
        // Index rules and IndexNow (SEO tools › Indexing). The IndexNow key is in "indexnow".
        'indexing' => [
            'noindex_tags_below' => 3,
            'noindex_authors' => false,
            'noindex_paginated' => false,
            'indexnow_enabled' => false,
            'search_console_property' => null,
        ],
        // Footer texts (Settings › Header & footer).
        'layout' => [
            'copyright' => '© {year} {site}. All rights reserved.',
        ],
        // Comments under articles (Settings › General › Comments).
        'comments' => [
            'enabled' => true,
            'auto_approve' => false,
            'require_email' => true,
        ],
        // Market prices (Markets module, Settings › Markets): off until a site turns them on.
        'markets' => [
            'enabled' => false,
            'ticker' => true,
            'page' => true,
        ],
        // Weekly analytics email (Analytics module, Settings › Analytics). Empty list: every Super Admin and Editor.
        'analytics' => [
            'weekly_report' => true,
            'weekly_report_emails' => '',
        ],
        // Speed (Settings › General › Speed): whole pages kept for visitors who are not signed in (PageCacheService).
        'performance' => [
            'page_cache' => true,
            'page_cache_minutes' => 5,
        ],
        // AI newsroom (Newsroom module, Settings › Newsroom): off until a site turns it on.
        'newsroom' => [
            'enabled' => false,
            'mode' => 'review',
            'daily_min' => 20,
            'daily_max' => 30,
            'publish_from' => '07:00',
            'publish_until' => '22:00',
            'region' => 'US',
            'more_regions' => '',
            'fast_lane_per_day' => 3,
            'new_categories_per_day' => 2,
            'style_guide' => '',
            'banned_topics' => '',
            // Auto-publish by confidence: topics that always wait for a person, and approvals without changes a category and type need.
            'sensitive_topics' => 'death, died, killed, shooting, suicide, lawsuit, sued, fraud, arrested, charged, indicted, election, war, terror, scam, bankruptcy',
            'trust_after' => 5,
            'data_articles' => [],
            'event_feeds' => [],
            'headline_options' => true,
            'style_suggestions' => [],
            // Autopilot (phase 19): refreshes of old articles, off until a site turns them on.
            'refresh' => ['enabled' => false, 'per_day' => 3],
            // New articles and sections from the site's Google searches (Search Console), off until turned on.
            'search' => ['enabled' => false, 'articles_per_day' => 2, 'sections_per_day' => 2],
            // Headline tests: two headlines take turns, a day each; the one clicked more stays.
            'headline_tests' => ['enabled' => false, 'days' => 6, 'at_once' => 5],
            // Morning brief: yesterday's numbers in a short brief on the dashboard and Telegram.
            'brief' => ['enabled' => false],
            // Smart alerts about unusual numbers, each hour.
            'alerts' => ['enabled' => false],
            // The automatic SEO fixer: articles a day whose SEO problems the AI fixes.
            'seo_fix' => ['enabled' => false, 'per_day' => 10],
            'lengths' => [
                'news' => ['min' => 600, 'max' => 900],
                'analysis' => ['min' => 1000, 'max' => 1500],
                'explainer' => ['min' => 1200, 'max' => 1800],
                'guide' => ['min' => 1500, 'max' => 2500],
            ],
        ],
        // Social channels and web push (Distribution module, Settings › Distribution): all off until set up.
        // bluesky_password and facebook_token are stored encrypted (DistributionService).
        'distribution' => [
            'articles' => 'all',
            'template' => "{title}\n\n{excerpt}",
            'telegram_enabled' => false,
            'telegram_channel' => null,
            'bluesky_enabled' => false,
            'bluesky_handle' => null,
            'bluesky_password' => null,
            'facebook_enabled' => false,
            'facebook_page_id' => null,
            'facebook_token' => null,
            'push_enabled' => false,
        ],
    ];

    public function __construct(
        protected SiteSettingRepositoryInterface $settings,
    ) {
    }

    /** @return array<string, array> */
    public function all(): array
    {
        $saved = Cache::rememberForever(self::CACHE_KEY, fn () => $this->settings->all());

        return array_replace_recursive(self::DEFAULTS, $saved);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->all(), $key, $default);
    }

    /**
     * The footer copyright line, with {year} and {site} filled in.
     */
    public function copyright(string $siteName): string
    {
        $template = (string) ($this->get('layout.copyright') ?: self::DEFAULTS['layout']['copyright']);

        return strtr($template, ['{year}' => date('Y'), '{site}' => $siteName]);
    }

    /**
     * Save the known groups from a full settings array.
     * A replaced or removed logo, favicon or share image is deleted when nothing else uses it;
     * $releaseFiles = false keeps them (media:move-to-r2 only renames paths).
     */
    public function save(array $data, bool $releaseFiles = true): void
    {
        $groups = Arr::only($data, self::GROUPS);
        $filesBefore = $releaseFiles ? $this->mediaPaths(Arr::only($this->all(), array_keys($groups))) : [];

        $this->settings->saveGroups($groups);

        Cache::forget(self::CACHE_KEY);
        // Every page shows settings (logo, menus, footer, colours): cached pages are built again.
        ContentCache::flush();

        SiteMedia::release(...array_diff($filesBefore, $this->mediaPaths($groups)));
    }

    /**
     * The site's media files named in settings groups (logo, favicon, default share image, ...).
     *
     * @return list<string>
     */
    protected function mediaPaths(array $groups): array
    {
        return array_values(array_filter(Arr::dot($groups), fn (mixed $value): bool => is_string($value) && SiteMedia::ownsPath($value)));
    }
}
