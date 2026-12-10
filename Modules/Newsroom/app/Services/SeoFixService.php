<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Core\Support\ContentCache;
use Modules\Newsroom\Enums\ReviewMode;
use Modules\Newsroom\Enums\SeoFixStatus;
use Modules\Newsroom\Models\SeoFix;
use Modules\Newsroom\Repositories\Contracts\SeoFixRepositoryInterface;
use Modules\Seo\Repositories\Contracts\ArticleLinkRepositoryInterface;
use Modules\Seo\Repositories\Contracts\SeoMetaRepositoryInterface;
use Modules\Seo\Services\InternalLinkService;
use Modules\Seo\Services\SeoAnalyzer;
use Modules\Seo\Services\SeoService;
use Throwable;

/**
 * The automatic SEO fixer (phase 19 step 7). It finds an article's SEO problems and fixes them:
 *  - meta title and description outside the lengths the SEO check wants, a missing focus
 *    keyword, a missing or too long excerpt, images without alt text: the AI writes these from
 *    the article itself (one call for all of them);
 *  - no links to other pages of the site, or no article linking to it: topic links and "Read
 *    also" lines are added without the AI (InternalLinkService).
 * A fix follows the site's review mode: it waits for an editor (SEO tools › SEO fixes), or is
 * applied on its own ("when confident": only when every problem got a fix that passes the SEO
 * check). Applying never changes the URL, the title or the updated date (SEO fixes are not
 * news), and is refused when the article was edited after the fix was written.
 */
class SeoFixService
{
    /** Problems the fixer knows. */
    public const KINDS = ['meta_title', 'meta_description', 'focus_keyword', 'excerpt', 'image_alt', 'links_out', 'orphan'];

    /** Problems the AI writes a fix for (the others need no AI). */
    public const AI_KINDS = ['meta_title', 'meta_description', 'focus_keyword', 'excerpt', 'image_alt'];

    public const EXCERPT_MIN = 50;

    public const EXCERPT_MAX = 300;

    public const ALT_MIN = 5;

    public const ALT_MAX = 125;

    /** Articles under this SEO score are looked at by the automatic run. */
    public const SCORE_BELOW = 80;

    /** An article gets one automatic fix in this many days. */
    public const AGAIN_DAYS = 30;

    /** Article text given to the AI. */
    public const TEXT_LIMIT = 6000;

    public function __construct(
        protected SeoFixRepositoryInterface $fixes,
        protected ArticleRepositoryInterface $articles,
        protected SeoMetaRepositoryInterface $seoMeta,
        protected ArticleLinkRepositoryInterface $links,
        protected InternalLinkService $internalLinks,
        protected SeoService $seo,
        protected AiService $ai,
        protected NewsroomService $newsroom,
    ) {
    }

    /**
     * The automatic run: the weakest live articles, up to the day's number.
     *
     * @return array{looked_at: int, written: int, applied: int, failed: int}
     */
    public function run(?int $limit = null, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $left = max(0, ($limit ?? $this->newsroom->seoFixesPerDay()) - $this->fixes->countSince($now->startOfDay(), true));
        $result = ['looked_at' => 0, 'written' => 0, 'applied' => 0, 'failed' => 0];

        if ($left === 0) {
            return $result;
        }

        $ids = $this->seoMeta->weakLiveArticleIds(self::SCORE_BELOW, $this->fixes->articleIdsSince($now->subDays(self::AGAIN_DAYS)), $left * 4);

        foreach ($this->articles->liveByIds($ids) as $article) {
            if ($result['written'] >= $left) {
                break;
            }

            $result['looked_at']++;

            if ($this->problems($article) === []) {
                continue;
            }

            try {
                $fix = $this->fix($article);
            } catch (ValidationException) {
                continue; // a fix already waits for an editor
            }

            $result['written']++;

            if ($fix->status === SeoFixStatus::Applied) {
                $result['applied']++;
            } elseif ($fix->status === SeoFixStatus::Failed) {
                $result['failed']++;
            }
        }

        return $result;
    }

