<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Illuminate\Support\Str;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;
use Modules\Newsroom\Support\Headline;
use Throwable;

/**
 * Finds the day's stories for the current site, for free (the trend radar):
 *   1. reads the site's news feeds and Google Trends "Trending now" for the site's countries;
 *   2. groups items about the same story (shared headline words);
 *   3. matches them with stories already found (adds the new items) and with the site's own
 *      articles (already covered: skipped);
 *   4. asks the AI once how well each new story fits the site (0-10; off-topic ones are skipped);
 *   5. scores each story for the planner: fresh, how many outlets, how fast it grows (outlets
 *      with an item in the last two hours), how much people look it up (Google Trends volume,
 *      Wikipedia views, the site's own searches) and fit. A fast-growing story is marked rising.
 */
class DiscoveryService
{
    /** Feed items older than this are not news any more. */
    public const LOOKBACK_HOURS = 36;

    /** New items are matched with stories and articles of the last days. */
    public const MATCH_DAYS = 3;

    /** A found story not seen again for this long is dropped. */
    public const STALE_HOURS = 48;

    /** At most this many new stories are rated by the AI per run (the best first). */
    public const MAX_RATED = 60;

    /** Stories rated below this fit are skipped as off-topic. */
    public const MIN_FIT = 5;

    /** Items kept per story. */
    public const MAX_SIGNALS = 15;

    /** Growth counts outlets with an item this recent. */
    public const GROWTH_HOURS = 2;

    /** A story is rising when at least this many outlets covered it in the last GROWTH_HOURS... */
    public const RISING_GROWTH = 3;

    /** ...and its fit (when rated) is at least this. */
    public const RISING_FIT = 6;

    public function __construct(
        protected FeedService $feeds,
        protected TrendsService $trends,
        protected AiService $ai,
        protected NewsroomService $newsroom,
        protected StoryRepositoryInterface $stories,
        protected ArticleRepositoryInterface $articles,
        protected CategoryRepositoryInterface $categories,
        protected InterestService $interest,
    ) {
    }

