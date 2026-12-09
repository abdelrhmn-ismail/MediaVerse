<?php

declare(strict_types=1);

namespace Modules\Newsroom\Support;

/**
 * Keeps only the simple article HTML the themes style (sub-headings, paragraphs, lists, tables,
 * quotes, links) and drops every attribute except a link's address: outside http(s) links get
 * rel="nofollow", links to the site's own articles (only the paths given) stay plain.
 */
final class HtmlCleaner
{
    public const TAGS = ['h2', 'h3', 'p', 'ul', 'ol', 'li', 'strong', 'em', 'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'a', 'br'];

    /**
     * @param  list<string>  $internalPaths  paths of the site's own articles the text may link to ("/markets/fed-holds-rates")
     */
    public static function clean(string $html, array $internalPaths = []): string
    {
        // The page title is the only h1; deeper headings become h3.
        $html = (string) preg_replace(['/<(\/?)h1\b/i', '/<(\/?)h[4-6]\b/i', '/<(\/?)b\b/i', '/<(\/?)i\b/i'], ['<$1h2', '<$1h3', '<$1strong', '<$1em'], $html);
        $html = (string) preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html);
        // Note markers the writer sometimes leaves: "(source 2)", "(sources 1 and 3)", "[1]", "[1, 2]".
        $html = (string) preg_replace(['/\s*\((?:source|sources)\s+\d+(?:\s*(?:,|and|&)\s*\d+)*\)/i', '/\s*\[\d{1,2}(?:\s*,\s*\d{1,2})*\]/'], '', $html);
        $html = strip_tags($html, array_map(static fn (string $tag): string => "<{$tag}>", self::TAGS));

        $plain = implode('|', array_diff(self::TAGS, ['a']));
        $html = (string) preg_replace('/<('.$plain.')\b[^>]*>/i', '<$1>', $html);

        $html = (string) preg_replace_callback('/<a\b[^>]*>/i', static function (array $match) use ($internalPaths): string {
            preg_match('/href\s*=\s*["\']([^"\']+)["\']/i', $match[0], $href);
            $url = $href[1] ?? '';

            if (str_starts_with($url, '/') && in_array(rtrim($url, '/'), $internalPaths, true)) {
                return '<a href="'.htmlspecialchars(rtrim($url, '/'), ENT_QUOTES).'">';
            }

            return preg_match('#^https?://#i', $url)
                ? '<a href="'.htmlspecialchars($url, ENT_QUOTES).'" rel="nofollow noopener" target="_blank">'
                : '<a>';
        }, $html);

        return trim((string) preg_replace('/<a>(.*?)<\/a>/is', '$1', $html));
    }

    public static function words(string $html): int
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags($html)));

        return $text === '' ? 0 : count(preg_split('/\s+/u', $text) ?: []);
    }
}
