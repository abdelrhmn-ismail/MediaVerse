<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Modules\Sites\Services\SiteSettingsService;

/**
 * The site's robots.txt. A site that is not live, or whose SEO settings turn indexing off,
 * blocks every crawler; a live site allows everything except search results and
 * internal endpoints, and lists its sitemaps.
 */
class RobotsService
{
    public function __construct(protected SiteSettingsService $settings)
    {
    }

    public function content(): string
    {
        if (! $this->indexable()) {
            return "User-agent: *\nDisallow: /\n";
        }

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /search',
            'Disallow: /_mv/',
            '',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        if ($this->settings->get('seo.news_sitemap', true)) {
            $lines[] = 'Sitemap: '.url('/news-sitemap.xml');
        }

        return implode("\n", $lines)."\n";
    }

    protected function indexable(): bool
    {
        return (bool) tenant()?->isActive() && (bool) $this->settings->get('seo.index', true);
    }
}
