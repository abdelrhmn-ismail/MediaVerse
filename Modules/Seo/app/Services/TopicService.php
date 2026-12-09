<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Articles\Repositories\Contracts\TagRepositoryInterface;
use Modules\Core\Enums\SiteNiche;
use Modules\Core\Support\ContentCache;
use Modules\Markets\Repositories\Contracts\MarketInstrumentRepositoryInterface;
use Modules\Markets\Services\MarketService;
use Modules\Newsroom\Services\AiService;
use Modules\Newsroom\Support\HtmlCleaner;
use Modules\Seo\Models\Topic;
use Modules\Seo\Repositories\Contracts\TopicRepositoryInterface;

/**
 * Topic hub pages (/topic/{slug}): the subjects a site covers most (Bitcoin, the Fed, Nvidia...).
 * Each has a short evergreen intro, a live price when it has a Markets symbol, and the latest
 * articles whose headline names one of its terms or that carry a tag of that name.
 * Only built where there is real coverage: suggestions need MIN_ARTICLES live articles, and a page
 * with fewer is kept out of search results and the sitemap.
 */
class TopicService
{
    public const MIN_ARTICLES = 5;

    public const PER_PAGE = 20;

    /** @var Collection<int, Topic>|null active topics, read once per request */
    protected ?Collection $active = null;

    public function __construct(
        protected TopicRepositoryInterface $topics,
        protected ArticleRepositoryInterface $articles,
        protected TagRepositoryInterface $tags,
        protected MarketService $markets,
        protected MarketInstrumentRepositoryInterface $instruments,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): Topic
    {
        /** @var Topic $topic */
        $topic = $this->topics->create($this->validated($input));
        ContentCache::flush();

        return $topic;
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function update(Topic $topic, array $input): Topic
    {
        /** @var Topic $topic */
        $topic = $this->topics->update($topic, $this->validated($input, $topic));
        ContentCache::flush();

        return $topic;
    }

    public function delete(Topic $topic): void
    {
        $this->topics->delete($topic);
        ContentCache::flush();
    }

    /**
     * Adds the site's most used tags (on MIN_ARTICLES or more live articles) as topics, switched
     * off until an editor checks them. Returns how many were added.
     */
    public function suggest(int $limit = 20): int
    {
        $added = 0;

        foreach ($this->tags->mostUsedLive(self::MIN_ARTICLES, $limit) as $tag) {
            if ($this->topics->slugExists($tag['slug'])) {
                continue;
            }

            $this->topics->create(['name' => $tag['name'], 'slug' => $tag['slug'], 'terms' => [$tag['name']], 'is_active' => false]);
            $added++;
        }

        return $added;
    }

    /** The AI writes a short evergreen intro (saved on the topic; an editor reads it before switching it on). */
    public function writeIntro(Topic $topic): Topic
    {
        $site = tenant();
        $niche = $site?->niche instanceof SiteNiche ? $site->niche->englishLabel() : 'news';

        $result = app(AiService::class)->json(
            'topic',
            "You write short, evergreen introductions for topic pages of an English {$niche} news site, in American English.",
            "Topic: {$topic->name}\n"
            .'Write 2 short paragraphs (100 to 160 words in all): what it is and why readers follow it. '
            .'Timeless facts only: no prices, no figures that change, no dates of recent events, no predictions, no advice. '
            .'Return JSON: {"intro_html": "<p>...</p><p>...</p>"}. Only p, strong and em tags.',
            800,
        );

        $intro = HtmlCleaner::clean((string) ($result->data['intro_html'] ?? ''));

        if (HtmlCleaner::words($intro) < 40) {
            throw ValidationException::withMessages(['intro' => __('seo.errors.intro_failed')]);
        }

        /** @var Topic $topic */
        $topic = $this->topics->update($topic, ['intro' => $intro]);
        ContentCache::flush();

        return $topic;
    }

    public function findActive(string $slug): ?Topic
    {
        return $this->topics->findActiveBySlug($slug);
    }

    public function articles(Topic $topic): LengthAwarePaginator
    {
        return $this->articles->paginateLiveForTopic($topic->matchTerms(), self::PER_PAGE);
    }

    public function articleCount(Topic $topic): int
    {
        return $this->articles->countLiveForTopic($topic->matchTerms());
    }

    /** Enough coverage to be in search results and the sitemap. */
    public function isIndexable(Topic $topic): bool
    {
        return $this->articleCount($topic) >= self::MIN_ARTICLES;
    }

    /** @return Collection<int, Topic> active topics with enough coverage, for the sitemap */
    public function forSitemap(): Collection
    {
        return $this->topics->active()->filter(fn (Topic $topic): bool => $this->isIndexable($topic))->values();
    }

    /**
     * The live price of the topic's Markets symbol (null when there is none or markets are off).
     *
     * @return array<string, mixed>|null
     */
    public function quote(Topic $topic): ?array
    {
        if ($topic->market_symbol === null || ! $this->markets->isEnabled()) {
            return null;
        }

        $instrument = $this->instruments->findBySymbol($topic->market_symbol);

        return $instrument !== null && $instrument->hasQuote() ? $this->markets->item($instrument) + ['isDemo' => $this->markets->isDemo()] : null;
    }

    /**
     * Active topics an article belongs to: a term in its headline (whole word) or one of its tags.
     *
     * @return list<Topic>
     */
    public function matching(Article $article): array
    {
        $this->active ??= $this->topics->active();
        $tags = array_map('mb_strtolower', $article->tags()->pluck('name')->all());
        $found = [];

        foreach ($this->active as $topic) {
            foreach ($topic->matchTerms() as $term) {
                if (in_array(mb_strtolower($term), $tags, true) || preg_match('/\b'.preg_quote($term, '/').'\b/iu', $article->title) === 1) {
                    $found[] = $topic;

                    break;
                }
            }
        }

        return $found;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{name: string, slug: string, terms: list<string>, intro: string|null, market_symbol: string|null, is_active: bool}
     *
     * @throws ValidationException
     */
    protected function validated(array $input, ?Topic $current = null): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $data = [
            'name' => $name,
            'slug' => Str::slug((string) (($input['slug'] ?? null) ?: $name)),
            'terms' => array_values(array_filter(array_map(static fn ($t): string => Str::limit(trim((string) $t), 60, ''), (array) ($input['terms'] ?? [])))),
            'intro' => filled($input['intro'] ?? null) ? HtmlCleaner::clean((string) $input['intro']) : null,
            'market_symbol' => filled($input['market_symbol'] ?? null) ? Str::upper(trim((string) $input['market_symbol'])) : null,
            'is_active' => (bool) ($input['is_active'] ?? false),
        ];

        Validator::make($data, [
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:100'],
            'terms' => ['array', 'max:10'],
            'market_symbol' => ['nullable', 'string', 'max:40'],
        ])->validate();

        if ($this->topics->slugExists($data['slug'], $current?->id)) {
            throw ValidationException::withMessages(['slug' => __('seo.errors.topic_exists')]);
        }

        return $data;
    }
}
