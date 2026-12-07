<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Modules\Sites\Services\SiteSettingsService;

/**
 * The site's robots.txt. A site that is not live, or whose SEO settings turn indexing off,
 * blocks every crawler; a live site allows everything except search results and
 * internal endpoints, then adds the "robots.txt & crawlers" settings (AI crawlers blocked,
 * extra rules) and lists its sitemaps.
 */
class RobotsService
{
    public function __construct(protected SiteSettingsService $settings)
    {
    }

    public function content(): string
    {
        return $this->build((array) $this->settings->get('robots', []));
    }

    /**
     * robots.txt for the given "robots" settings (the settings page previews unsaved changes with it).
     *
     * @param  array{block_ai_crawlers?: bool, extra_rules?: ?string}  $robots
     */
    public function build(array $robots): string
    {
        if (! $this->indexable()) {
            return "User-agent: *\nDisallow: /\n";
        }

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /search',
            'Disallow: /_mv/',
        ];

        if (! empty($robots['block_ai_crawlers'])) {
            $lines[] = '';
            $lines[] = '# AI crawlers (training and AI answers)';

            foreach ($this->aiCrawlers() as $bot) {
                $lines[] = 'User-agent: '.$bot;
            }

            $lines[] = 'Disallow: /';
        }

        $extra = $this->extraRules($robots['extra_rules'] ?? null);

        if ($extra !== '') {
            $lines[] = '';
            $lines[] = '# Custom rules';
            $lines[] = $extra;
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.$this->absolute('/sitemap.xml');

        if ($this->settings->get('seo.news_sitemap', true)) {
            $lines[] = 'Sitemap: '.$this->absolute('/news-sitemap.xml');
        }

        return implode("\n", $lines)."\n";
    }

    /** @return list<string> */
    public function aiCrawlers(): array
    {
        return array_values((array) config('seo.ai_crawlers', []));
    }

    protected function extraRules(?string $rules): string
    {
        $rules = str_replace(["\r\n", "\r"], "\n", (string) $rules);
        $lines = array_map('rtrim', explode("\n", $rules));

        return trim(implode("\n", $lines));
    }

    /** On the site itself url() is right; in the admin (preview) it would be the admin domain. */
    protected function absolute(string $path): string
    {
        $inAdmin = in_array(request()->getHost(), (array) config('tenancy.central_domains', []), true);

        return $inAdmin ? (tenant()?->url($path) ?? url($path)) : url($path);
    }

    protected function indexable(): bool
    {
        return (bool) tenant()?->isActive() && (bool) $this->settings->get('seo.index', true);
    }
}
