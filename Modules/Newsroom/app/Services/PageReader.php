<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Reads a public web page and keeps its main text (the paragraphs of the article), so the AI
 * gets short source material instead of whole pages.
 */
class PageReader
{
    public const MAX_CHARS = 5000;

    public const USER_AGENT = 'Mozilla/5.0 (compatible; MediaVerseNewsroom/1.0)';

    /**
     * @return array{url: string, title: string, site: string, text: string}|null null when the page
     *                                                                             cannot be read or has no article text
     */
    public function read(string $url): ?array
    {
        if (! $this->isPublicUrl($url)) {
            return null;
        }

        try {
            $response = Http::withHeaders(['User-Agent' => self::USER_AGENT, 'Accept' => 'text/html'])
                ->connectTimeout(10)->timeout(20)
                ->get($url);
        } catch (Throwable) {
            return null;
        }

        if (! $response->successful() || ! str_contains(strtolower($response->header('Content-Type')), 'html')) {
            return null;
        }

        [$title, $text] = $this->extract($response->body());

        if (mb_strlen($text) < 300) {
            return null;
        }

        return [
            'url' => $url,
            'title' => $title,
            'site' => (string) preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST)),
            'text' => mb_substr($text, 0, self::MAX_CHARS),
        ];
    }

    /**
     * Only http(s) addresses on the public internet (no private or local addresses).
     */
    public function isPublicUrl(string $url): bool
    {
        $parts = parse_url($url);
        $host = $parts['host'] ?? '';

        if (! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || $host === '' || $host === 'localhost' || str_ends_with($host, '.localhost')) {
            return false;
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        if ($ips === []) {
            return false;
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }

    /** @return array{0: string, 1: string} title and main text */
    protected function extract(string $html): array
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);
        $title = trim((string) ($xpath->query('//meta[@property="og:title"]/@content')->item(0)?->nodeValue
            ?? $xpath->query('//title')->item(0)?->textContent ?? ''));

        foreach (['//script', '//style', '//nav', '//header', '//footer', '//aside', '//form', '//noscript', '//figure'] as $query) {
            foreach (iterator_to_array($xpath->query($query)) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        $scope = $xpath->query('//article')->length > 0 ? '//article//p | //article//li' : '//body//p';
        $paragraphs = [];

        foreach ($xpath->query($scope) as $node) {
            $text = trim((string) preg_replace('/\s+/u', ' ', $node->textContent));

            if (mb_strlen($text) >= 40 && ! in_array($text, $paragraphs, true)) {
                $paragraphs[] = $text;
            }
        }

        return [mb_substr($title, 0, 200), implode("\n", $paragraphs)];
    }
}
