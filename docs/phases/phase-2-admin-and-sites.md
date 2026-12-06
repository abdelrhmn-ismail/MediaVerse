# Phase 2 — Core, Sites, Admins + Filament panel

**Branch:** `phase-2-admin-and-sites`
**Goal:** log in to the admin and create the 3 sites from the panel.

## Steps
1. Create the **Core** module: base classes, a settings helper, shared enums (site status).
2. Set up the Filament panel on `admin.mediaverse.localhost/admin`: brand name, colors, English UI.
3. Make Filament resources/pages/widgets register from each module's service provider (modules plug in without editing the panel).
4. Create the **Admins** module: `users` table for admins, login, `php8.4 artisan mediaverse:admin` command to create the first Super Admin.
5. Roles: Super Admin (and Editor if you confirm it in PLAN.md §9).
6. Create the **Sites** module: `SiteResource` in Filament.
   - List: name, domain, theme, status, created date, "Open site ↗" link
   - Form: id (slug), name, niche, theme (dropdown of the folders in `resources/themes`), status, domains (repeater), settings (logo, colors, socials, SEO defaults, contact email)
   - Deleting a site asks for confirmation (it drops the site's database)
7. ~~Seed default content when a site is created~~ — moved to Phase 3 (the content tables are created there).
8. Tests: admin login, site create/edit/delete, domain uniqueness.

## Progress
- [x] Core module: enums, themes list, base repository, `ModulesPlugin`
- [x] Filament panel: brand, colors, modules plugin, central domain only
- [x] Admins module: role, admin users screen, `AdminUserService` + repository, `mediaverse:admin`
- [x] Sites module: `SiteResource`, `SiteService` + repository
- [x] Project rules in `AGENTS.md` (imported by `CLAUDE.md`)
- [x] Fix the 4 failing module tests — full suite green on 2026-12-06 (32 tests, 131 assertions); merged into `main`
- [ ] Create the 3 sites from the admin and check them in the browser

## Done when
- You log in to the admin, create Finance, Gaming and News, and each one gets its own database and opens on its domain.
