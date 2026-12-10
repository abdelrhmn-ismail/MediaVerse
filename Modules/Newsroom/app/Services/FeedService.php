<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Enums\SourceType;
use Modules\Newsroom\Models\Source;
use Modules\Newsroom\Repositories\Contracts\SourceRepositoryInterface;
use SimpleXMLElement;
use Throwable;

/**
 * The site's news feeds (RSS) from trusted outlets: read together, and searched for articles about
 * a topic. A site starts with a few well-known feeds for its niche; the list is the site's own.
 */
class FeedService
{
    /** Words that say nothing about the subject of a topic. */
    protected const STOP_WORDS = ['the', 'and', 'for', 'this', 'that', 'these', 'those', 'with', 'what', 'why', 'how', 'who', 'when', 'where', 'which',
        'week', 'weeks', 'today', 'now', 'from', 'about', 'news', 'latest', 'into', 'over', 'after', 'before', 'than', 'then', 'them', 'they', 'their',
        'there', 'its', 'are', 'was', 'were', 'will', 'would', 'could', 'should', 'can', 'may', 'might', 'has', 'have', 'had', 'does', 'did', 'not',
        'all', 'any', 'more', 'most', 'some', 'out', 'you', 'your', 'our', 'means', 'mean', 'explained', 'guide'];

    /** Starting feeds per niche (public RSS feeds of well-known outlets). */
    public const DEFAULTS = [
        // Checked on Dec 9, 2026: the feed answers and its articles can be read without a browser.
        'business' => [
            'CNBC Top News' => 'https://www.cnbc.com/id/100003114/device/rss/rss.html',
            'CNBC Economy' => 'https://www.cnbc.com/id/20910258/device/rss/rss.html',
            'CNBC Finance' => 'https://www.cnbc.com/id/10000664/device/rss/rss.html',
            'CNBC Investing' => 'https://www.cnbc.com/id/15839069/device/rss/rss.html',
            'Fortune' => 'https://fortune.com/feed/fortune-feeds/?id=3230629',
            'Kiplinger' => 'https://www.kiplinger.com/feeds/all',
            'NerdWallet' => 'https://www.nerdwallet.com/blog/feed/',
            'Cointelegraph' => 'https://cointelegraph.com/rss',
            'Bitcoin Magazine' => 'https://bitcoinmagazine.com/.rss/full/',
        ],
        'gaming' => [
            'PC Gamer' => 'https://www.pcgamer.com/rss/',
            'Eurogamer' => 'https://www.eurogamer.net/feed',
            'Polygon' => 'https://www.polygon.com/rss/index.xml',
            'Rock Paper Shotgun' => 'https://www.rockpapershotgun.com/feed',
            'VG247' => 'https://www.vg247.com/feed',
        ],
        'news' => [
            'BBC News World' => 'https://feeds.bbci.co.uk/news/world/rss.xml',
            'BBC News Top Stories' => 'https://feeds.bbci.co.uk/news/rss.xml',
            'NPR News' => 'https://feeds.npr.org/1001/rss.xml',
            'CBS News' => 'https://www.cbsnews.com/latest/rss/main',
            'ABC News' => 'https://abcnews.go.com/abcnews/topstories',
        ],
    ];

    public function __construct(protected SourceRepositoryInterface $sources)
    {
    }

    /** @return iterable<Source> the site's active feeds; the niche's starting feeds on first use */
    public function feeds(): iterable
    {
        if (! $this->sources->hasAny(SourceType::Rss)) {
            $niche = tenant()?->niche instanceof SiteNiche ? tenant()->niche->value : 'news';

            foreach (self::DEFAULTS[$niche] ?? self::DEFAULTS['news'] as $name => $url) {
                $this->sources->create(['name' => $name, 'type' => SourceType::Rss, 'url' => $url, 'is_active' => true]);
            }
        }

        return $this->sources->active(SourceType::Rss);
    }

