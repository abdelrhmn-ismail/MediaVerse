# MediaVerse

Multi-tenant Laravel platform that runs several English news sites (Finance, Gaming, General News) from one codebase. One database per site, managed from a single Filament admin panel. Full plan: [docs/PLAN.md](docs/PLAN.md).

The owner talks in Egyptian Arabic; everything in the product (UI, content, code, docs) is English.

## Stack
- Laravel 13, PHP 8.4, MySQL 8
- `stancl/tenancy` v3 (multi-database, domain identification)
- `nwidart/laravel-modules` v13 (modules in `Modules/`, merged via `wikimedia/composer-merge-plugin`)
- Filament v5, **admin panel only**, on the central domain
- Public sites: plain Blade + Blade components, Tailwind 4, Vite 8; one theme folder per site in `resources/themes/{base,finance,gaming,news}`
- Tests: Pest 5 on real MySQL (`mediaverse_testing`, site DBs prefixed `mv_test_tenant_`)

## Local environment (important)
- The system `php` is **7.4**. Always run `php8.4 artisan ...`, `php8.4 vendor/bin/pest`, and `composer` (the wrapper `~/.local/bin/composer` already uses php8.4).
- Node 22 is installed with nvm, which is not loaded in non-interactive shells: run `export NVM_DIR="$HOME/.nvm"; . "$NVM_DIR/nvm.sh"` before `npm`.
- Central domain: `admin.mediaverse.localhost`. Sites: `{id}.mediaverse.localhost` (`*.localhost` resolves to 127.0.0.1, no hosts file needed). Run with `php8.4 artisan serve` and open `http://finance.mediaverse.localhost:8000`.
- Git remote: `git@github.com:abdelrhmn-ismail/MediaVerse.git`. `main` is the default branch; each phase is built on a `phase-N-...` branch.

## Architecture decisions so far
- `App\Models\Tenant` = a site. Real columns: `id` (slug, e.g. `finance`, no UUIDs), `name`, `theme`, `niche`, `status` (active/draft/maintenance). Everything else (e.g. `settings`) goes to the `data` JSON column.
- Site databases are named `{TENANT_DB_PREFIX}{id}` (`mv_tenant_finance`). Created and migrated automatically on `TenantCreated` (see `app/Providers/TenancyServiceProvider.php`).
- Cache, sessions and queued jobs always use the central `mysql` connection (`DB_CACHE_CONNECTION`, `SESSION_CONNECTION`, `DB_QUEUE_CONNECTION`).
- No Redis on the machine, so stancl's tag-based cache bootstrapper is replaced by `App\Tenancy\Bootstrappers\CachePrefixBootstrapper` (per-site key prefix).
- Central routes (`routes/web.php`) are wrapped in `Route::domain()` for each central domain. Site routes use `InitializeTenancyByDomain` + `PreventAccessFromCentralDomains`.
- Tenant migrations: `database/migrations/tenant` and each module's `database/migrations/tenant` (picked up by the glob in `config/tenancy.php`). Laravel does not scan sub-folders, so these never run on the central DB.
- Modules do not get their own views/assets/vite (disabled in `config/modules.php`); front-end lives in `resources/themes`.
- Filament's built-in tenancy is single-database, so it is **not** used. The admin gets a custom site switcher that calls `tenancy()->initialize()` from the session (phase 4).

## Progress
- [ ] Phase 0: environment. Project, plan, GitHub and Node 22 done; **still open:** php8.4-intl, PHP 8.4 as default, MySQL credentials (see docs/phases/phase-0-environment.md)
- [ ] Phase 1: tenancy + modules configured and tests written (branch `phase-1-foundation`). **Still open:** MySQL credentials in `.env` and running the tests; installing Filament (needs `php8.4-intl`, which is not installed yet)
- [ ] Phase 2: Core, Sites, Admins modules + Filament panel
- [ ] Phase 3–10: see docs/phases/

Step lists for every phase are in `docs/phases/` (one file per phase). Tick steps there as they are done and update the status table in `docs/phases/README.md`.

Open questions for the owner: site brand names, production domains, editor roles, comments, phase-2 items (PLAN.md section 9).