    /**
     * @return array{items: int, stories: int, new: int, updated: int, covered: int, off_topic: int, dropped: int, rated: bool}
     */
    public function discover(): array
    {
        $since = now()->subDays(self::MATCH_DAYS);
        $clusters = $this->cluster($this->collect());

        $known = $this->stories->seenSince($since)->map(fn (Story $story): array => [
            'story' => $story,
            'members' => $this->membersOf($story),
        ])->all();

        $covered = array_map(Headline::words(...), $this->articles->titlesSince($since));
        $terms = $this->interest->terms();
        $merged = [];

        $summary = ['items' => array_sum(array_map(static fn (array $c): int => count($c['signals']), $clusters)), 'stories' => count($clusters), 'new' => 0, 'updated' => 0, 'covered' => 0, 'off_topic' => 0, 'dropped' => 0, 'rated' => false];
        $fresh = [];

        foreach ($clusters as $cluster) {
            $story = $this->matchStory($cluster, $known) ?? $this->stories->findByFingerprint(Headline::fingerprint($cluster['words']));

            if ($story !== null) {
                $this->merge($story, $cluster, $terms);
                $merged[$story->id] = true;
                $summary['updated']++;

                continue;
            }

            $cluster['covered'] = $this->coveredBy($cluster, $covered);

            // New reporting on a story the site already published goes to that story (an update, not a second article).
            if ($cluster['covered'] !== null && ($owner = $this->stories->findByArticle($cluster['covered'])) !== null) {
                $this->merge($owner, $cluster, $terms);
                $merged[$owner->id] = true;
                $summary['updated']++;

                continue;
            }

            $cluster['growth'] = self::growthOf($cluster['signals']);
            $cluster['interest'] = InterestService::interestOf(array_merge(...$cluster['members']), $terms);
            $fresh[] = $cluster;
        }

        // The AI rates only stories that could be written: not covered, not banned.
        usort($fresh, fn (array $a, array $b): int => $this->score($b, null) <=> $this->score($a, null));
        $toRate = array_values(array_filter($fresh, fn (array $c): bool => $c['covered'] === null && $this->bannedTopic($c['title']) === null));

        // Stories found earlier while no AI answered are rated now too.
        $unrated = array_values(array_filter(array_column($known, 'story'), static fn (Story $story): bool => $story->status === StoryStatus::New && $story->niche_fit === null));
        $toRate = array_slice([...$toRate, ...array_map(static fn (Story $story): array => ['title' => $story->title], $unrated)], 0, self::MAX_RATED);

        $fits = $this->rate($toRate);
        $summary['rated'] = $fits !== [] || $toRate === [];

        foreach ($unrated as $story) {
            if (isset($fits[$story->title])) {
                $this->applyFit($story, $fits[$story->title]);
            }
        }

        $fingerprints = [];

        foreach ($fresh as $cluster) {
            $fingerprint = Headline::fingerprint($cluster['words']);

            if (isset($fingerprints[$fingerprint])) {
                continue;
            }

            $fingerprints[$fingerprint] = true;
            $fit = $fits[$cluster['title']] ?? null;
            [$status, $reason] = $this->verdict($cluster, $fit);
            $score = $this->score($cluster, $fit);

            $this->stories->create([
                'fingerprint' => $fingerprint,
                'title' => Str::limit($cluster['title'], 250, ''),
                'url' => $cluster['signals'][0]['url'] ?? null,
                'source_name' => $cluster['signals'][0]['site'] ?? null,
                'found_at' => now(),
                'last_seen_at' => now(),
                'source_published_at' => $cluster['newest'] > 0 ? date('Y-m-d H:i:s', $cluster['newest']) : null,
                'signals' => array_slice($cluster['signals'], 0, self::MAX_SIGNALS),
                'source_count' => count($cluster['sites']),
                'search_volume' => $cluster['volume'],
                'growth' => $cluster['growth'],
                'interest' => $cluster['interest'],
                'rising_at' => $status === StoryStatus::New && self::isRising($cluster['growth'], $fit) ? now() : null,
                'niche_fit' => $fit,
                'score' => $score,
                'status' => $status,
                'error' => $reason,
            ]);

            $summary[match (true) {
                $status === StoryStatus::New => 'new',
                $cluster['covered'] !== null => 'covered',
                default => 'off_topic',
            }]++;
        }

        // Stories that got no new item this run slow down: their growth and score are worked out again.
        foreach (array_column($known, 'story') as $story) {
            if (! isset($merged[$story->id]) && $story->growth > 0) {
                $this->rescore($story);
            }
        }

        $summary['dropped'] = $this->stories->skipUnseenSince(now()->subHours(self::STALE_HOURS), 'No longer in the news.');

        return $summary;
    }

    /** Stores the AI's fit for a story found earlier, scores it again, and skips it when off-topic. */
    protected function applyFit(Story $story, int $fit): void
    {
        $this->stories->update($story, [
            'niche_fit' => $fit,
            'score' => $this->score($this->storyCluster($story), $fit),
            ...($fit < self::MIN_FIT ? ['status' => StoryStatus::Skipped, 'error' => "Off-topic for the site (fit {$fit}/10)."] : []),
            ...($fit >= self::MIN_FIT && $story->rising_at === null && self::isRising((int) $story->growth, $fit) ? ['rising_at' => now()] : []),
        ]);
    }

    /** Growth and score of a known story from its own items (it got nothing new this run). */
    protected function rescore(Story $story): void
    {
        $growth = self::growthOf((array) $story->signals);
        $cluster = ['growth' => $growth] + $this->storyCluster($story);

        $this->stories->update($story, ['growth' => $growth, 'score' => $this->score($cluster, $story->niche_fit)]);
    }

    /**
     * The scoring fields of a stored story.
     *
     * @return array{sites: array<string, true>, volume: int, newest: int, growth: int, interest: int}
     */
    protected function storyCluster(Story $story): array
    {
        return [
            'sites' => array_fill_keys(array_unique(array_map(static fn (array $s): string => mb_strtolower((string) $s['site']), (array) $story->signals)), true),
            'volume' => (int) $story->search_volume,
            'newest' => $story->source_published_at?->getTimestamp() ?? 0,
            'growth' => (int) $story->growth,
            'interest' => (int) $story->interest,
        ];
    }

