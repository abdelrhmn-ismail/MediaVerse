# MediaVerse

Multi-tenant Laravel platform that runs several English news sites (Finance, Gaming, General News) from one codebase. One database per site, managed from a single Filament admin panel. Full plan: [docs/PLAN.md](docs/PLAN.md).

The owner talks in Egyptian Arabic; everything in the product (UI, content, code, docs) is English.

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
- `php` is 8.4 (set with update-alternatives; `php8.4` also works). Composer is the wrapper `~/.local/bin/composer`. Run tests with `php vendor/bin/pest` (the full suite takes ~3 min: each test creates real MySQL databases).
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
- Filament's built-in tenancy is single-database, so it is **not** used. The admin gets a custom site switcher that calls `tenancy()->initialize()` from the session (phase 4).

## Progress
- [x] Phase 0: environment (PHP 8.4 + intl default, Node 22, MySQL user/databases)
- [x] Phase 1: tenancy + modules + Filament installed, 7 tests passing (merged into `main`)
- [ ] Phase 2: Core, Sites, Admins modules + Filament panel (branch `phase-2-admin-and-sites`). Modules, service/repository layer and Filament screens written; 15/19 module tests pass, 4 still failing (not investigated yet, postponed by the owner)
- [ ] Phase 3 (branch `phase-3-content`, built on phase 2): site switcher, site settings in site DB, Seo / Authors / Articles modules done, finance seeded; waiting for the owner to try it
- [ ] Phase 4–10: see docs/phases/

Step lists for every phase are in `docs/phases/` (one file per phase). Tick steps there as they are done and update the status table in `docs/phases/README.md`.

Open questions for the owner: site brand names, production domains, editor roles, comments, phase-2 items (PLAN.md section 9).
