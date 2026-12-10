# MediaVerse

Multi-tenant Laravel platform that runs several English news sites (Finance, Gaming, General News) from one codebase. One database per site, managed from a single Filament admin panel. Full plan: [docs/PLAN.md](docs/PLAN.md).

The owner talks in Egyptian Arabic; everything in the product (UI, content, code, docs) is English, except the admin panel, which each admin can switch to Arabic (phase 18).

**Mandatory coding rules (backend service + repository, frontend theme structure):**
@AGENTS.md

## Stack
- Laravel 13, PHP 8.4, MySQL 8
- `stancl/tenancy` v3 (multi-database, domain identification)
- `nwidart/laravel-modules` v13 (modules in `Modules/`, merged via `wikimedia/composer-merge-plugin`)
- Filament v5, **admin panel only**, on the central domain
- Public sites: plain Blade + Blade components, Tailwind 4, Vite 8; one theme folder per site in `resources/themes/{base,finance,gaming,news}`
- Tests: Pest 5 on real MySQL (`mediaverse_testing`, site DBs prefixed `mv_test_tenant_`)

## Local environment (important)
- `php` is 8.4 (set with update-alternatives; `php8.4` also works). Composer is the wrapper `~/.local/bin/composer`. Run tests with `php vendor/bin/pest`. Each test creates real MySQL databases, so the full suite (~80 tests) takes close to an hour in one process. Split it into parallel runs, each with its own central DB and site prefix (the user may create `mediaverse_*` / `mv_*`), e.g. `DB_DATABASE=mediaverse_testing_main TENANT_DB_PREFIX=mv_tmain_ php vendor/bin/pest Modules/Analytics tests`, next to `php vendor/bin/pest Modules/Articles` and `DB_DATABASE=mediaverse_testing_agent TENANT_DB_PREFIX=mv_tagent_ php vendor/bin/pest Modules/Seo Modules/Sites Modules/Admins Modules/Activity`. Never give two runs the same prefix: each test drops every database with its prefix.
- MySQL user `mediaverse` (password in `.env`) has rights only on databases named `mediaverse_*` and `mv_*`.
- Node 22 is installed with nvm, which is not loaded in non-interactive shells: run `export NVM_DIR="$HOME/.nvm"; . "$NVM_DIR/nvm.sh"` before `npm`.
- Central domain: `admin.mediaverse.localhost`. Sites: `{id}.mediaverse.localhost` (`*.localhost` resolves to 127.0.0.1, no hosts file needed). Run with `php artisan serve --port=8010` and open `http://finance.mediaverse.localhost:8010` / `http://admin.mediaverse.localhost:8010/admin`. **Port 8000 is used by another project (Kyan/LMS) — do not stop it.**
- Git remote: `git@github.com:abdelrhmn-ismail/MediaVerse.git`. `main` is the default branch; each phase is built on a `phase-N-...` branch.