    /**
     * Outlets with an item in the last GROWTH_HOURS: how fast the story spreads right now.
     *
     * @param  list<array<string, mixed>>  $signals
     */
    public static function growthOf(array $signals): int
    {
        $since = time() - self::GROWTH_HOURS * 3600;
        $sites = [];

        foreach ($signals as $signal) {
            $time = isset($signal['time']) ? strtotime((string) $signal['time']) : false;

            if ($time !== false && $time >= $since) {
                $sites[mb_strtolower((string) ($signal['site'] ?? ''))] = true;
            }
        }

        return min(255, count($sites));
    }

    public static function isRising(int $growth, ?int $fit): bool
    {
        return $growth >= self::RISING_GROWTH && ($fit === null || $fit >= self::RISING_FIT);
    }

    /** An editor drops a found story ("not for us"). */
    public function skip(Story $story): void
    {
        $this->stories->update($story, ['status' => StoryStatus::Skipped, 'error' => 'Skipped by an editor.']);
    }

    /** An editor brings a skipped story back to the list. */
    public function restore(Story $story): void
    {
        $this->stories->update($story, ['status' => StoryStatus::New, 'error' => null, 'last_seen_at' => now()]);
    }

    /**
     * Every recent item: the site's feeds, and Google Trends for each of the site's countries
     * (each trend with its news articles).
     *
     * @return list<array{title: string, url: string, site: string, time: int, kind: string, volume?: int, trend?: string}>
     */
    protected function collect(): array
    {
        $items = [];
        $oldest = now()->subHours(self::LOOKBACK_HOURS)->getTimestamp();

        if (config('newsroom.discovery.google_trends', true)) {
            $seen = [];

            foreach ($this->newsroom->regions() as $region) {
                foreach ($this->trends->trending($region) as $trend) {
                    foreach ($trend['news'] as $news) {
                        if (isset($seen[$news['url']])) {
                            continue;
                        }

                        $seen[$news['url']] = true;
                        $items[] = ['title' => $news['title'], 'url' => $news['url'], 'site' => $news['site'], 'time' => $trend['time'], 'kind' => 'trends', 'volume' => $trend['volume'], 'trend' => $trend['term'], 'region' => $region];
                    }
                }
            }
        }

        foreach ($this->feeds->items() as $item) {
            // Items without a date are kept: some feeds leave it out.
            if ($item['time'] === 0 || $item['time'] >= $oldest) {
                $items[] = ['title' => $item['title'], 'url' => $item['link'], 'site' => $item['site'], 'time' => $item['time'], 'kind' => 'rss'];
            }
        }

        return $items;
    }

    /**
     * Groups items about the same story. Trend items come first, so a story that people search
     * for keeps its trend's search volume.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array{title: string, words: list<string>, members: list<list<string>>, signals: list<array<string, mixed>>, sites: array<string, true>, volume: int, newest: int}>
     */
    protected function cluster(array $items): array
    {
        $clusters = [];

        foreach ($items as $item) {
            $words = Headline::words($item['title']);
            $trendWords = isset($item['trend']) ? Headline::words($item['trend']) : [];

            if ($words === []) {
                continue;
            }

            $index = null;

            foreach ($clusters as $i => $cluster) {
                // Items of one trend always belong together.
                if (isset($item['trend']) && ($cluster['trend'] ?? null) === $item['trend']) {
                    $index = $i;
                    break;
                }

                foreach ($cluster['members'] as $member) {
                    if (Headline::sameStory($words, $member)) {
                        $index = $i;
                        break 2;
                    }
                }
            }

            $signal = ['title' => Str::limit($item['title'], 300, ''), 'url' => $item['url'], 'site' => $item['site'], 'time' => $item['time'] > 0 ? date('c', $item['time']) : null, 'kind' => $item['kind']];

            if ($index === null) {
                $clusters[] = [
                    'title' => $item['title'],
                    'words' => $words,
                    'members' => array_values(array_filter([$words, $trendWords])),
                    'signals' => [$signal],
                    'sites' => [mb_strtolower($item['site']) => true],
                    'volume' => (int) ($item['volume'] ?? 0),
                    'newest' => $item['time'],
                    'trend' => $item['trend'] ?? null,
                ];

                continue;
            }

            $cluster = &$clusters[$index];

            if (! in_array($item['url'], array_column($cluster['signals'], 'url'), true)) {
                $cluster['members'][] = $words;
                $cluster['signals'][] = $signal;
                $cluster['sites'][mb_strtolower($item['site'])] = true;
            }

            $cluster['volume'] = max($cluster['volume'], (int) ($item['volume'] ?? 0));
            $cluster['newest'] = max($cluster['newest'], $item['time']);
            unset($cluster);
        }

        return $clusters;
    }

