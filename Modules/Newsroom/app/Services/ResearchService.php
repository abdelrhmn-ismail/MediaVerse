<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Throwable;

/**
 * Research for one article: reads the source pages (the editor's links, or recent articles found
 * in the site's news feeds and on GDELT, a free open news index) and has the AI turn them into short notes with numbered
 * sources. The writer then works from the notes only, which keeps the AI tokens low and every
 * fact traceable.
 */
class ResearchService
{
    public const GDELT = 'https://api.gdeltproject.org/api/v2/doc/doc';

    public const MAX_SOURCES = 4;

    public function __construct(
        protected PageReader $pages,
        protected AiService $ai,
        protected FeedService $feeds,
    ) {
    }

    /**
     * @param  list<string>  $links  the editor's source links (may be empty)
     * @param  array{story_id?: int|null}  $context
     * @param  bool  $searchMore  also look in the feeds and GDELT after the links (stories found by discovery)
     * @return array{sources: list<array{url: string, title: string, site: string, text: string}>, notes: array<string, mixed>, models: list<string>, tokens: int, skipped: list<string>}
     *
     * @throws \RuntimeException when no source can be read
     */
    public function research(string $topic, array $links, array $context = [], bool $searchMore = false): array
    {
        $skipped = [];
        $sources = [];
        $candidates = $links === [] ? $this->candidates($topic) : ($searchMore ? array_values(array_unique([...$links, ...$this->candidates($topic)])) : $links);

        foreach ($candidates as $url) {
            if (count($sources) >= self::MAX_SOURCES) {
                break;
            }

            $page = $this->pages->read($url);

            if ($page === null) {
                $skipped[] = $url;

                continue;
            }

            $sources[] = $page;
        }

        if ($sources === []) {
            throw new \RuntimeException($links !== [] && ! $searchMore
                ? 'None of the links could be read (blocked, not an article, or not public). Try other links.'
                : 'No recent articles about this topic were found in the site\'s news feeds or the GDELT news index. Try other words, or add one or more source links.');
        }

        $material = '';

        foreach ($sources as $i => $source) {
            $material .= "\n\n[".($i + 1)."] {$source['title']} ({$source['site']})\n{$source['text']}";
        }

        $result = $this->ai->json(
            'research',
            'You are a careful news researcher. You read source articles and write short, exact notes for a writer. Never add anything that is not in the sources.',
            "Topic: {$topic}\n\nSources:{$material}\n\n"
            .'Write notes as JSON: {"summary": "2-3 sentences: what this is about", '
            .'"facts": [{"text": "one fact, number, date, name or quote, exactly as in the source", "source": 1}], '
            .'"angle": "the most useful angle for readers", "keywords": ["main search keyword", "related keyword"]}. '
            .'15 to 30 facts. Keep numbers, dates and names exact. "source" is the number of the source in brackets.',
            2500,
            $context,
        );

        return [
            'sources' => $sources,
            'notes' => $result->data,
            'models' => [$result->modelKey()],
            'tokens' => $result->reply->tokens(),
            'skipped' => $skipped,
        ];
    }

    /**
     * Articles about the topic: from the site's news feeds first (fast, trusted outlets), then from
     * GDELT when the feeds have fewer than three.
     *
     * @return list<string>
     */
    protected function candidates(string $topic): array
    {
        $links = $this->feeds->search($topic, 8);

        if (count($links) < 3) {
            $links = [...$links, ...($this->findArticles($topic) ?? [])];
        }

        return array_values(array_unique($links));
    }

    /**
     * Recent English articles about the topic from GDELT (free, open, no key); null when GDELT
     * could not be asked (busy or down).
     *
     * @return list<string>|null
     */
    protected function findArticles(string $topic): ?array
    {
        // GDELT wants every word in the article, so a whole sentence finds nothing: ask with the topic's
        // first four main words, then with the first two when that finds nothing.
        $words = FeedService::keywords($topic);

        if ($words === []) {
            return [];
        }

        $urls = $this->askGdelt(array_slice($words, 0, 4));

        if ($urls === [] && count($words) > 2) {
            Sleep::for(6)->seconds();   // GDELT allows about one request every 5 seconds
            $urls = $this->askGdelt(array_slice($words, 0, 2));
        }

        return $urls;
    }

    /**
     * @param  list<string>  $words
     * @return list<string>|null
     */
    protected function askGdelt(array $words): ?array
    {
        $query = [
            'query' => implode(' ', $words).' sourcelang:english',
            'mode' => 'artlist',
            'format' => 'json',
            'maxrecords' => 15,
            'timespan' => '7d',
            'sort' => 'hybridrel',
        ];

        // GDELT allows about one request every 5 seconds per server and answers 429 when busy.
        $response = null;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $response = Http::connectTimeout(30)->timeout(45)->get(self::GDELT, $query);
            } catch (Throwable) {
                $response = null;
            }

            if ($response === null || $response->status() !== 429 || $attempt === 2) {
                break;
            }

            Sleep::for(6)->seconds();
        }

        if ($response === null || ! $response->successful()) {
            return null;
        }

        $urls = [];

        foreach ((array) $response->json('articles', []) as $article) {
            if (is_string($article['url'] ?? null)) {
                $urls[] = $article['url'];
            }
        }

        return array_values(array_unique($urls));
    }
}