## Architecture decisions so far
- Article URL: `/{category path}/{slug}` (e.g. `/crypto/bitcoin/btc-tops-100k`); slugs are unique per site, so old URLs can be redirected if the category changes.
- Admin: site content screens use `RequiresSelectedSite`; the selected site is in the session (`Modules\Sites\Services\SiteContext`).
- `App\Models\Tenant` = a site. Real columns: `id` (slug, e.g. `finance`, no UUIDs), `name`, `theme`, `niche`, `status` (active/draft/maintenance). Everything else (e.g. `settings`) goes to the `data` JSON column.
- Site databases are named `{TENANT_DB_PREFIX}{id}` (`mv_tenant_finance`). Created and migrated automatically on `TenantCreated` (see `app/Providers/TenancyServiceProvider.php`).
- Cache, sessions and queued jobs always use the central `mysql` connection (`DB_CACHE_CONNECTION`, `SESSION_CONNECTION`, `DB_QUEUE_CONNECTION`).
- No Redis on the machine, so stancl's tag-based cache bootstrapper is replaced by `App\Tenancy\Bootstrappers\CachePrefixBootstrapper` (per-site key prefix).
- Central routes (`routes/web.php`) are wrapped in `Route::domain()` for each central domain. Site routes use `InitializeTenancyByDomain` + `PreventAccessFromCentralDomains`.
- Tenant migrations: `database/migrations/tenant` and each module's `database/migrations/tenant` (picked up by the glob in `config/tenancy.php`). Laravel does not scan sub-folders, so these never run on the central DB.
- Modules do not get their own views/assets/vite (disabled in `config/modules.php`); front-end lives in `resources/themes`.
- Public site routes use the `site` middleware group (`bootstrap/app.php`: web + `InitializeTenancyByDomain` + `PreventAccessFromCentralDomains`). `routes/tenant.php` uses it and also loads every `Modules/*/routes/tenant.php`. Analytics pushes `TrackPageView` into the group.
- Each site has its own theme front end (its own markup for home, articles, categories, ...) on one shared backend: same controllers, data and DB structure. No sidebar in any theme.
- Outside services' keys live in the admin (Integrations), never in `.env`; only APP_KEY, DB, domains and drivers stay in `.env`. A new service = one `Modules\Integrations\Support\Integration` subclass listed in `config('integrations.list')`.
- Site media: only through `Modules\Core\Support\SiteMedia` on the media disk (`public`, or `r2` = Cloudflare R2 bucket `media-verse` when switched on in Integrations › Storage), layout `{site}/{folder}/...` with folders from `Modules\Core\Enums\MediaFolder` (articles and library by year/month, central files in `platform/`). Old `sites/{id}/...` paths still work; `media:move-to-r2` moves them. Tests never call R2 (phpunit.xml).
- GeoIP database: `storage/app/geoip/dbip-city-lite.mmdb` (git-ignored); download with `php artisan analytics:update-geoip`.
- Filament's built-in tenancy is single-database, so it is **not** used. The admin gets a custom site switcher that calls `tenancy()->initialize()` from the session (phase 4).

## Progress
- [x] Phase 0: environment (PHP 8.4 + intl default, Node 22, MySQL user/databases)
- [x] Phase 1: tenancy + modules + Filament installed, 7 tests passing (merged into `main`)
- [x] Phase 2: Core, Sites, Admins modules + Filament panel. Full suite green (32 tests), merged into `main`
- [x] Phase 3: site switcher, site settings in site DB, Seo / Authors / Articles modules. Merged into `main`
- [x] Phase 4 (branch `phase-4-analytics`, pushed): tracking, beacon, roll-ups, GeoIP, admin analytics section; 21 module tests passing
- [x] Phase 5 (branch `phase-5-theme-system`, built on phase 4): ThemeManager, base theme, public routes/controllers, demo content (`articles:demo`), 7 public site tests passing
- [x] Phase 6 (branch `phase-6-themes`): finance, gaming, news themes built and checked in the browser
- [x] Phase 7 (branch `phase-7-admin-panel`): admin theme, command center, editorial calendar, article stats, SEO health report, search all sites, CSV export, activity log (`Activity` module), platform health
- [x] Phase 8 (branch `phase-8-seo`): per-site sitemaps (index, main, paged articles with images), Google News sitemap, RSS per site and category, robots.txt, JSON-LD (Organization, WebSite, NewsArticle, breadcrumb, author), full meta tags; feeds cached and flushed on content changes
- [x] Phase 9 (branch `phase-9-polish`): `mediaverse:demo` (3 sites, content, traffic, Super Admin), niche demo content, per-site `ContentCache` (home, most read, sitemaps, feeds; id lists), README + docs/DEPLOYMENT.md. Full suite green (79 tests). Phases 4–9 merged into `main`
- [x] Phase 10: deployment guide done; newsletter done and merged (sign-ups per site, footer box in every theme, unsubscribe links, admin list + CSV export; full suite green, 82 tests). Markets merged (ticker, home overview, /markets, site dashboard screens, demo + Twelve Data providers, `markets:refresh` scheduled; tests written, not run yet)
- [x] Phase 11 (branch `phase-11-site-dashboards`, merged): one dashboard per site at `/admin/site/{site}`, organised sidebar, pending review + Writer role, Pages module (static pages + header/footer menus), header & footer settings with custom code, Media module (library, `media:sync`), Comments module, SEO tools (redirects, 404 monitor, robots editor, IndexNow, index rules). Module tests were run per step; the owner stopped the final full-suite run (2026-12-07), so run it before production
- [x] Phase 12 (branch `phase-12-seo-html`, merged into phase 11): front-end SEO audit (one h1 per page, real descriptions, width/height + lazy/eager images, og:image fallback without SVG); `Modules/Seo/tests/Feature/FrontHtmlTest.php`

