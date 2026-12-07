<?php

declare(strict_types=1);

namespace Modules\Pages\Services;

use Modules\Articles\Models\Category;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Pages\Enums\MenuItemType;
use Modules\Pages\Enums\MenuLocation;
use Modules\Pages\Enums\PageStatus;
use Modules\Pages\Enums\PageTemplate;
use Modules\Pages\Repositories\Contracts\PageRepositoryInterface;

/**
 * Demo pages (About, Contact, Privacy policy, Terms of use) and menus for the current site:
 * the header lists the main categories with their sub-categories, the footer the pages.
 * Everything goes through the normal services. Does nothing on a site that already has pages.
 */
class DemoPagesService
{
    public function __construct(
        protected PageService $pages,
        protected MenuService $menus,
        protected PageRepositoryInterface $pageRepository,
        protected CategoryRepositoryInterface $categories,
    ) {
    }

    /** Returns how many pages were created. */
    public function generate(string $siteName): int
    {
        if (! $this->pageRepository->isEmpty()) {
            return 0;
        }

        $pages = [];

        foreach ($this->content($siteName) as $page) {
            $pages[] = $this->pages->create($page + ['status' => PageStatus::Published]);
        }

        $this->menus->saveAll([
            MenuLocation::Header->value => $this->categories->menu()
                ->map(fn (Category $root): array => [
                    'type' => MenuItemType::Category,
                    'category_id' => $root->id,
                    'children' => $root->children
                        ->map(fn (Category $child): array => ['type' => MenuItemType::Category, 'category_id' => $child->id])
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all(),
            MenuLocation::Footer->value => array_map(fn ($page): array => ['type' => MenuItemType::Page, 'page_id' => $page->id], $pages),
        ]);

        return count($pages);
    }

    /** @return list<array{title: string, slug: string, template: PageTemplate, body: string, seo: array<string, string>}> */
    protected function content(string $siteName): array
    {
        $p = fn (string ...$paragraphs): string => implode('', array_map(fn (string $text): string => "<p>{$text}</p>", $paragraphs));

        return [
            [
                'title' => 'About us',
                'slug' => 'about',
                'template' => PageTemplate::Default,
                'body' => $p(
                    "{$siteName} is an independent publication. Our newsroom covers the stories that matter to our readers, every day.",
                    'We check our facts, name our sources wherever we can and correct our mistakes openly. Our journalists decide what we cover; advertisers never do.',
                )
                    .'<h2>Our team</h2>'
                    .$p('Our editors and reporters bring years of experience from newsrooms around the world. You can find each writer\'s articles on their author page.')
                    .'<h2>Work with us</h2>'
                    .$p('We are always looking for talented writers. Send us a short note with links to your work through our contact page.'),
                'seo' => ['meta_description' => "Who we are and how we work: the team and the standards behind {$siteName}."],
            ],
            [
                'title' => 'Contact',
                'slug' => 'contact',
                'template' => PageTemplate::Contact,
                'body' => $p(
                    'We would love to hear from you. Send us news tips, corrections, questions about advertising or feedback on our coverage.',
                    'We read every message and reply to as many as we can, usually within two working days.',
                ),
                'seo' => ['meta_description' => "How to reach the {$siteName} newsroom: news tips, corrections, advertising and feedback."],
            ],
            [
                'title' => 'Privacy policy',
                'slug' => 'privacy-policy',
                'template' => PageTemplate::Default,
                'body' => $p("This policy explains what information {$siteName} collects when you visit the site and how we use it.")
                    .'<h2>What we collect</h2>'
                    .$p('We count page views to understand which stories are read and how readers find us. We use this information only in totals, never to identify you.')
                    .'<h2>Newsletter</h2>'
                    .$p('If you sign up for our newsletter, we keep your email address until you unsubscribe. Every newsletter has an unsubscribe link.')
                    .'<h2>Your rights</h2>'
                    .$p('You can ask us to see or delete the information we hold about you at any time through our contact page.'),
                'seo' => ['meta_description' => "What information {$siteName} collects, why, and the choices you have."],
            ],
            [
                'title' => 'Terms of use',
                'slug' => 'terms',
                'template' => PageTemplate::Default,
                'body' => $p("By using {$siteName} you agree to these terms. Please read them carefully.")
                    .'<h2>Our content</h2>'
                    .$p('Articles, photos and graphics on this site are protected by copyright. You may share links and short quotes with a credit; please ask us before republishing anything in full.')
                    .'<h2>No advice</h2>'
                    .$p('Our articles are for information only and are not professional, financial or legal advice.')
                    .'<h2>Changes</h2>'
                    .$p('We may update these terms from time to time. The latest version is always on this page.'),
                'seo' => ['meta_description' => "The terms that apply when you read or share content from {$siteName}."],
            ],
        ];
    }
}
