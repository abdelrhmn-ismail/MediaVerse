<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Newsroom\Support\Headline;
use Modules\Seo\Services\SeoAnalyzer;

/**
 * Checks a written article before it is saved:
 * - facts: a second AI model compares every claim, number, date, name and quote with the notes;
 * - originality: 8-word phrases shared with each source (copied passages);
 * - duplicate: an article of the last 30 days about the same story;
 * - length: far shorter than its type asks;
 * - SEO (the site's own SEO checklist) and readability (long sentences and paragraphs).
 *
 * "Blocking" problems hold the article for a person when the one automatic revision does not fix
 * them; "warnings" are sent to the revision but never hold an article. Texts stay English: they
 * are saved with the story and shown to editors as written.
 */
class QualityGateService
{
    /** Words in one compared phrase. */
    public const PHRASE_WORDS = 8;

    /** Share of the article's phrases found in one source above which it counts as copied. */
    public const MAX_COPIED_SHARE = 0.08;

    /** Days of the site's articles a new article is compared with. */
    public const DUPLICATE_DAYS = 30;

    /** Average words per sentence above which the text reads heavy. */
    public const MAX_SENTENCE_WORDS = 26;

    /** Words in one paragraph above which it reads as a wall of text. */
    public const MAX_PARAGRAPH_WORDS = 140;

    public function __construct(
        protected AiService $ai,
        protected ArticleRepositoryInterface $articles,
        protected SeoAnalyzer $seo,
        protected LiveNumbersService $liveNumbers,
    ) {
    }

    /**
     * @param  array{title: string, slug?: string, excerpt: string, body: string, words: int, meta_title: string, meta_description: string, focus_keyword: string, model: string}  $draft
     * @param  array{sources: list<array{url: string, title: string, site: string, text: string}>, notes: array<string, mixed>}  $research
     * @param  array{min: int, max: int}  $length
     * @param  list<int>  $exceptArticleIds  articles not to count as duplicates (the story's own earlier article)
     * @return array{blocking: list<string>, warnings: list<string>, models: list<string>, tokens: int}
     */
    public function review(array $draft, array $research, array $length, ?int $storyId, array $exceptArticleIds = []): array
    {
        $facts = $this->factCheck($research['notes'], $draft['body'], $draft['model'], $storyId);

        return [
            'blocking' => [
                ...$facts['problems'],
                ...$this->copied($draft['body'], $research['sources']),
                ...$this->duplicate($draft['title'], $exceptArticleIds),
                ...$this->tooShort($draft['words'], $length),
            ],
            // Prices that do not match the site's live Markets data (finance): fixed by the revision, or held as a warning.
            'warnings' => [...$this->liveNumbers->check($draft['body']), ...$this->seoProblems($draft), ...$this->readability($draft['body'])],
            'models' => [$facts['model']],
            'tokens' => $facts['tokens'],
        ];
    }

