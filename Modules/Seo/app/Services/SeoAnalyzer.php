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

    /** Language of the check texts; null = the admin language. */
    protected ?string $locale = null;

    /**
     * @param  array{title?: ?string, meta_title?: ?string, meta_description?: ?string, excerpt?: ?string,
     *     slug?: ?string, focus_keyword?: ?string, body?: ?string, image?: mixed, image_alt?: ?string}  $input
     * @return array{score: int, checks: list<array{status: string, label: string}>}
     */
    public function analyze(array $input, ?string $locale = null): array
    {
        $this->locale = $locale;
        $title = trim((string) (($input['meta_title'] ?? null) ?: ($input['title'] ?? '')));
        $description = trim((string) (($input['meta_description'] ?? null) ?: ($input['excerpt'] ?? '')));
        $keyword = Str::lower(trim((string) ($input['focus_keyword'] ?? '')));
        $slug = Str::lower((string) ($input['slug'] ?? ''));
        $html = (string) ($input['body'] ?? '');
        $text = Str::lower(trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? ''));
        $words = $text === '' ? 0 : str_word_count($text);

        $checks = [];

        $checks[] = $this->lengthCheck($this->t('name_title'), mb_strlen($title), self::TITLE_MIN, self::TITLE_MAX);
        $checks[] = $this->lengthCheck($this->t('name_description'), mb_strlen($description), self::DESCRIPTION_MIN, self::DESCRIPTION_MAX);

        if ($keyword === '') {
            $checks[] = ['status' => 'bad', 'label' => $this->t('no_keyword')];
        } else {
            $keywordSlug = Str::slug($keyword);
            $firstParagraph = Str::lower(strip_tags((string) (preg_match('/<p[^>]*>(.*?)<\/p>/is', $html, $m) ? $m[1] : Str::limit($text, 300))));
            $occurrences = $text === '' ? 0 : substr_count($text, $keyword);
            $density = $words > 0 ? round($occurrences * max(1, str_word_count($keyword)) / $words * 100, 1) : 0.0;

            $checks[] = $this->boolCheck(str_contains(Str::lower($title), $keyword), $this->t('kw_title_good'), $this->t('kw_title_fix'));
            $checks[] = $this->boolCheck(Str::startsWith(Str::lower($title), $keyword), $this->t('kw_title_start_good'), $this->t('kw_title_start_fix'), 'warn');
            $checks[] = $this->boolCheck(str_contains(Str::lower($description), $keyword), $this->t('kw_description_good'), $this->t('kw_description_fix'));
            $checks[] = $this->boolCheck($keywordSlug !== '' && str_contains($slug, $keywordSlug), $this->t('kw_url_good'), $this->t('kw_url_fix'));
            $checks[] = $this->boolCheck(str_contains($firstParagraph, $keyword), $this->t('kw_first_good'), $this->t('kw_first_fix'));
            $checks[] = $this->boolCheck((bool) preg_match('/<h[2-3][^>]*>[^<]*'.preg_quote($keyword, '/').'/i', $html), $this->t('kw_subheading_good'), $this->t('kw_subheading_fix'), 'warn');

            $checks[] = match (true) {
                $density < 0.5 => ['status' => 'warn', 'label' => $this->t('density_low', ['density' => $density])],
                $density > 2.5 => ['status' => 'bad', 'label' => $this->t('density_high', ['density' => $density])],
                default => ['status' => 'good', 'label' => $this->t('density_ok', ['density' => $density])],
            };
        }

        $checks[] = $this->boolCheck($words >= self::MIN_WORDS, $this->t('words_good', ['words' => $words]), $this->t('words_fix', ['words' => $words, 'min' => self::MIN_WORDS]), $words >= 150 ? 'warn' : 'bad');
        $checks[] = $this->boolCheck((bool) preg_match('/<h[2-3]/i', $html), $this->t('subheadings_good'), $this->t('subheadings_fix'), 'warn');
        $checks[] = $this->boolCheck((bool) preg_match('/<a\s[^>]*href=/i', $html), $this->t('links_good'), $this->t('links_fix'), 'warn');
        $checks[] = $this->boolCheck(filled($input['image'] ?? null), $this->t('image_good'), $this->t('image_fix'));

        if (filled($input['image'] ?? null)) {
            $checks[] = $this->boolCheck(filled($input['image_alt'] ?? null), $this->t('image_alt_good'), $this->t('image_alt_fix'));
        }

        $checks[] = $this->boolCheck(mb_strlen($slug) > 0 && mb_strlen($slug) <= 75, $this->t('slug_good'), $this->t('slug_fix'), 'warn');

        return ['score' => $this->score($checks), 'checks' => $checks];
    }

    /**
     * @return array{status: string, label: string}
     */
    protected function lengthCheck(string $name, int $length, int $min, int $max): array
    {
        $p = ['name' => $name, 'length' => $length, 'min' => $min, 'max' => $max];

        return match (true) {
            $length === 0 => ['status' => 'bad', 'label' => $this->t('length_empty', $p)],
            $length < $min => ['status' => 'warn', 'label' => $this->t('length_short', $p)],
            $length > $max => ['status' => 'warn', 'label' => $this->t('length_long', $p)],
            default => ['status' => 'good', 'label' => $this->t('length_good', $p)],
        };
    }

    /**
     * A check text in the language asked for (the admin language when none is given).
     *
     * @param  array<string, mixed>  $replace
     */
    protected function t(string $key, array $replace = []): string
    {
        return (string) __('seo.checks.'.$key, $replace, $this->locale);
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
