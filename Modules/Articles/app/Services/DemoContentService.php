<?php

declare(strict_types=1);

namespace Modules\Articles\Services;

use Modules\Core\Enums\MediaFolder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Category;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Authors\Services\AuthorService;
use Modules\Core\Support\SiteMedia;

/**
 * Generates realistic-looking demo content (authors, tags, articles with placeholder
 * images) for the current site, so themes can be built and tried locally.
 * Everything goes through the normal services, so all rules apply.
 */
class DemoContentService
{
    protected const AUTHORS = [
        ['Sarah Mitchell', 'Senior Markets Reporter'], ['David Chen', 'Economics Editor'], ['Amira Hassan', 'Staff Writer'],
        ['James O\'Connor', 'Contributing Editor'], ['Lina Farouk', 'Data Journalist'], ['Marcus Reed', 'Senior Correspondent'],
    ];

    /** Headline templates per niche; {n} = number, {p} = percent. */
    protected const HEADLINES = [
        'business' => [
            'Stocks rally as investors bet on {p}% rate cut', 'Gold climbs to a record as the dollar weakens', 'Bitcoin jumps {p}% after ETF inflows top ${n} million',
            'Oil slips as supply worries ease', 'Central bank holds rates steady and signals patience', 'Inflation cools to {p}%, lowest in two years',
            'Tech giants lead the market higher on AI optimism', 'Bank shares fall after weaker-than-expected earnings', 'Startup funding rebounds to ${n} million in the quarter',
            'Ethereum upgrade goes live: what changes for investors', 'Five dividend stocks analysts like right now', 'How to build an emergency fund that lasts',
            'Mortgage rates drop for a third straight week', 'Silver outperforms gold as industrial demand grows', 'Jobs report beats forecasts with {n},000 new jobs',
            'Merger talks lift shares {p}% in early trading', 'Forex: euro edges higher against the dollar', 'Retirement savings: the mistakes to avoid in your 40s',
            'Analysts raise year-end target for the S&P 500', 'Regulators propose new rules for crypto exchanges', 'Commodities slide as demand outlook dims',
            'Earnings preview: what to watch this week', 'Real estate prices steady as sales pick up', 'Chart of the day: the index nears a key level',
        ],
        'gaming' => [
            'New open-world RPG gets a release date', 'Review: a stunning sequel that plays it safe', 'Console sales jump {p}% after the price cut',
            'Patch {n}.0 brings ranked mode and new maps', 'Esports final draws {n} million viewers', 'Studio confirms remake of a cult classic',
            'Ten tips to survive your first night', 'Hardware review: the handheld everyone wants', 'Indie hit sells {n} million copies',
            'Guide: every secret ending explained', 'Mobile game tops the charts in {n} countries', 'Developer announces a free weekend',
            'Battle royale season {n} adds a new map and vehicles', 'Review: a cozy farming sim with surprising depth', 'Graphics card prices fall ahead of new launches',
            'Beginner guide: the best builds for your first run', 'Shooter franchise returns with a single-player campaign', 'Fighting game tournament crowns a new champion',
            'Streaming platform signs {n} top creators', 'Preview: an hour with the most anticipated horror game', 'Retro console revival sells out in minutes',
            'Speedrunner sets a new world record', 'Studio layoffs hit {n} developers', 'Upcoming games: the biggest releases this month',
        ],
        'news' => [
            'Leaders meet for talks on regional security', 'Election results: what we know so far', 'Storm forces thousands to leave their homes',
            'New study links sleep to heart health', 'Tech firm unveils its latest AI assistant', 'Football: late goal seals the title',
            'Parliament passes the new budget', 'Scientists report a breakthrough in battery design', 'Film festival opens with a record {n} premieres',
            'Health officials urge caution as cases rise {p}%', 'Tennis star wins a fifth major', 'City unveils plan for {n} new parks',
            'Heatwave breaks records across the region', 'Space agency confirms crewed mission date', 'Teachers welcome new curriculum changes',
            'Rail strike disrupts travel for {n},000 commuters', 'Museum returns ancient artefacts to their home country', 'New law aims to cut plastic waste by {p}%',
            'Doctors report success with a new cancer treatment', 'Explainer: what the trade deal means for you', 'Olympic team names its final squad',
            'Wildfire season starts early after a dry spring', 'Opinion: why local news matters more than ever', 'Week in pictures: the stories that shaped the week',
        ],
    ];

    /** Body sentences per niche; general ones are mixed in. */
    protected const SENTENCES = [
        'business' => [
            'Traders moved quickly to price in the change, pushing yields lower.',
            'Analysts said company earnings will be the next big test for the market.',
            'The central bank has signalled that it will move carefully from here.',
            'Investors rotated out of defensive stocks and into growth names.',
            'Volumes were above average as funds rebalanced ahead of the quarter end.',
            'Some strategists warn that valuations already reflect much of the good news.',
        ],
        'gaming' => [
            'Players were quick to share their first impressions online.',
            'The developer said more updates are planned over the coming months.',
            'Early reviews praise the art style and the soundtrack.',
            'Performance on older hardware remains a concern for some fans.',
            'The studio thanked the community for its feedback during the beta.',
            'Pre-orders opened on all major platforms at the same time.',
        ],
        'news' => [
            'Officials said more details would be shared at a press conference later today.',
            'Residents described a tense few hours as the situation unfolded.',
            'The government said the plan would be reviewed after six months.',
            'Opposition leaders called for a full and independent inquiry.',
            'Local groups have been working on the issue for several years.',
            'Witnesses said emergency services arrived within minutes.',
        ],
        'general' => [
            'The move came after weeks of speculation among observers.',
            'Experts expect the trend to continue over the coming months, though risks remain.',
            'The announcement surprised many, who had expected a slower pace.',
            'Several factors are behind the shift, including changing demand and new rules.',
            'Critics argue the change does not go far enough, while supporters call it a strong first step.',
            'The full impact may not be clear for some time.',
        ],
    ];

