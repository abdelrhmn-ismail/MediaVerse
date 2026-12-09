<?php

declare(strict_types=1);

namespace Modules\Newsroom\Support;

/**
 * Compares headlines by their meaningful words, to group items about the same story and to
 * spot stories the site already covered. Plain word overlap: cheap, no AI.
 */
final class Headline
{
    private const STOP = [
        'a', 'an', 'the', 'and', 'or', 'but', 'of', 'to', 'in', 'on', 'at', 'for', 'by', 'with', 'from', 'as', 'is', 'are',
        'was', 'were', 'be', 'been', 'it', 'its', 'this', 'that', 'these', 'those', 'he', 'she', 'they', 'we', 'you', 'his',
        'her', 'their', 'our', 'your', 'not', 'no', 'has', 'have', 'had', 'will', 'would', 'can', 'could', 'may', 'might',
        'should', 'what', 'why', 'how', 'who', 'when', 'where', 'which', 'after', 'before', 'over', 'into', 'about', 'than',
        'more', 'most', 'up', 'down', 'out', 'new', 'says', 'said', 'just', 'now', 'today', 'here', 'there', 'all', 'some',
        'get', 'gets', 'make', 'makes', 'year', 'week', 'day', 'news', 'latest', 'live', 'update', 'updates', 'report', 'vs',
    ];

    /**
     * Meaningful words of a headline: lower case, no stop words, plural "s" removed.
     *
     * @return list<string>
     */
    public static function words(string $text): array
    {
        $words = [];

        foreach (preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(html_entity_decode($text, ENT_QUOTES | ENT_HTML5))) ?: [] as $word) {
            if (mb_strlen($word) < 2 || in_array($word, self::STOP, true)) {
                continue;
            }

            // "rates" = "rate", "stocks" = "stock" (not "ss", "us", "is").
            if (mb_strlen($word) > 3 && str_ends_with($word, 's') && ! str_ends_with($word, 'ss') && ! str_ends_with($word, 'us')) {
                $word = mb_substr($word, 0, -1);
            }

            $words[$word] = true;
        }

        // Number words ("2027") come back from array_keys as integers.
        return array_map('strval', array_keys($words));
    }

    /**
     * Same story when the headlines share enough meaningful words: three or more covering at
     * least half of the shorter one, or two covering three quarters of it (short headlines).
     * "Bitcoin price falls" and "Gold price falls" share two of three words: not the same story.
     *
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    public static function sameStory(array $a, array $b): bool
    {
        if ($a === [] || $b === []) {
            return false;
        }

        $shared = count(array_intersect($a, $b));
        $ratio = $shared / min(count($a), count($b));

        return ($shared >= 3 && $ratio >= 0.5) || ($shared >= 2 && $ratio >= 0.75);
    }

    /** @param  list<string>  $words */
    public static function fingerprint(array $words): string
    {
        sort($words);

        return sha1(implode(' ', $words));
    }
}
