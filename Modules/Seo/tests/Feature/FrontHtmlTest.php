<?php

declare(strict_types=1);

use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 12: the HTML of every theme's main pages is clean for search engines. */
function frontDom(string $html): DOMXPath
{
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML($html);
    libxml_clear_errors();

    return new DOMXPath($dom);
}

dataset('themes', [
    'finance' => ['finance', SiteNiche::Business],
    'gaming' => ['gaming', SiteNiche::Gaming],
    'news' => ['news', SiteNiche::GeneralNews],
]);

it('sends clean SEO markup on the main pages', function (string $theme, SiteNiche $niche) {
    $this->withoutVite();
    $site = $this->createSite($theme, ['niche' => $niche, 'theme' => $theme]);

    tenancy()->initialize($site);
    $category = Category::whereNull('parent_id')->firstOrFail();
    app(SiteSettingsService::class)->save(['branding' => ['logo' => "sites/{$theme}/branding/logo.png"]]);
    $article = app(ArticleService::class)->create([
        'title' => 'Markets close higher after a quiet week',
        'excerpt' => 'Stocks ended the week higher as investors looked ahead to next month\'s rate decision.',
        'body' => '<p>Body.</p>',
        'category_id' => $category->id,
        'featured_image' => "sites/{$theme}/demo/cover.svg",
        'featured_image_alt' => 'A trading screen with rising prices',
        'status' => ArticleStatus::Published,
    ]);
    $paths = ['/', $category->url(), $article->url(), $article->author ? $article->author->url() : null];
    tenancy()->end();

    foreach (array_filter($paths) as $path) {
        $path = parse_url($path, PHP_URL_PATH) ?: '/';
        $x = frontDom($this->get("http://{$theme}.mediaverse.localhost{$path}")->assertOk()->getContent());

        expect($x->query('//h1')->length)->toBe(1, "{$theme} {$path}: one h1")
            ->and($x->query('//meta[@name="description"][string-length(@content) > 40]')->length)->toBe(1, "{$theme} {$path}: description")
            ->and($x->query('//link[@rel="canonical"]')->length)->toBe(1, "{$theme} {$path}: canonical")
            ->and($x->query('//img[not(@alt) or not(@width) or not(@height)]')->length)->toBe(0, "{$theme} {$path}: img attributes");

        foreach ($x->query('//meta[@property="og:image" or @name="twitter:image"]/@content') as $image) {
            expect($image->value)->not->toEndWith('.svg', "{$theme} {$path}: no SVG share image");
        }

        $images = $x->query('//img');
        if ($images->length > 0) {
            expect($x->query('//img[@loading="eager"]')->length)->toBeGreaterThan(0, "{$theme} {$path}: an eager main image")
                ->and($x->query('//img[@loading="eager"][@fetchpriority="high"]')->length)->toBeGreaterThan(0, "{$theme} {$path}: main image fetched first");
        }
    }

    $home = $this->get("http://{$theme}.mediaverse.localhost/")->getContent();
    expect($home)->toContain('property="og:image" content="http://'.$theme.'.mediaverse.localhost/storage/sites/'.$theme.'/branding/logo.png"');
})->with('themes');
