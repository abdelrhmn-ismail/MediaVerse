<?php

declare(strict_types=1);

namespace Modules\Pages\Services;

use Modules\Pages\Enums\PageStatus;
use Modules\Pages\Repositories\Contracts\PageRepositoryInterface;

/**
 * The pages that tell readers how the site works (trust signals, very important for finance):
 * an editorial policy and an AI disclosure (how articles are produced and checked). They are
 * created as drafts from a plain template with the site's name, for the owner to read, adjust
 * and publish. Corrections are listed on /corrections (Articles module).
 */
class TrustPagesService
{
    public function __construct(
        protected PageRepositoryInterface $pages,
        protected PageService $pageService,
    ) {
    }

    /** Creates the trust pages the site does not have yet (as drafts). Returns how many. */
    public function create(): int
    {
        $created = 0;

        foreach ($this->templates((string) (tenant('name') ?? 'This site')) as $slug => $page) {
            if ($this->pages->slugExists($slug)) {
                continue;
            }

            $this->pageService->create(['title' => $page['title'], 'slug' => $slug, 'body' => $page['body'], 'status' => PageStatus::Draft]);
            $created++;
        }

        return $created;
    }

    /** @return array<string, array{title: string, body: string}> */
    protected function templates(string $site): array
    {
        $site = e($site);

        return [
            'editorial-policy' => [
                'title' => 'Editorial policy',
                'body' => "<p>{$site} publishes news and explainers for everyday readers. This page explains how we choose, write, check and correct what we publish.</p>"
                    .'<h2>What we cover</h2><p>We cover the stories our readers need to know about, chosen for their news value and their use to readers, not for the clicks they might bring.</p>'
                    .'<h2>Sources</h2><p>Every article is based on public sources, which are listed at the end of the article. We say where each fact comes from, we quote people word for word, and we never publish a claim we cannot attribute.</p>'
                    .'<h2>Accuracy and corrections</h2><p>When we get something wrong, we correct it in the article with a dated note and list it on our <a href="/corrections">corrections page</a>.</p>'
                    .'<h2>Independence</h2><p>Our articles are for information only and are not advice. Advertising never decides what we write.</p>'
                    .'<h2>Contact</h2><p>Spotted a mistake or have a question about our coverage? Contact the editors through the contact details on this site.</p>',
            ],
            'how-we-use-ai' => [
                'title' => 'How we use AI',
                'body' => "<p>{$site} uses AI tools to help produce some of its articles. This page explains how, and how we check the result.</p>"
                    .'<h2>How articles are produced</h2><p>Our newsroom finds stories from public news sources and data. AI tools read the sources, take notes and draft the article from those notes only. Articles built from market data use figures taken directly from our data provider.</p>'
                    .'<h2>How articles are checked</h2><p>Every draft is checked before publication: a second AI model compares each claim with the notes, numbers are checked against live data, passages too close to a source are rewritten, and articles on sensitive topics always wait for an editor.</p>'
                    .'<h2>Who is responsible</h2><p>Our editors set the rules the newsroom follows, review articles and are responsible for everything we publish. Articles produced this way are signed by our desk.</p>'
                    .'<h2>Corrections</h2><p>Mistakes are corrected openly and listed on our <a href="/corrections">corrections page</a>.</p>',
            ],
        ];
    }
}