    /**
     * @param  array<string, mixed>  $cluster
     * @param  list<array{story: Story, members: list<list<string>>}>  $known
     */
    protected function matchStory(array $cluster, array $known): ?Story
    {
        foreach ($known as $entry) {
            foreach ($entry['members'] as $member) {
                foreach ($cluster['members'] as $words) {
                    if (Headline::sameStory($words, $member)) {
                        return $entry['story'];
                    }
                }
            }
        }

        return null;
    }

    /** @return list<list<string>> word lists of the story's title and items */
    protected function membersOf(Story $story): array
    {
        $titles = [$story->title, ...array_column((array) $story->signals, 'title')];

        return array_values(array_filter(array_map(Headline::words(...), $titles)));
    }

    /**
     * Adds the new items to a story found earlier, and scores it again.
     *
     * @param  array<string, mixed>  $cluster
     */
    /** @param  list<array{term: string, words: list<string>, views: int, kind: string}>  $terms */
    protected function merge(Story $story, array $cluster, array $terms = []): void
    {
        $signals = (array) $story->signals;
        $urls = array_column($signals, 'url');

        foreach ($cluster['signals'] as $signal) {
            if (! in_array($signal['url'], $urls, true)) {
                $signals[] = $signal;
            }
        }

        // The newest items stay when there are too many (follow-ups of published articles read them).
        $signals = array_slice($signals, -self::MAX_SIGNALS);
        $sites = array_unique(array_map(static fn (array $s): string => mb_strtolower((string) $s['site']), $signals));
        $merged = [
            'sites' => array_fill_keys($sites, true),
            'volume' => max((int) $story->search_volume, $cluster['volume']),
            'newest' => max($story->source_published_at?->getTimestamp() ?? 0, $cluster['newest']),
            'growth' => self::growthOf($signals),
            'interest' => max((int) $story->interest, InterestService::interestOf(array_merge(...$this->membersOf($story), ...$cluster['members']), $terms)),
        ];
        $rising = $story->rising_at === null && $story->status === StoryStatus::New && self::isRising($merged['growth'], $story->niche_fit);

        $this->stories->update($story, [
            'signals' => $signals,
            'source_count' => count($sites),
            'search_volume' => $merged['volume'],
            'growth' => $merged['growth'],
            'interest' => $merged['interest'],
            'source_published_at' => $merged['newest'] > 0 ? date('Y-m-d H:i:s', $merged['newest']) : null,
            'last_seen_at' => now(),
            'score' => $this->score($merged, $story->niche_fit),
            ...($rising ? ['rising_at' => now()] : []),
        ]);
    }