    protected const TAGS = [
        'business' => ['Analysis', 'Breaking', 'Explainer', 'Markets Live', 'Opinion', 'Data', 'Weekly Wrap', 'Investing Guide'],
        'gaming' => ['Review', 'Guide', 'Esports', 'Preview', 'Hardware', 'Indie', 'Patch Notes', 'Opinion'],
        'news' => ['Analysis', 'Breaking', 'Explainer', 'Interview', 'Opinion', 'In Pictures', 'Live', 'Fact Check'],
    ];

    public function __construct(
        protected ArticleService $articles,
        protected TagService $tags,
        protected AuthorService $authors,
        protected CategoryRepositoryInterface $categories,
    ) {
    }

    /** Returns how many articles were created. */
    public function generate(string $niche, int $count): int
    {
        $headlines = self::HEADLINES[$niche] ?? self::HEADLINES['news'];
        $categories = $this->categories->tree(activeOnly: true)
            ->flatMap(fn (Category $root) => $root->children->isEmpty() ? [$root] : $root->children->all())
            ->values();

        if ($categories->isEmpty()) {
            return 0;
        }

        $authors = collect(self::AUTHORS)->map(fn (array $a) => $this->authors->create([
            'name' => $a[0], 'job_title' => $a[1], 'is_active' => true,
            'bio' => "{$a[0]} covers the biggest stories of the day and has written for the site since 2022.",
        ]));

        $sentences = array_merge(self::SENTENCES[$niche] ?? [], self::SENTENCES['general']);
        $tagIds = collect(self::TAGS[$niche] ?? self::TAGS['news'])
            ->map(fn (string $name) => $this->tags->create(['name' => $name])->id);

        for ($i = 0; $i < $count; $i++) {
            $title = strtr($headlines[$i % count($headlines)], ['{n}' => (string) random_int(2, 900), '{p}' => (string) (random_int(5, 95) / 10)]);
            $title = $i >= count($headlines) ? $title.' — '.['update', 'analysis', 'what it means', 'key takeaways'][$i % 4] : $title;
            $category = $categories[$i % $categories->count()];

            $this->articles->create([
                'title' => $title,
                'excerpt' => implode(' ', Arr::random($sentences, 2)),
                'body' => $this->body($sentences),
                'category_id' => $category->id,
                'author_id' => $authors->random()->id,
                'status' => ArticleStatus::Published,
                'published_at' => $i < 2 ? now()->subMinutes(random_int(5, 600)) : now()->subMinutes(random_int(10, 60 * 24 * 20)),
                'is_featured' => $i < 5,
                'is_breaking' => $i < 2,
                'featured_image' => $this->placeholderImage($title, $category->color ?: '#1e3a8a'),
                'featured_image_alt' => $title,
                'tags' => $tagIds->random(2)->all(),
            ]);
        }

        return $count;
    }

    /** @param  list<string>  $sentences */
    protected function body(array $sentences): string
    {
        $paragraph = fn () => '<p>'.implode(' ', Arr::random($sentences, 4)).'</p>';

        return $paragraph().$paragraph()
            .'<h2>What happened</h2>'.$paragraph().$paragraph()
            .'<blockquote><p>“'.Arr::random($sentences).'”</p></blockquote>'
            .'<h2>Why it matters</h2>'.$paragraph()
            .'<ul><li>'.implode('</li><li>', Arr::random($sentences, 3)).'</li></ul>'
            .'<h2>What comes next</h2>'.$paragraph().$paragraph();
    }

    /**
     * A simple abstract cover (1200×675, no text: themes print the title), drawn with GD and saved
     * through SiteMedia like any upload, so it ends up as WebP on the media disk.
     */
    protected function placeholderImage(string $title, string $color): string
    {
        $seed = crc32($title);
        [$r, $g, $b] = sscanf($color, '#%02x%02x%02x');
        $image = imagecreatetruecolor(1200, 675);

        // Diagonal-ish gradient from the niche colour to slate.
        for ($y = 0; $y < 675; $y++) {
            $t = $y / 674;
            imageline($image, 0, $y, 1199, $y, (int) imagecolorallocate(
                $image,
                (int) ($r + (15 - $r) * $t),
                (int) ($g + (23 - $g) * $t),
                (int) ($b + (42 - $b) * $t),
            ));
        }

        $cx = 300 + $seed % 700;
        $cy = 120 + ($seed >> 8) % 400;
        imagefilledellipse($image, $cx, $cy, 520, 520, (int) imagecolorallocatealpha($image, 255, 255, 255, 118));
        imagefilledellipse($image, 1200 - $cx, 675 - $cy, 280, 280, (int) imagecolorallocatealpha($image, 255, 255, 255, 121));

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();

        return SiteMedia::storeContents($png, MediaFolder::Articles, $title, 'image/png', 'png')->path;
    }
}
