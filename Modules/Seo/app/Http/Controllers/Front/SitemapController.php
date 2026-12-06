<?php

declare(strict_types=1);

namespace Modules\Seo\Http\Controllers\Front;

use Illuminate\Http\Response;
use Modules\Seo\Services\SitemapService;

/** sitemap.xml, its files and the Google News sitemap. */
class SitemapController
{
    public function __construct(protected SitemapService $sitemaps)
    {
    }

    public function index(): Response
    {
        return $this->xml($this->sitemaps->index());
    }

    public function main(): Response
    {
        return $this->xml($this->sitemaps->main());
    }

    public function articles(int $page): Response
    {
        return $this->xml($this->sitemaps->articles($page));
    }

    public function news(): Response
    {
        return $this->xml($this->sitemaps->news());
    }

    protected function xml(?string $content): Response
    {
        abort_if($content === null, 404);

        return response($content, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