    /**
     * @param  array<string, mixed>  $cluster
     * @param  array<int, list<string>>  $covered  article id => headline words
     */
    protected function coveredBy(array $cluster, array $covered): ?int
    {
        foreach ($covered as $id => $words) {
            foreach ($cluster['members'] as $member) {
                if (Headline::sameStory($member, $words)) {
                    return $id;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $cluster
     * @return array{0: StoryStatus, 1: string|null}
     */
    protected function verdict(array $cluster, ?int $fit): array
    {
        if ($cluster['covered'] !== null) {
            return [StoryStatus::Skipped, 'Already covered (article #'.$cluster['covered'].').'];
        }

        if (($banned = $this->bannedTopic($cluster['title'])) !== null) {
            return [StoryStatus::Skipped, "Banned topic: {$banned}."];
        }

        if ($fit !== null && $fit < self::MIN_FIT) {
            return [StoryStatus::Skipped, "Off-topic for the site (fit {$fit}/10)."];
        }

        return [StoryStatus::New, null];
    }

    protected function bannedTopic(string $title): ?string
    {
        foreach ($this->newsroom->bannedTopics() as $topic) {
            if ($topic !== '' && str_contains(mb_strtolower($title), mb_strtolower($topic))) {
                return $topic;
            }
        }

        return null;
    }

    /**
     * 0-100: fresh (25), outlets covering it (20), growth: outlets in the last two hours (20),
     * interest: Google Trends volume, Wikipedia views or the site's own searches (20), fit with
     * the site (15; 7 when not rated yet).
     *
     * @param  array{sites: array<string, true>, volume: int, newest: int, growth?: int, interest?: int}  $cluster
     */
    public function score(array $cluster, ?int $fit): int
    {
        $hours = $cluster['newest'] > 0 ? (time() - $cluster['newest']) / 3600 : 24;

        $fresh = match (true) {
            $hours <= 3 => 25,
            $hours <= 6 => 20,
            $hours <= 12 => 13,
            $hours <= 24 => 7,
            default => 2,
        };

        $outlets = min(count($cluster['sites']), 5) * 4;
        $growth = min(20, (int) ($cluster['growth'] ?? 0) * 5);
        $volume = (int) $cluster['volume'];
        $views = (int) ($cluster['interest'] ?? 0);
        $interest = max(
            $volume > 0 ? min(20, 8 + (int) round(log10(max(100, $volume)) * 2.5)) : 0,
            $views > 0 ? min(20, 4 + (int) round(log10(max(100, $views)) * 2.5)) : 0,
        );
        $niche = $fit === null ? 7 : (int) round(max(0, min(10, $fit)) * 1.5);

        return min(100, $fresh + $outlets + $growth + $interest + $niche);
    }

    /**
     * One AI call: how well each story fits the site's readers (0-10). Empty when no AI answered:
     * the stories are then kept unrated.
     *
     * @param  list<array<string, mixed>>  $clusters
     * @return array<string, int> title => fit
     */
    protected function rate(array $clusters): array
    {
        if ($clusters === [] || ! $this->ai->isConfigured()) {
            return [];
        }

        $site = tenant();
        $niche = $site?->niche instanceof SiteNiche ? $site->niche->englishLabel() : 'news';
        $sections = $this->categories->allActive()->map(static fn ($category): string => $category->fullName())->take(40)->implode(', ');
        $banned = $this->newsroom->bannedTopics();

        $list = '';
        foreach ($clusters as $i => $cluster) {
            $list .= ($i + 1).'. '.Str::limit($cluster['title'], 160)."\n";
        }

        try {
            $result = $this->ai->json(
                'discover',
                'You are the editor-in-chief of '.($site?->name ?? 'a news site').", an English {$niche} news site. You decide which stories fit its readers.",
                ($sections !== '' ? "The site's sections: {$sections}.\n" : '')
                .($banned !== [] ? 'The site never covers: '.implode(', ', $banned).".\n" : '')
                ."\nStories:\n{$list}\n"
                .'Rate how well each story fits this site\'s readers, from 0 (unrelated) to 10 (core topic). '
                .'5 means related but not central. Celebrity, sport or local crime stories fit a '.$niche.' site only if they are clearly about its topic. '
                .'Return JSON: {"ratings": [{"n": 1, "fit": 7}]} with one entry per story.',
                // Reasoning models think before answering: leave them room.
                min(6000, 2000 + count($clusters) * 40),
            );
        } catch (Throwable) {
            return [];
        }

        $fits = [];

        foreach ((array) ($result->data['ratings'] ?? []) as $rating) {
            $n = (int) ($rating['n'] ?? 0);

            if (isset($clusters[$n - 1])) {
                $fits[$clusters[$n - 1]['title']] = max(0, min(10, (int) ($rating['fit'] ?? 0)));
            }
        }

        return $fits;
    }
}