    /**
     * A second model lists every claim of the article the notes do not support.
     *
     * @param  array<string, mixed>  $notes
     * @return array{problems: list<string>, model: string, tokens: int}
     */
    public function factCheck(array $notes, string $body, string $writer, ?int $storyId): array
    {
        $result = $this->ai->json(
            'check',
            'You are a strict fact checker. You compare an article with the research notes it must be based on.',
            'Research notes: '.json_encode($notes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n\nArticle:\n".self::text($body)."\n\n"
            .'List every claim, number, date, name or quote in the article that is not supported by the notes, or contradicts them. '
            .'Ignore general background knowledge that is common and harmless, and links to other articles. '
            .'Return JSON: {"passed": true or false, "problems": ["short description of each problem"]}.',
            1500,
            ['story_id' => $storyId],
            [$writer],
        );

        $problems = array_values(array_filter(array_map(static fn (mixed $p): string => Str::limit(trim(is_scalar($p) ? (string) $p : ''), 300, ''), (array) ($result->data['problems'] ?? []))));

        return ['problems' => $problems, 'model' => $result->modelKey(), 'tokens' => $result->reply->tokens()];
    }

    /**
     * Sources the article shares too many 8-word phrases with.
     *
     * @param  list<array{url: string, title: string, site: string, text: string}>  $sources
     * @return list<string>
     */
    public function copied(string $body, array $sources): array
    {
        $phrases = self::phrases(self::text($body));

        if ($phrases === []) {
            return [];
        }

        $problems = [];

        foreach ($sources as $i => $source) {
            $shared = count(array_intersect_key($phrases, self::phrases((string) $source['text'])));
            $share = $shared / count($phrases);

            if ($share > self::MAX_COPIED_SHARE) {
                $problems[] = sprintf('Too close to source [%d] (%s): %d%% of its 8-word phrases are the same. Rewrite those passages in your own words.', $i + 1, $source['site'], (int) round($share * 100));
            }
        }

        return $problems;
    }

    /**
     * @param  list<int>  $exceptArticleIds
     * @return list<string>
     */
    public function duplicate(string $title, array $exceptArticleIds = []): array
    {
        $words = Headline::words($title);

        foreach ($this->articles->titlesSince(CarbonImmutable::now()->subDays(self::DUPLICATE_DAYS)) as $id => $existing) {
            if (! in_array((int) $id, $exceptArticleIds, true) && Headline::sameStory($words, Headline::words($existing))) {
                return ["Same story as an existing article: \"{$existing}\" (#{$id})."];
            }
        }

        return [];
    }

    /**
     * @param  array{min: int, max: int}  $length
     * @return list<string>
     */
    public function tooShort(int $words, array $length): array
    {
        return $words < (int) floor($length['min'] * 0.8)
            ? ["Shorter than planned: {$words} words (target {$length['min']}–{$length['max']})."]
            : [];
    }

    /**
     * The failed ("bad") checks of the site's SEO checklist. The image is chosen after this
     * check, so it is left out.
     *
     * @param  array<string, mixed>  $draft
     * @return list<string>
     */
    public function seoProblems(array $draft): array
    {
        $result = $this->seo->analyze([
            'title' => $draft['title'],
            'meta_title' => $draft['meta_title'],
            'meta_description' => $draft['meta_description'],
            'excerpt' => $draft['excerpt'],
            'slug' => ($draft['slug'] ?? '') ?: Str::slug($draft['title']),
            'focus_keyword' => $draft['focus_keyword'],
            'body' => $draft['body'],
            'image' => 'chosen later',
            'image_alt' => 'chosen later',
        ], 'en');

        return array_values(array_map(
            static fn (array $check): string => 'SEO: '.$check['label'],
            array_filter($result['checks'], static fn (array $check): bool => $check['status'] === 'bad'),
        ));
    }

    /** @return list<string> */
    public function readability(string $body): array
    {
        $problems = [];
        $text = self::text($body);
        $sentences = array_filter(preg_split('/(?<=[.!?])\s+/u', $text) ?: [], static fn (string $s): bool => str_word_count($s) > 2);

        if ($sentences !== []) {
            $average = array_sum(array_map('str_word_count', $sentences)) / count($sentences);

            if ($average > self::MAX_SENTENCE_WORDS) {
                $problems[] = sprintf('Readability: sentences average %d words; keep most under 20.', (int) round($average));
            }
        }

        preg_match_all('#<p>(.*?)</p>#is', $body, $paragraphs);
        $long = count(array_filter($paragraphs[1], static fn (string $p): bool => str_word_count(strip_tags($p)) > self::MAX_PARAGRAPH_WORDS));

        if ($long > 0) {
            $problems[] = "Readability: {$long} paragraph(s) longer than ".self::MAX_PARAGRAPH_WORDS.' words; split them.';
        }

        return $problems;
    }

    /** Plain text of article HTML, one line per block. */
    public static function text(string $html): string
    {
        return trim((string) preg_replace('/[ \t]+/u', ' ', strip_tags(str_replace(['</p>', '</li>', '</h2>', '</h3>', '</td>', '</th>'], ["</p>\n", "</li>\n", "</h2>\n", "</h3>\n", ' </td>', ' </th>'], $html))));
    }

    /**
     * The text's 8-word phrases (lower case, words only) as keys.
     *
     * @return array<string, true>
     */
    protected static function phrases(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $phrases = [];

        for ($i = 0, $n = count($words) - self::PHRASE_WORDS; $i <= $n; $i++) {
            $phrases[implode(' ', array_slice($words, $i, self::PHRASE_WORDS))] = true;
        }

        return $phrases;
    }
}
