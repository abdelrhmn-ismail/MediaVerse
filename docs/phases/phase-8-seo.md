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

## Done when
- Each site has a valid sitemap, news sitemap, RSS feed and correct meta tags.
