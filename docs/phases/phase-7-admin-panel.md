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

## Done when
- From one screen the admin can see how every site is doing, what needs attention, and jump to fix it.