    /**
     * The article's SEO problems the fixer knows (KINDS).
     *
     * @return list<string>
     */
    public function problems(Article $article): array
    {
        $seo = $article->seo;
        $title = trim((string) ($seo?->meta_title ?: $article->title));
        $description = trim((string) ($seo?->meta_description ?: $article->excerpt));
        $excerpt = trim((string) $article->excerpt);
        $problems = [];

        if (mb_strlen($title) < SeoAnalyzer::TITLE_MIN || mb_strlen($title) > SeoAnalyzer::TITLE_MAX) {
            $problems[] = 'meta_title';
        }

        if (mb_strlen($description) < SeoAnalyzer::DESCRIPTION_MIN || mb_strlen($description) > SeoAnalyzer::DESCRIPTION_MAX) {
            $problems[] = 'meta_description';
        }

        if (trim((string) $seo?->focus_keyword) === '') {
            $problems[] = 'focus_keyword';
        }

        if ($excerpt === '' || mb_strlen($excerpt) > self::EXCERPT_MAX) {
            $problems[] = 'excerpt';
        }

        if ((filled($article->featured_image) && trim((string) $article->featured_image_alt) === '') || self::imagesWithoutAlt((string) $article->body) !== []) {
            $problems[] = 'image_alt';
        }

        if ($this->internalLinks->linkedSlugs((string) $article->body) === [] && ! str_contains((string) $article->body, InternalLinkService::MORE_ON)) {
            $problems[] = 'links_out';
        }

        if ($article->isLive() && $this->links->linkersOf((int) $article->id) === []) {
            $problems[] = 'orphan';
        }

        return $problems;
    }

    /**
     * Writes the fix of one article (and applies it when the review mode lets it).
     *
     * @throws ValidationException when the article has nothing to fix or a fix already waits
     */
    public function fix(Article $article, ?int $adminUserId = null): SeoFix
    {
        if ($this->fixes->pendingFor((int) $article->id) !== null) {
            throw ValidationException::withMessages(['article' => __('newsroom.errors.seo_fix_waiting')]);
        }

        $problems = $this->problems($article);

        if ($problems === []) {
            throw ValidationException::withMessages(['article' => __('newsroom.errors.seo_nothing_to_fix')]);
        }

        $changes = [];
        $skipped = [];
        $model = null;
        $tokens = 0;
        $error = null;
        $asked = array_values(array_intersect($problems, self::AI_KINDS));

        if ($asked !== []) {
            try {
                $result = $this->ask($article, $asked);
                $model = $result->modelKey();
                $tokens = $result->reply->tokens();
                [$changes, $skipped] = $this->checked($article, $asked, $result->data);
            } catch (Throwable $e) {
                $error = Str::limit($e->getMessage(), 990, '');
                $skipped = array_map(static fn (string $k): string => "No AI answer for {$k}.", $asked);
            }
        }

        // Links need no AI: they are added when the fix is applied.
        foreach (array_intersect($problems, ['links_out', 'orphan']) as $kind) {
            $changes[$kind] = ['before' => null, 'after' => $kind === 'links_out' ? 'Links to its topic pages' : '"Read also" lines in related articles'];
        }

        /** @var SeoFix $fix */
        $fix = $this->fixes->create([
            'article_id' => $article->id,
            'status' => $changes === [] ? SeoFixStatus::Failed : SeoFixStatus::Pending,
            'problems' => $problems,
            'changes' => $changes,
            'skipped' => $skipped,
            'error' => $changes === [] ? ($error ?? 'The AI gave no usable fix.') : null,
            'model' => $model,
            'tokens' => $tokens,
            'admin_user_id' => $adminUserId,
        ]);

        if ($fix->status === SeoFixStatus::Pending && $adminUserId === null && $this->mayApplyOnItsOwn($fix)) {
            $this->apply($fix);
            $fix->refresh();
        }

        return $fix;
    }

