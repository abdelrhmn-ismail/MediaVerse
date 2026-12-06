# Phase 7 — Advanced admin panel

**Branch:** `phase-7-admin-panel`
**Goal:** the admin feels like a full CMS / database admin console, not a stock Filament install: analysis everywhere, and tools to manage every site from one place.

## Steps
1. **Own look**: a custom Filament theme (Vite CSS entry), denser tables, dark mode, consistent icons and colors per site (site color badge everywhere).
2. **Command-center home dashboard**
   - All sites: KPI cards, traffic per site, publishing activity, sites needing attention (no article in N days, SEO issues, traffic drop).
   - One site: KPIs, latest drafts / scheduled queue, top articles today, SEO health score.
3. **Content operations**
   - Editorial calendar (scheduled and published articles per day).
   - Drafts / scheduled / needs-review queues.
   - Per-article analytics panel on the article edit page (views, visitors, sources, engaged time, scroll depth over time).
   - Category and author performance pages.
4. **SEO health report**: every article's SEO score, missing meta / image alt / focus keyword, duplicate titles, thin content, with filters and bulk fixes.
5. **Site health / database console** (read-only)
   - Per site: database size, table row counts, latest migration, storage used.
   - Platform: queue jobs and failed jobs, scheduler last run, cache, GeoIP database date.
6. **Activity log**: who created / edited / published / deleted what, on which site.
7. **Global search** across sites (articles, categories, authors), opening the result with the right site selected.
8. **Exports**: CSV export of analytics reports and content lists.
9. Tests for the main screens.

## Progress
- [x] 1. **Own look**: `resources/css/filament/admin/theme.css` (Vite entry, `->viteTheme()`): dark console-style sidebar, soft gradient page background, rounded cards with shadows, denser tables with uppercase headers, tabular numbers, Inter font. Compiling our own theme also makes Tailwind classes work in module views.
- [x] 2. **Command center**: "All sites" home shows KPIs, a **Needs attention** card per site (`SiteAttentionService`: nothing published for 3+ days, traffic down 30%+ vs the previous 7 days, average SEO score below 60, articles scoring below 50, site not live), traffic per site and the sites comparison. One site: KPIs, realtime, **content queue** (drafts / scheduled / recently published), traffic, sources, devices, top pages/referrers, **SEO health** cards.
- [x] 3. **Content operations**: Editorial calendar (Content → Calendar: month grid, scheduled amber / published green, links to edit); content queue widget; **article stats on the edit page** (total views, last-30-days views with a daily chart, visitors, avg engaged time); **Author performance** (Analytics → Authors: articles published in the period, their views, views per article). Category performance is on Analytics → Content.
- [x] 4. **SEO health report** (Content → SEO health): each article's score (0–100) and failing checks are stored in `seo_meta` on every save (`seo:rescore` fills existing ones); summary cards (average, below 50, missing focus keyword / description / image alt, duplicate titles, thin content) and a worst-first table with filters and a "Fix" action.
- [x] 5. **Platform health** (Platform → Platform health, super admins): per site DB size, row counts, latest migration, storage used, last article; platform jobs / failed jobs, scheduler heartbeat (warns after 5 min), GeoIP file age, versions, drivers, disk space.
- [x] 6. **Activity log** (new `Activity` module; Site → Activity log): created / updated / published / deleted / restored for articles, categories, tags, authors and site settings, with the admin, the item and an old→new diff; recorded only when an admin is logged in; `activity:prune` keeps the table small.
- [x] 7. **Search all sites** (Platform → Search all sites): articles, categories and authors on every site, grouped by site; a result selects its site and opens the edit page (the switcher accepts a `redirect` limited to `/admin/...` paths).
- [x] 8. **Exports**: "Export CSV" on the articles list; reusable `Modules\Core\Support\CsvExport::stream()` (Excel-friendly UTF-8, formula-injection safe). Analytics CSV export: later, with the helper.
- [x] 9. Tests: `ContentOpsTest` (5), `SeoHealthTest` (3), `ActivityLogTest` + platform health (4) — all passing, each run on its own test database.
- Built by three agents in parallel (content ops, SEO health + search + exports, activity + platform health) plus the theme and command center by the main agent. Every new page renders in Livewire as an admin.

## Done when
- From one screen the admin can see how every site is doing, what needs attention, and jump to fix it. ✅ 2026-12-06