    /**
     * The main words of a topic, in order, without filler words (for the feeds and GDELT).
     *
     * @return list<string>
     */
    public static function keywords(string $topic): array
    {
        return array_values(array_unique(array_filter(
            preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($topic)) ?: [],
            static fn (string $word): bool => mb_strlen($word) >= 3 && ! in_array($word, self::STOP_WORDS, true),
        )));
    }

    /**
     * Links of feed articles about the topic, best match first (most topic words in the title and
     * summary, then newest).
     *
     * @return list<string>
     */
    public function search(string $topic, int $limit = 10): array
    {
        $words = self::keywords($topic);

        if ($words === []) {
            return [];
        }

        $matches = [];
        $subject = [];   // items that name the topic's first main word, usually its subject ("bitcoin")

        foreach ($this->items() as $item) {
            $text = mb_strtolower($item['title'].' '.$item['summary']);
            $score = count(array_filter($words, static fn (string $word): bool => str_contains($text, $word)));

            // A third of the topic's main words, and at least two when it has two or more: a long topic
            // ("Bitcoin price moves this week and what is driving them") still finds "Bitcoin price" news.
            if ($score >= max(min(2, count($words)), (int) ceil(count($words) / 3))) {
                $matches[] = $item + ['score' => $score];
            } elseif (str_contains($text, $words[0])) {
                $subject[] = $item + ['score' => $score];
            }
        }

        if ($matches === []) {
            $matches = $subject;
        }

        usort($matches, static fn (array $a, array $b): int => [$b['score'], $b['time']] <=> [$a['score'], $a['time']]);

        return array_values(array_unique(array_slice(array_column($matches, 'link'), 0, $limit)));
    }

    /**
     * How many items a feed answers with now (to check a feed before it is used).
     *
     * @throws ValidationException when the feed cannot be read or has no items
     */
    public function check(string $url): int
    {
        try {
            $response = Http::withHeaders(['User-Agent' => PageReader::USER_AGENT])->connectTimeout(10)->timeout(15)->get($url);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['url' => __('newsroom.errors.feed_unreachable')]);
        }

        if (! $response->successful()) {
            throw ValidationException::withMessages(['url' => __('newsroom.errors.feed_status', ['status' => $response->status()])]);
        }

        $count = count($this->parse($response->body()));

        if ($count === 0) {
            throw ValidationException::withMessages(['url' => __('newsroom.errors.feed_empty')]);
        }

        return $count;
    }

    /**
     * Every item of every active feed, fetched together; "site" is the feed's name.
     *
     * @return list<array{title: string, summary: string, link: string, time: int, site: string}>
     */
    public function items(): array
    {
        $feeds = collect($this->feeds())->values();

        if ($feeds->isEmpty()) {
            return [];
        }

        $responses = Http::pool(fn (Pool $pool) => $feeds->map(
            fn (Source $feed) => $pool->withHeaders(['User-Agent' => PageReader::USER_AGENT])->connectTimeout(10)->timeout(15)->get($feed->url)
        )->all());

        $items = [];

        foreach ($feeds as $i => $feed) {
            $response = $responses[$i] ?? null;
            $ok = $response instanceof Response && $response->successful();
            $parsed = $ok ? $this->parse($response->body()) : [];

            $this->sources->update($feed, [
                'last_fetched_at' => now(),
                'last_error' => $ok ? ($parsed === [] ? 'No items' : null) : ($response instanceof Response ? 'HTTP '.$response->status() : 'No answer'),
            ]);

            foreach ($parsed as $item) {
                $items[] = $item + ['site' => $feed->name];
            }
        }

        return $items;
    }

    /** @return list<array{title: string, summary: string, link: string, time: int}> */
    protected function parse(string $xml): array
    {
        try {
            $previous = libxml_use_internal_errors(true);
            $feed = new SimpleXMLElement($xml, LIBXML_NOCDATA);
            libxml_use_internal_errors($previous);
        } catch (Throwable) {
            return [];
        }

        $items = [];
        $nodes = isset($feed->channel->item) ? $feed->channel->item : ($feed->entry ?? []);

        foreach ($nodes as $node) {
            $link = (string) ($node->link['href'] ?? '') ?: trim((string) $node->link);
            $title = trim(strip_tags((string) $node->title));

            if ($link === '' || $title === '') {
                continue;
            }

            $date = (string) ($node->pubDate ?? $node->published ?? $node->updated ?? '');

            $items[] = [
                'title' => $title,
                'summary' => mb_substr(trim(strip_tags((string) ($node->description ?? $node->summary ?? ''))), 0, 500),
                'link' => $link,
                'time' => $date !== '' ? (int) strtotime($date) : 0,
            ];
        }

        return $items;
    }
}
