# Phase 4 — Site switcher in the admin

**Branch:** `phase-4-site-switcher`
**Goal:** a dropdown at the top of the admin: "All sites" or one site.

## Steps
1. Dropdown in the Filament top bar: "All sites" + each site, each with an "Open site ↗" link.
2. The choice is stored in the session.
3. A persistent panel middleware reads the session and starts tenancy for that site on every request, Livewire requests included.
4. Navigation changes with the choice:
   - **All sites:** Global dashboard, Sites, Admin users
   - **One site:** Site dashboard, Articles, Categories, Tags, Authors, Media, Pages, Site settings
5. Opening a site-only page while "All sites" is selected redirects to the dashboard with a "pick a site first" notice.
6. File uploads in the admin save to the selected site's storage.
7. Tests: switching sites, content isolation through the admin, Livewire actions keep the selected site.

## Done when
- Switching from Finance to Gaming in the dropdown shows only Gaming's articles, and saving an article saves it in Gaming's database.
