# Phase 5 — Theme system + front-end routes

**Branch:** `phase-5-theme-system`
**Goal:** each domain renders its own articles with Blade, through its theme folder.

## Steps
1. `ThemeManager` in Core: after tenancy starts, read the site's `theme` and register
   - the `theme::` view namespace → `resources/themes/{theme}/views`, falling back to `resources/themes/base/views`
   - anonymous components → `<x-theme::article-card />`
2. Vite: one CSS/JS entry per theme; the layout loads only the active theme's files.
3. Build the `base` theme: layout, header/footer partials, and shared components (seo-meta, pagination, share-buttons, image, time-ago, article-card).
4. Front-end routes and controllers (in the modules): home, article, category, tag, author, search, static page. One set of controllers for all sites: they pass the same data to `view('theme::pages.…')`, and each theme decides how to show it. No site checks in controllers.
   - Each page calls `TrackingContext::set()` (page type + item) so analytics knows which article/category was viewed, and the layout includes the analytics beacon (`<x-theme::analytics-beacon />` from `base`).
5. Error pages per theme: 404, 500, maintenance (sites with status `maintenance` show it; `draft` sites are hidden from the public).
6. Remove the temporary JSON page from `routes/tenant.php`.
7. Tests: each page responds per site, theme fallback works, draft articles are not public.

## Done when
- `finance.mediaverse.localhost:8010` and `gaming.mediaverse.localhost:8010` show their own articles, using the plain `base` look.
