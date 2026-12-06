# Phase 9 — Demo data, tests, caching

**Branch:** `phase-9-polish`
**Goal:** one command sets up a full demo, and the sites are fast.

## Steps
1. Demo seeders with realistic English articles per niche (finance, gaming, general news), authors and images.
2. `php8.4 artisan mediaverse:demo` — creates the 3 sites, an admin user and the demo content.
3. Caching per site: home page sections and category lists, cleared when an article is saved.
4. Fill test gaps; run the full suite.
5. README: setup, commands, how to add a new site or theme.

## Done when
- On a fresh database, `mediaverse:demo` gives three working sites full of content, and all tests pass.

## Progress
- [x] 1. Demo content per niche (`DemoContentService`): headlines, body text and tags for finance, gaming and news; authors and cover images. Fake traffic (`analytics:demo`) now visits the site's real categories and articles, so content reports and view counts fill up.
- [x] 2. `php artisan mediaverse:demo` (`Modules/Sites`, `DemoSetupService`): creates finance, gaming and news (each with its own database, default categories, tagline and demo articles), fake traffic, and a Super Admin (random password printed). Running it again keeps what exists; `--fresh` rebuilds the sites. Options: `--articles`, `--traffic-days`, `--domain`, `--email`, `--password`. Refuses to run in production. Checked end to end on a separate database: all pages, feeds, sitemaps and the admin login work.
- [x] 3. Caching per site (`Modules\Core\Support\ContentCache`, versioned keys, 5 min): home page sections and "most read" (cached as id lists, loaded back in one query: Laravel does not unserialize models from the cache), sitemaps and RSS (FeedCache merged into it). `FlushContentCache` runs when an article, category, tag, author or SEO data is saved or deleted. The home page went from ~12 queries to ~2.
- [x] 4. Tests: `ContentCacheTest` (2) and `DemoSetupTest` (1) added. Fixes found by the tests: `User` now always uses the central connection (`CentralConnection`), also while a site database is active; the phase 1 tenancy test now checks the themed home page instead of the old JSON placeholder. Full suite green: 79 tests (run in three parallel batches with separate databases).
- [x] 5. README rewritten: setup, demo command, commands, tests, architecture, adding a site or a theme, production notes.
