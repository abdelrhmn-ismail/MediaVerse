<?php

declare(strict_types=1);

namespace Modules\Sites\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Modules\Sites\Repositories\Contracts\SiteSettingRepositoryInterface;

/**
 * The current site's settings, grouped: branding, contact, social, seo, schema, verification, privacy,
 * robots, indexing, indexnow, layout, code, comments, markets.
 * Read with dot notation: get('seo.title_template').
 *
 * Cached per site (the cache key prefix is already per site, see CachePrefixBootstrapper).
 */
class SiteSettingsService
{
    public const GROUPS = ['branding', 'contact', 'social', 'seo', 'schema', 'verification', 'privacy', 'robots', 'indexing', 'indexnow', 'layout', 'code', 'comments', 'markets'];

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
     */
    public function save(array $data): void
    {
        $this->settings->saveGroups(Arr::only($data, self::GROUPS));

        Cache::forget(self::CACHE_KEY);
    }
}
