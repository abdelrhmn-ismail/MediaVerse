# Phase 1 — Foundation: tenancy + modules

**Branch:** `phase-1-foundation`
**Goal:** creating a site creates its own database, and each domain opens the right site.

## Steps
- [x] 1. Install `stancl/tenancy` v3 and run `tenancy:install`
- [x] 2. Custom `App\Models\Tenant` (columns: `id` slug, `name`, `theme`, `niche`, `status`; extra settings in `data`)
- [x] 3. Configure tenancy: MySQL database per site (`mv_tenant_{id}`), central domains from `.env`, site ids are slugs
- [x] 4. Per-site cache prefix (`CachePrefixBootstrapper`), cache/sessions/queue on the central DB
- [x] 5. Central routes pinned to the central domain; temporary JSON page on each site domain
- [x] 6. Install `nwidart/laravel-modules` + composer merge plugin; turn off per-module views/assets
- [x] 7. Switch tests to Pest; write tenancy tests (`tests/Feature/TenancyTest.php`)
- [x] 8. `CLAUDE.md` with project context; push the branch
- [ ] 9. Create databases `mediaverse_central` and `mediaverse_testing`, run `php8.4 artisan migrate` *(needs the MySQL password from Phase 0)*
- [ ] 10. Run `php8.4 vendor/bin/pest`, fix anything that fails
- [ ] 11. Install Filament v5 *(needs `php8.4-intl` from Phase 0)*
- [ ] 12. Manual check: create a `finance` site in tinker, open `http://finance.mediaverse.localhost:8000`
- [ ] 13. Merge into `main`

## Done when
- All Pest tests pass
- Creating a site creates `mv_tenant_{id}` and the site's domain shows its own name and database
