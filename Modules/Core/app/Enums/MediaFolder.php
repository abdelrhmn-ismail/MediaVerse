<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

use InvalidArgumentException;

/**
 * The only folders site media may be saved in (Modules\Core\Support\SiteMedia), so no upload
 * lands in a random folder. On the media disk a file goes to "{site}/{folder}/...":
 *
 *   finance/articles/2026/12/btc-tops-100k-a1b2c3.webp
 *   finance/branding/finance-logo-d4e5f6.webp
 *   platform/...                      (central files that belong to no site)
 *
 * Articles and the library are split by year/month so no folder grows huge.
 */
enum MediaFolder: string
{
    /** Featured images and images inside the article text. */
    case Articles = 'articles';

    /** Logos, favicon. */
    case Branding = 'branding';

    /** Author photos. */
    case Authors = 'authors';

    /** Images inside static pages. */
    case Pages = 'pages';

    /** Files uploaded straight into the media library (images, videos). */
    case Library = 'library';

    /** Category images. */
    case Categories = 'categories';

    /** Share images (Open Graph / X) of any item and the site's default share image. */
    case Seo = 'seo';

    /** Central files that belong to no site (and the platform health check). */
    case Platform = 'platform';

    /** "articles" → MediaFolder::Articles; anything not in the list is refused. */
    public static function fromName(self|string $folder): self
    {
        if ($folder instanceof self) {
            return $folder;
        }

        return self::tryFrom(trim($folder, '/'))
            ?? throw new InvalidArgumentException("\"{$folder}\" is not a media folder. Use one of: ".implode(', ', array_column(self::cases(), 'value')).'.');
    }

    /** Folders that get a /YYYY/MM sub-folder. */
    public function byMonth(): bool
    {
        return in_array($this, [self::Articles, self::Library], true);
    }
}