    /**
     * Saves the fix on the article: SEO fields, excerpt and alt texts without changing its updated date,
     * then the links.
     *
     * @throws ValidationException
     */
    public function apply(SeoFix $fix, ?int $adminUserId = null): Article
    {
        $article = $fix->article;

        if ($fix->status !== SeoFixStatus::Pending || $article === null) {
            throw ValidationException::withMessages(['fix' => __('newsroom.errors.seo_fix_not_pending')]);
        }

        if ($article->updated_at !== null && $article->updated_at->gt($fix->created_at)) {
            throw ValidationException::withMessages(['fix' => __('newsroom.errors.seo_fix_outdated')]);
        }

        $changes = (array) $fix->changes;
        $fields = [];

        if (isset($changes['excerpt'])) {
            $fields['excerpt'] = (string) $changes['excerpt']['after'];
        }

        if (isset($changes['featured_image_alt'])) {
            $fields['featured_image_alt'] = (string) $changes['featured_image_alt']['after'];
        }

        if (isset($changes['body_alts'])) {
            $fields['body'] = self::addAlts((string) $article->body, (array) $changes['body_alts']['after']);
        }

        if ($fields !== []) {
            $this->articles->saveQuietly($article, $fields);
        }

        $seoChanges = array_intersect_key($changes, array_flip(['meta_title', 'meta_description', 'focus_keyword']));

        if ($seoChanges !== []) {
            $seo = $article->seo !== null ? $article->seo->only(SeoService::FIELDS) : [];

            foreach ($seoChanges as $field => $change) {
                $seo[$field] = (string) $change['after'];
            }

            $this->seo->saveFor($article, $seo);
        } else {
            $this->seo->rescore($article);
        }

        if (isset($changes['links_out'])) {
            $this->internalLinks->addTopicLinks($article);
            $this->internalLinks->index($article->refresh());
        }

        if (isset($changes['orphan'])) {
            $this->internalLinks->linkBack($article, InternalLinkService::BACKLINKS, olderOnly: false);
        }

        $this->fixes->update($fix, ['status' => SeoFixStatus::Applied, 'applied_at' => now(), 'admin_user_id' => $fix->admin_user_id ?? $adminUserId]);
        ContentCache::flush();

        return $article->refresh();
    }

    public function dismiss(SeoFix $fix): void
    {
        if ($fix->status === SeoFixStatus::Pending) {
            $this->fixes->update($fix, ['status' => SeoFixStatus::Dismissed]);
        }
    }

    public function countPending(): int
    {
        return $this->fixes->countPending();
    }

    /**
     * Images of the body that have no alt text (or an empty one), in order.
     *
     * @return list<string> their src
     */
    public static function imagesWithoutAlt(string $html): array
    {
        preg_match_all('/<img\b[^>]*>/i', $html, $tags);
        $list = [];

        foreach ($tags[0] as $tag) {
            if (preg_match('/\salt\s*=\s*"[^"]*\S[^"]*"/i', $tag) !== 1) {
                $list[] = preg_match('/\ssrc\s*=\s*"([^"]*)"/i', $tag, $m) === 1 ? $m[1] : '';
            }
        }

        return $list;
    }

    /**
     * Gives the images without alt text their new alt, in order (an existing empty alt is replaced).
     *
     * @param  list<string>  $alts
     */
    public static function addAlts(string $html, array $alts): string
    {
        $i = 0;

        return (string) preg_replace_callback('/<img\b[^>]*>/i', static function (array $m) use (&$i, $alts): string {
            $tag = $m[0];

            if (preg_match('/\salt\s*=\s*"[^"]*\S[^"]*"/i', $tag) === 1) {
                return $tag;
            }

            $alt = $alts[$i++] ?? '';

            if ($alt === '') {
                return $tag;
            }

            $tag = (string) preg_replace('/\salt\s*=\s*"\s*"/i', '', $tag);

            return (string) preg_replace('/^<img\b/i', '<img alt="'.e($alt).'"', $tag);
        }, $html);
    }

