<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;

/**
 * Whether a written article may publish on its own ("Publish on its own when confident").
 * Four checks, 25 points each:
 * - the quality gate found nothing, not even a warning;
 * - the notes come from MIN_SOURCES or more independent sites;
 * - the headline and keywords touch none of the site's sensitive topics;
 * - editors trust this category and article type: of its last TRUST_WINDOW reviewed articles,
 *   at least "trust after" were approved without changes, none was rejected and at most
 *   MAX_EDITED were changed.
 * Only an article that passes all four publishes on its own; the reasons are kept for the queue.
 */
class ConfidenceService
{
    public const MIN_SOURCES = 3;

    public const TRUST_WINDOW = 10;

    public const MAX_EDITED = 2;

    public function __construct(
        protected StoryRepositoryInterface $stories,
        protected CategoryRepositoryInterface $categories,
        protected NewsroomService $newsroom,
    ) {
    }

    /**
     * @param  array{blocking: list<string>, warnings: list<string>}  $review  the quality gate's last answer
     * @param  list<array{url: string}>  $sources
     * @param  list<string>  $keywords
     * @return array{publish: bool, score: int, reasons: list<string>}
     */
    public function assess(array $review, array $sources, ?int $categoryId, ArticleType $type, string $title, array $keywords): array
    {
        $reasons = [];

        $found = [...$review['blocking'], ...$review['warnings']];
        if ($found !== []) {
            $reasons[] = 'The check found: '.$found[0].(count($found) > 1 ? ' (+'.(count($found) - 1).' more)' : '');
        }

        $independent = count(self::hosts($sources));
        if ($independent < self::MIN_SOURCES) {
            $reasons[] = "Only {$independent} independent source".($independent === 1 ? '' : 's').' ('.self::MIN_SOURCES.' needed).';
        }

        $topic = $this->sensitiveTopic($title.' '.implode(' ', $keywords));
        if ($topic !== null) {
            $reasons[] = "Sensitive topic: {$topic}.";
        }

        $trust = $this->trust($categoryId, $type);
        if (! $trust['trusted']) {
            $category = $categoryId !== null ? ($this->categories->find($categoryId)?->name ?? 'This category') : 'Articles without a category';
            $reasons[] = "{$category} ".mb_strtolower($type->englishLabel())." articles have not earned trust yet ({$trust['clean']} of {$trust['needed']} approved without changes".($trust['rejected'] > 0 ? ", {$trust['rejected']} rejected" : '').').';
        }

        return ['publish' => $reasons === [], 'score' => 25 * (4 - count($reasons)), 'reasons' => $reasons];
    }

    /**
     * @return array{trusted: bool, clean: int, edited: int, rejected: int, needed: int}
     */
    public function trust(?int $categoryId, ArticleType $type): array
    {
        $outcomes = array_count_values($this->stories->reviewOutcomes($categoryId, $type->value, self::TRUST_WINDOW));
        $clean = $outcomes['approved'] ?? 0;
        $edited = $outcomes['edited'] ?? 0;
        $rejected = $outcomes['rejected'] ?? 0;
        $needed = $this->newsroom->trustAfter();

        return [
            'trusted' => $clean >= $needed && $rejected === 0 && $edited <= self::MAX_EDITED,
            'clean' => $clean,
            'edited' => $edited,
            'rejected' => $rejected,
            'needed' => $needed,
        ];
    }

    /** The first sensitive topic found in the text (whole words, any case), or null. */
    public function sensitiveTopic(string $text): ?string
    {
        $text = mb_strtolower($text);

        foreach ($this->newsroom->sensitiveTopics() as $topic) {
            if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($topic, '/').'(?![\p{L}\p{N}])/u', $text) === 1) {
                return $topic;
            }
        }

        return null;
    }

    /**
     * The different sites among the sources ("www." and "m." left out).
     *
     * @param  list<array{url: string}>  $sources
     * @return list<string>
     */
    public static function hosts(array $sources): array
    {
        $hosts = [];

        foreach ($sources as $source) {
            $host = mb_strtolower((string) parse_url((string) ($source['url'] ?? ''), PHP_URL_HOST));
            $host = (string) preg_replace('/^(www|m|amp)\./', '', $host);

            if ($host !== '') {
                $hosts[$host] = true;
            }
        }

        return array_keys($hosts);
    }
}
