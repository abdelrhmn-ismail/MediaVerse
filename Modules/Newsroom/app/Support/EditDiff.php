<?php

declare(strict_types=1);

namespace Modules\Newsroom\Support;

use Illuminate\Support\Str;

/**
 * What an editor changed in an AI draft, paragraph by paragraph (plain text): the paragraphs
 * that were rewritten, removed or added, and a changed headline. Small enough to send to the AI.
 */
final class EditDiff
{
    /** Most changes kept per article. */
    public const MAX = 8;

    /**
     * @return list<array{before: string, after: string}>
     */
    public static function changes(string $titleBefore, string $bodyBefore, string $titleAfter, string $bodyAfter): array
    {
        $changes = [];

        if (trim($titleBefore) !== trim($titleAfter)) {
            $changes[] = ['before' => 'Headline: '.$titleBefore, 'after' => 'Headline: '.$titleAfter];
        }

        $before = self::paragraphs($bodyBefore);
        $after = self::paragraphs($bodyAfter);
        $removed = array_values(array_diff($before, $after));
        $added = array_values(array_diff($after, $before));

        // Pair each removed paragraph with the most similar added one (a rewrite); the rest are pure removals or additions.
        foreach ($removed as $old) {
            $bestIndex = null;
            $bestScore = 0.0;

            foreach ($added as $i => $new) {
                similar_text($old, $new, $percent);

                if ($percent > $bestScore) {
                    $bestScore = $percent;
                    $bestIndex = $i;
                }
            }

            if ($bestIndex !== null && $bestScore >= 40) {
                $changes[] = ['before' => Str::limit($old, 300), 'after' => Str::limit($added[$bestIndex], 300)];
                unset($added[$bestIndex]);
            } else {
                $changes[] = ['before' => Str::limit($old, 300), 'after' => '(removed)'];
            }
        }

        foreach ($added as $new) {
            $changes[] = ['before' => '(added)', 'after' => Str::limit($new, 300)];
        }

        return array_slice($changes, 0, self::MAX);
    }

    /** @return list<string> */
    protected static function paragraphs(string $html): array
    {
        preg_match_all('/<(p|li|h2|h3|td)\b[^>]*>(.*?)<\/\1>/is', $html, $m);

        return array_values(array_filter(array_map(
            static fn (string $p): string => trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($p), ENT_QUOTES | ENT_HTML5))),
            $m[2],
        // Lines the platform adds by itself (internal links, live prices) are not the editor's.
        ), static fn (string $p): bool => $p !== '' && ! str_starts_with($p, 'Read also:') && ! str_starts_with($p, 'More on:')));
    }
}
