<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Refresh;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Repositories\Contracts\RefreshRepositoryInterface;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;
use Modules\Newsroom\Support\Headline;
use Modules\Seo\Services\SearchConsoleReportService;

/**
 * Opportunities from the site's own Google searches (phase 19 step 2, Search Console):
 * - new article: a search with real impressions where even the site's best page ranks below 20
 *   becomes a story in today's plan (an explainer or a guide that answers it);
 * - add a section: a search where an article ranks 8–20 gets a section that answers it
 *   (RefreshService::addSection, reviewed in Content › Refreshes like a refresh).
 * Both are offered in SEO tools › Search Console, and done on their own each morning up to the
 * site's daily limits (Settings › Newsroom › Autopilot).
 */
class OpportunityService
{
    /** Lane of the stories planned from a search. */
    public const LANE = 'search';

    /** An article gets at most one section a month. */
    public const SECTION_DAYS = 30;

    public function __construct(
        protected SearchConsoleReportService $report,
        protected StoryRepositoryInterface $stories,
        protected RefreshRepositoryInterface $refreshes,
        protected ArticleRepositoryInterface $articles,
        protected PlannerService $planner,
        protected RefreshService $refreshService,
        protected NewsroomService $newsroom,
    ) {
    }

    /**
     * Searches worth a new article: not planned before and not already the headline of a live
     * article.
     *
     * @return list<array{query: string, impressions: int, position: float, path: string|null, article: Article|null}>
     */
    public function articleIdeas(int $limit = 10): array
    {
        $ideas = [];

        foreach ($this->report->weak(40) as $row) {
            if (count($ideas) >= $limit) {
                break;
            }

            $words = Headline::words($row['query']);

            if ($words === [] || $this->stories->findByFingerprint(self::fingerprint($row['query'])) !== null || $this->covered($words)) {
                continue;
            }

            $ideas[] = $row;
        }

        return $ideas;
    }

    /**
     * Searches an article ranks 8–20 for that it does not answer under a heading yet, one per
     * article; articles refreshed or given a section in the last month, and dated reports, are left out.
     *
     * @return list<array{query: string, impressions: int, position: float, path: string, article: Article}>
     */
    public function sectionIdeas(int $limit = 10, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $rows = array_values(array_filter($this->report->striking(60), static fn (array $row): bool => $row['article'] !== null));

        if ($rows === []) {
            return [];
        }

        $ids = array_values(array_unique(array_map(static fn (array $row): int => (int) $row['article']->id, $rows)));
        $skip = [
            ...$this->refreshes->articleIdsSince($now->subDays(self::SECTION_DAYS)),
            ...$this->stories->datedArticleIds($ids, RefreshService::DATED_LANES),
        ];
        $ideas = [];

        foreach ($rows as $row) {
            $id = (int) $row['article']->id;

            if (count($ideas) >= $limit || isset($ideas[$id]) || in_array($id, $skip, true) || $this->answered($row['article'], $row['query'])) {
                continue;
            }

            $ideas[$id] = $row;
        }

        return array_values($ideas);
    }

    /**
     * Puts a search in today's plan as an explainer (a guide for "how to" and "best" searches).
     *
     * @throws ValidationException
     */
    public function planArticle(string $query, int $impressions = 0, ?CarbonImmutable $now = null): Story
    {
        $query = trim(Str::limit(trim($query), 250, ''));
        $fingerprint = self::fingerprint($query);

        if ($query === '' || $this->stories->findByFingerprint($fingerprint) !== null) {
            throw ValidationException::withMessages(['query' => __('newsroom.errors.search_planned')]);
        }

        $type = preg_match('/^(how to|how do|best|top)\b/i', $query) === 1 ? ArticleType::Guide : ArticleType::Explainer;

        /** @var Story $story */
        $story = $this->stories->create([
            'fingerprint' => $fingerprint,
            'title' => Str::ucfirst($query),
            'source_name' => 'Google searches',
            'found_at' => now(),
            'status' => StoryStatus::New,
            'type' => $type,
            'lane' => self::LANE,
            'angle' => Str::limit('Readers search Google for "'.$query.'"'.($impressions > 0 ? " ({$impressions} impressions in 28 days)" : '').' and the site has no good page for it: answer that search fully and clearly.', 500, ''),
            'keywords' => [$query],
            'score' => 70,
        ]);

        return $this->planner->add($story, $now);
    }

    /** Writes a section for a search the article ranks 8–20 for (see RefreshService::addSection). */
    public function addSection(Article $article, string $query, float $position = 0, int $impressions = 0, ?int $adminUserId = null): Refresh
    {
        $detail = $position > 0
            ? "Ranks {$position} on Google for \"{$query}\" ({$impressions} impressions in 28 days): a section that answers it can bring it to page one."
            : "Asked for by an editor: a section for the Google search \"{$query}\".";

        return $this->refreshService->addSection($article, $query, $detail, $adminUserId);
    }

    /**
     * The morning run: new articles and sections up to the site's daily limits.
     *
     * @return array{planned: int, sections: int}
     */
    public function run(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $result = ['planned' => 0, 'sections' => 0];

        $articles = $this->newsroom->searchArticlesPerDay() - $this->stories->countInLane(self::LANE, $now);

        foreach ($articles > 0 ? $this->articleIdeas($articles) : [] as $idea) {
            $this->planArticle($idea['query'], $idea['impressions'], $now);
            $result['planned']++;
        }

        $sections = $this->newsroom->searchSectionsPerDay() - $this->refreshService->countSectionsSince($now->startOfDay());

        foreach ($sections > 0 ? $this->sectionIdeas($sections, $now) : [] as $idea) {
            $this->addSection($idea['article'], $idea['query'], $idea['position'], $idea['impressions']);
            $result['sections']++;
        }

        return $result;
    }

    public static function fingerprint(string $query): string
    {
        return sha1('search|'.mb_strtolower(trim($query)));
    }

    /** A live article whose headline has every word of the search. @param  list<string>  $words */
    protected function covered(array $words): bool
    {
        return $this->articles->liveWithTitleWords($words, 10)
            ->contains(static fn (Article $article): bool => array_diff($words, Headline::words($article->title)) === []);
    }

    /** The article already has a heading with every word of the search. */
    protected function answered(Article $article, string $query): bool
    {
        $words = Headline::words($query);

        if ($words === [] || preg_match_all('#<h[23]>(.*?)</h[23]>#is', (string) $article->body, $headings) === 0) {
            return false;
        }

        foreach ($headings[1] as $heading) {
            if (array_diff($words, Headline::words(strip_tags($heading))) === []) {
                return true;
            }
        }

        return false;
    }
}
