# Phase 8 — SEO output on the sites

The SEO fields and admin tools are built in Phase 3; this phase prints them on the public sites.

**Branch:** `phase-8-seo`
**Goal:** every site is ready for Google and news readers.

## Steps
1. **Seo** module: meta title/description, canonical URL, Open Graph and Twitter cards on every page (article fields override site defaults).
2. JSON-LD: `NewsArticle` on articles, `Organization` and `WebSite` (with search) on the home page, `BreadcrumbList`.
3. `sitemap.xml` (articles, categories, pages) and `news-sitemap.xml` (last 48 hours), cached and refreshed on publish.
4. RSS feed per site and per category.
5. `robots.txt` per site (blocks everything for `draft` sites).
6. Tests: sitemaps and RSS are valid XML and contain only published content from that site.

## Progress
- [x] 1. **Meta tags**: `PageMetaService` (phase 5) builds title, description, canonical, robots, Open Graph and Twitter fields (item SEO fields override site defaults); the base `seo-meta` component now also prints `og_title` / `twitter_*` overrides, `twitter:site`, `og:locale`, the RSS `<link rel="alternate">` and the site's verification codes (Google, Bing, Yandex, Pinterest, Facebook).
- [x] 2. **JSON-LD** (`StructuredDataService`, one `@graph` per page): publisher `Organization` (type, legal name, logo, social `sameAs`, policies from Site settings → Structured data) on every page; `WebSite` with a search box on the home page; the article (`NewsArticle` or the type picked in its SEO tab, with author, image, dates, section, keywords, plus custom fields) and its `BreadcrumbList`; category breadcrumbs; `ProfilePage` + `Person` on author pages.
- [x] 3. **Sitemaps** (`SitemapService`): `/sitemap.xml` index → `/sitemap-main.xml` (home, categories, authors) and `/sitemap-articles-{n}.xml` (1000 per file, with image tags); `/news-sitemap.xml` (last 48 hours, max 1000, publication name from settings, keywords from news keywords or tags; can be turned off). Leaves out drafts, scheduled, "leave out of sitemaps" and noindex items.
- [x] 4. **RSS 2.0**: `/feed` (whole site) and `/feed/{category path}` (category + sub-categories), 30 newest, with author, category and image (`media:content`).
- [x] 5. **robots.txt** per site (route, the static `public/robots.txt` was removed): live sites allow all but `/search` and `/_mv/` and list both sitemaps; draft / maintenance sites, or "let search engines index" off, get `Disallow: /`.
- Caching: every sitemap and feed is cached per site (versioned keys; since phase 9 the shared `Modules\Core\Support\ContentCache`, 5 minutes) and rebuilt as soon as an article, category, tag, author or SEO data is saved or deleted.
- [x] 6. Tests (`Modules/Seo/tests/Feature/SeoOutputTest.php`): 4 tests passing. Sitemaps list only live content of their own site, RSS is valid and rebuilt on publish, JSON-LD types and breadcrumb, robots.txt for live vs draft sites.

## Done when
- Each site has a valid sitemap, news sitemap, RSS feed and correct meta tags.