    /**
     * @param  list<string>  $asked
     */
    protected function ask(Article $article, array $asked): \Modules\Newsroom\Ai\AiResult
    {
        $images = self::imagesWithoutAlt((string) $article->body);
        $featured = filled($article->featured_image) && trim((string) $article->featured_image_alt) === '';
        $text = Str::limit(trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $article->body))), self::TEXT_LIMIT, '');
        $wants = [];

        foreach ($asked as $kind) {
            $wants[] = match ($kind) {
                'meta_title' => '"meta_title": the title shown on Google, '.SeoAnalyzer::TITLE_MIN.' to '.SeoAnalyzer::TITLE_MAX.' characters, the main search words first, true to the article',
                'meta_description' => '"meta_description": '.SeoAnalyzer::DESCRIPTION_MIN.' to '.SeoAnalyzer::DESCRIPTION_MAX.' characters that make a reader click, with the focus keyword',
                'focus_keyword' => '"focus_keyword": the 1 to 4 word search the article answers best (words that appear in the article)',
                'excerpt' => '"excerpt": a '.self::EXCERPT_MIN.' to '.self::EXCERPT_MAX.' character summary for article lists',
                'image_alt' => '"featured_image_alt"'.($featured ? '' : ' (null: it has one)').' and "body_image_alts" (one per image listed, in order): plain descriptions of what the picture most likely shows, '.self::ALT_MIN.' to '.self::ALT_MAX.' characters, no "image of"',
            };
        }

        return $this->ai->json(
            'seo_fix',
            'You are the SEO editor of '.(tenant('name') ?? 'a news site').'. You fix the search fields of an existing article. '
            .'Use ONLY what the article says; never invent facts, numbers or claims, and never promise what the article does not give.',
            "Article title: {$article->title}\n"
            .'Current meta title: '.($article->seo?->meta_title ?: '(none)')."\n"
            .'Current meta description: '.($article->seo?->meta_description ?: '(none)')."\n"
            .'Current focus keyword: '.($article->seo?->focus_keyword ?: '(none)')."\n"
            .'Current excerpt: '.($article->excerpt ?: '(none)')."\n"
            .($featured ? 'The main picture has no alt text (file: '.basename((string) $article->featured_image).").\n" : '')
            .($images !== [] ? "Pictures in the text without alt text, in order:\n".implode("\n", array_map(static fn (string $src, int $i): string => ($i + 1).'. '.basename($src), $images, array_keys($images)))."\n" : '')
            ."\nArticle text:\n{$text}\n\n"
            .'Return JSON with only these keys: '.implode('; ', $wants).'.',
            700,
            ['article_id' => $article->id],
        );
    }

    /**
     * The AI's answer, each field checked against the SEO rules; failing ones are left out.
     *
     * @param  list<string>  $asked
     * @param  array<string, mixed>  $data
     * @return array{0: array<string, array{before: mixed, after: mixed}>, 1: list<string>}
     */
    protected function checked(Article $article, array $asked, array $data): array
    {
        $clean = static fn (mixed $v): string => trim((string) preg_replace('/\s+/', ' ', strip_tags(is_scalar($v) ? (string) $v : '')));
        $text = Str::lower(strip_tags($article->title.' '.$article->body));
        $changes = [];
        $skipped = [];
        $between = static fn (string $v, int $min, int $max): bool => mb_strlen($v) >= $min && mb_strlen($v) <= $max;

        foreach ($asked as $kind) {
            if ($kind === 'image_alt') {
                continue;
            }

            $value = $clean($data[$kind] ?? '');
            $ok = match ($kind) {
                'meta_title' => $between($value, SeoAnalyzer::TITLE_MIN, SeoAnalyzer::TITLE_MAX),
                'meta_description' => $between($value, SeoAnalyzer::DESCRIPTION_MIN, SeoAnalyzer::DESCRIPTION_MAX),
                'focus_keyword' => $between($value, 2, 60) && str_word_count($value) <= 5 && str_contains($text, Str::lower($value)),
                'excerpt' => $between($value, self::EXCERPT_MIN, self::EXCERPT_MAX),
            };

            if (! $ok) {
                $skipped[] = "The AI's {$kind} did not pass the check: \"".Str::limit($value, 80).'"';

                continue;
            }

            $before = match ($kind) {
                'excerpt' => $article->excerpt,
                default => $article->seo?->{$kind},
            };
            $changes[$kind] = ['before' => $before, 'after' => $kind === 'focus_keyword' ? Str::lower($value) : $value];
        }

        if (in_array('image_alt', $asked, true)) {
            $altOk = static fn (string $v): bool => mb_strlen($v) >= self::ALT_MIN && mb_strlen($v) <= self::ALT_MAX;

            if (filled($article->featured_image) && trim((string) $article->featured_image_alt) === '') {
                $alt = $clean($data['featured_image_alt'] ?? '');
                $altOk($alt) ? $changes['featured_image_alt'] = ['before' => null, 'after' => $alt] : $skipped[] = 'No usable alt text for the main picture.';
            }

            $count = count(self::imagesWithoutAlt((string) $article->body));

            if ($count > 0) {
                $alts = array_map($clean, array_slice(array_values((array) ($data['body_image_alts'] ?? [])), 0, $count));
                $alts = array_map(static fn (string $a): string => $altOk($a) ? $a : '', $alts);

                if (array_filter($alts) !== []) {
                    $changes['body_alts'] = ['before' => null, 'after' => array_pad($alts, $count, '')];
                }

                if (count(array_filter($alts)) < $count) {
                    $skipped[] = 'Some pictures in the text got no usable alt text.';
                }
            }
        }

        return [$changes, $skipped];
    }

    protected function mayApplyOnItsOwn(SeoFix $fix): bool
    {
        return match ($this->newsroom->mode()) {
            ReviewMode::Review => false,
            ReviewMode::Confidence => (array) $fix->skipped === [],
            ReviewMode::Auto => true,
        };
    }
}
