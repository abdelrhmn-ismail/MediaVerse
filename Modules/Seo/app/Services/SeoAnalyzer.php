<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Illuminate\Support\Str;

/**
 * Checks a piece of content against common on-page SEO rules.
 * Used live in the admin (checklist + score). Pure logic: no database access.
 */
class SeoAnalyzer
{
    public const TITLE_MIN = 30;

    public const TITLE_MAX = 60;

    public const DESCRIPTION_MIN = 120;

    public const DESCRIPTION_MAX = 160;

    public const MIN_WORDS = 300;

    /**
     * @param  array{title?: ?string, meta_title?: ?string, meta_description?: ?string, excerpt?: ?string,
     *     slug?: ?string, focus_keyword?: ?string, body?: ?string, image?: mixed, image_alt?: ?string}  $input
     * @return array{score: int, checks: list<array{status: string, label: string}>}
     */
    public function analyze(array $input): array
    {
        $title = trim((string) (($input['meta_title'] ?? null) ?: ($input['title'] ?? '')));
        $description = trim((string) (($input['meta_description'] ?? null) ?: ($input['excerpt'] ?? '')));
        $keyword = Str::lower(trim((string) ($input['focus_keyword'] ?? '')));
        $slug = Str::lower((string) ($input['slug'] ?? ''));
        $html = (string) ($input['body'] ?? '');
        $text = Str::lower(trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? ''));
        $words = $text === '' ? 0 : str_word_count($text);

        $checks = [];

        $checks[] = $this->lengthCheck('SEO title', mb_strlen($title), self::TITLE_MIN, self::TITLE_MAX);
        $checks[] = $this->lengthCheck('Meta description', mb_strlen($description), self::DESCRIPTION_MIN, self::DESCRIPTION_MAX);

        if ($keyword === '') {
            $checks[] = ['status' => 'bad', 'label' => 'Set a focus keyword to get keyword checks.'];
        } else {
            $keywordSlug = Str::slug($keyword);
            $firstParagraph = Str::lower(strip_tags((string) (preg_match('/<p[^>]*>(.*?)<\/p>/is', $html, $m) ? $m[1] : Str::limit($text, 300))));
            $occurrences = $text === '' ? 0 : substr_count($text, $keyword);
            $density = $words > 0 ? round($occurrences * max(1, str_word_count($keyword)) / $words * 100, 1) : 0.0;

            $checks[] = $this->boolCheck(str_contains(Str::lower($title), $keyword), 'Focus keyword is in the SEO title.', 'Add the focus keyword to the SEO title.');
            $checks[] = $this->boolCheck(Str::startsWith(Str::lower($title), $keyword), 'SEO title starts with the focus keyword.', 'Put the focus keyword at the start of the SEO title.', 'warn');
            $checks[] = $this->boolCheck(str_contains(Str::lower($description), $keyword), 'Focus keyword is in the meta description.', 'Add the focus keyword to the meta description.');
            $checks[] = $this->boolCheck($keywordSlug !== '' && str_contains($slug, $keywordSlug), 'Focus keyword is in the URL.', 'Use the focus keyword in the URL slug.');
            $checks[] = $this->boolCheck(str_contains($firstParagraph, $keyword), 'Focus keyword appears in the first paragraph.', 'Use the focus keyword in the first paragraph.');
            $checks[] = $this->boolCheck((bool) preg_match('/<h[2-3][^>]*>[^<]*'.preg_quote($keyword, '/').'/i', $html), 'Focus keyword is in a subheading.', 'Use the focus keyword in at least one H2/H3 subheading.', 'warn');

            $checks[] = match (true) {
                $density < 0.5 => ['status' => 'warn', 'label' => "Keyword density is {$density}% — a bit low (aim for 0.5–2.5%)."],
                $density > 2.5 => ['status' => 'bad', 'label' => "Keyword density is {$density}% — too high, looks like keyword stuffing."],
                default => ['status' => 'good', 'label' => "Keyword density is {$density}%."],
            };
        }

        $checks[] = $this->boolCheck($words >= self::MIN_WORDS, "Content has {$words} words.", "Content has {$words} words — aim for at least ".self::MIN_WORDS.'.', $words >= 150 ? 'warn' : 'bad');
        $checks[] = $this->boolCheck((bool) preg_match('/<h[2-3]/i', $html), 'Content uses subheadings.', 'Break the content up with H2/H3 subheadings.', 'warn');
        $checks[] = $this->boolCheck((bool) preg_match('/<a\s[^>]*href=/i', $html), 'Content contains links.', 'Add internal or external links to the content.', 'warn');
        $checks[] = $this->boolCheck(filled($input['image'] ?? null), 'Article has a featured image.', 'Add a featured image (used in search and social shares).');

        if (filled($input['image'] ?? null)) {
            $checks[] = $this->boolCheck(filled($input['image_alt'] ?? null), 'Featured image has alt text.', 'Add alt text to the featured image.');
        }

        $checks[] = $this->boolCheck(mb_strlen($slug) > 0 && mb_strlen($slug) <= 75, 'URL slug is short and readable.', 'Keep the URL slug under 75 characters.', 'warn');

        return ['score' => $this->score($checks), 'checks' => $checks];
    }

    /**
     * @return array{status: string, label: string}
     */
    protected function lengthCheck(string $name, int $length, int $min, int $max): array
    {
        return match (true) {
            $length === 0 => ['status' => 'bad', 'label' => "{$name} is empty."],
            $length < $min => ['status' => 'warn', 'label' => "{$name} is {$length} characters — a bit short (aim for {$min}–{$max})."],
            $length > $max => ['status' => 'warn', 'label' => "{$name} is {$length} characters — it may be cut off (aim for {$min}–{$max})."],
            default => ['status' => 'good', 'label' => "{$name} length is good ({$length} characters)."],
        };
    }

    /**
     * @return array{status: string, label: string}
     */
    protected function boolCheck(bool $passed, string $good, string $fix, string $failStatus = 'bad'): array
    {
        return $passed ? ['status' => 'good', 'label' => $good] : ['status' => $failStatus, 'label' => $fix];
    }

    /**
     * @param  list<array{status: string}>  $checks
     */
    protected function score(array $checks): int
    {
        if ($checks === []) {
            return 0;
        }

        $points = array_sum(array_map(fn (array $check) => match ($check['status']) {
            'good' => 1.0,
            'warn' => 0.5,
            default => 0.0,
        }, $checks));

        return (int) round($points / count($checks) * 100);
    }
}