- [x] Phase 13 (branch `phase-13-r2-media`, merged): site media on Cloudflare R2, live since Dec 9, 2026 (read & write token, public r2.dev URL; custom domain once the domain is chosen). Tests written, not run yet
- [x] Phase 14 (branch `phase-14-analytics-pro`, merged): full visitor analysis per site (overview with compare, geography map, time on site, behaviour, sources incl. AI assistants, technology, hour × weekday, article report, goals via `GoalReached` + `/_mv/event`, real time, CSV everywhere, weekly email `analytics:weekly-report`, platform side by side). Reports read roll-ups; tests written, not run. After pulling: `tenants:migrate`, `analytics:rollup --days=400`, `npm run build`
- [x] Phase 16 (branch `phase-16-integrations`, built on phase 15): `Integrations` module. Keys and settings of outside services (AI providers, Cloudflare R2 + media disk, email, Unsplash, trend sources, market prices) are entered in the platform admin (Integrations menu: one page per group, one tab per service, Save and test), stored encrypted in the central `integration_settings` table and copied into `config()` on every request. **Not in `.env`** (owner's rule): config files hold defaults only. `integrations:import-env` moves old keys once. Tests written, not run
- [x] Phase 18 (branch `phase-15-ai-newsroom`, done between newsroom steps 3 and 4): admin in English (default) and Arabic. Each admin picks the language in the user menu (`users.locale`, `SetAdminLocale` middleware, RTL and Arabic font by Filament). All admin texts are keys in `resources/lang/{en,ar}` (rules in AGENTS.md section 5); `php artisan lang:check` checks them. Public sites, content, AI prompts, CSV and emails stay English. Tests written, not run
- [x] Phase 17 (branch `phase-17-newsroom-pro`, built on phases 15, 16 and 18; merged into `main` Dec 9, 2026): trend radar, fast lane with live updates, Search Console, auto-publish by confidence + review queue + Telegram bot, data articles + event calendar, internal links + topic pages, responsive images + full-page cache + Core Web Vitals, distribution (Telegram channel, Bluesky, Facebook, web push; `Distribution` module), writer upgrades (eval, style learning, headlines, live-price checks), control room + kill switch, content cleanup, trust pages, corrections. Tests use `Http::preventStrayRequests()` (no real outside calls). Tests written, the full suite not run (owner's rule): run it before production. After pulling: `composer install`, `tenants:migrate`, `npm run build`, `media:sizes` once

- [x] Phase 19 (branch `phase-19-autopilot`): autopilot, with each part switched on per site in Settings › Newsroom › Autopilot:
  - refreshes of old articles;
  - new articles and sections from Google searches;
  - headline tests;
  - rules ("when this happens, do that");
  - morning brief with buttons (dashboard + Telegram);
  - smart alerts with the AI's likely reason;
  - automatic SEO fixer.

  AI changes follow the site's review mode and never change a URL. After pulling: `tenants:migrate`.

Step lists for every phase are in `docs/phases/` (one file per phase). Tick steps there as they are done and update the status table in `docs/phases/README.md`.

Open questions for the owner: site brand names, production domains, editor roles, comments, phase-2 items (PLAN.md section 9).
