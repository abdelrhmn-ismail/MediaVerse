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

## Progress
- [x] 1. `ThemeManager` (Core) + `ThemeBootstrapper` (a tenancy bootstrapper): the `theme::` namespace points to the site's theme folder, then `base`; `<x-theme::name />` resolves at runtime (`theme::components.name`), so base pages pick up a theme's component override.
- [x] 2. Vite: `vite.config.js` adds `css/app.css` + `js/app.js` of every theme folder automatically; `partials/head` loads only the active theme's pair.
- [x] 3. `base` theme (built by a parallel agent): layout, head/header/nav/footer partials, components (seo-meta, article-card, article-list, category-block, image, time-ago, pagination, share-buttons, breadcrumbs, byline, tag-list, analytics-beacon), sections, pages, errors.
- [x] 4. Routes and controllers in Articles: `/`, `/search`, `/tag/{slug}`, `/author/{slug}`, and a fallback `/{category}/{sub}/{article}` route. `PublicContentService` holds the read logic; `PageMetaService` (Seo) builds title/description/canonical/og/twitter/robots from the item's SEO fields and the site defaults. Old article URLs 301 to the current one. Shared view data by composers: `$site`, `$settings`, `$media` (Sites), `$menu` (Articles).
- [x] 5. Errors per theme (`theme::errors.404/500/503`); `EnsureSiteIsAvailable`: draft site → 404, maintenance → 503 page.
- [x] 6. JSON placeholder removed from `routes/tenant.php`.
- [x] 7. Tests (`Modules/Articles/tests/Feature/PublicSiteTest.php`): pages per site, theme override + fallback, drafts hidden, 301, maintenance/draft site, tracking, isolation — 7 tests passing.
- Data contract every theme follows: [resources/themes/README.md](../../resources/themes/README.md).
- Extra: `php artisan articles:demo {site} --count=40` generates authors, tags and articles with placeholder cover images (pulled forward from phase 9).
- Fixes found on the way: the `public` disk and `asset()` were tenant-scoped (uploaded images and Vite assets would 404 on sites) → now global; module middleware is appended through the HTTP kernel; the beacon route skips `PreventRequestForgery` (Laravel 13's CSRF middleware).

## Done when
- `finance.mediaverse.localhost:8010` and `gaming.mediaverse.localhost:8010` show their own articles, using the plain `base` look. ✅ finance checked in the browser (home, category, article, search, 404).
