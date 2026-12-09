<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Illuminate\Support\Facades\Http;
use SimpleXMLElement;
use Throwable;

/**
 * Google Trends "Trending now" (free RSS, no key): what people in a country search for right now,
 * with the search volume and the news articles behind each search.
 */
class TrendsService
{
    public const URL = 'https://trends.google.com/trending/rss';

    private const NS = 'https://trends.google.com/trending/rss';

    /**
     * @return list<array{term: string, volume: int, time: int, news: list<array{title: string, url: string, site: string}>}>
     */
    public function trending(string $country): array
    {
        try {
            $response = Http::withHeaders(['User-Agent' => PageReader::USER_AGENT])
                ->connectTimeout(10)->timeout(20)
                ->get(self::URL, ['geo' => strtoupper($country)]);
        } catch (Throwable) {
            return [];
        }

        return $response->successful() ? $this->parse($response->body()) : [];
    }

    /**
     * @return list<array{term: string, volume: int, time: int, news: list<array{title: string, url: string, site: string}>}>
     */
    public function parse(string $xml): array
    {
        try {
            $previous = libxml_use_internal_errors(true);
            $feed = new SimpleXMLElement($xml, LIBXML_NOCDATA);
            libxml_use_internal_errors($previous);
        } catch (Throwable) {
            return [];
        }

        $trends = [];

        foreach ($feed->channel->item ?? [] as $item) {
            $term = trim((string) $item->title);

            if ($term === '') {
                continue;
            }

            $ht = $item->children(self::NS);
            $news = [];

            foreach ($ht->news_item ?? [] as $newsItem) {
                $url = trim((string) $newsItem->news_item_url);

                if ($url !== '') {
                    $news[] = [
                        'title' => html_entity_decode(trim((string) $newsItem->news_item_title), ENT_QUOTES | ENT_HTML5),
                        'url' => $url,
                        'site' => trim((string) $newsItem->news_item_source),
                    ];
                }
            }

            $trends[] = [
                'term' => $term,
                // "200+", "2K+", "1M+" → 200, 2000, 1000000
                'volume' => self::volume((string) $ht->approx_traffic),
                'time' => (int) strtotime((string) $item->pubDate),
                'news' => $news,
            ];
        }

        return $trends;
    }

    public static function volume(string $traffic): int
    {
        if (! preg_match('/([\d.,]+)\s*([KM]?)/i', $traffic, $m)) {
            return 0;
        }

        $number = (float) str_replace(',', '', $m[1]);

        return (int) match (strtoupper($m[2])) {
            'K' => $number * 1000,
            'M' => $number * 1000000,
            default => $number,
        };
    }
}
