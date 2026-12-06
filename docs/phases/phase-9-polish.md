# Phase 9 — Demo data, tests, caching

**Branch:** `phase-9-polish`
**Goal:** one command sets up a full demo, and the sites are fast.

## Steps
1. Demo seeders with realistic English articles per niche (finance, gaming, general news), authors and images.
2. `php8.4 artisan mediaverse:demo` — creates the 3 sites, an admin user and the demo content.
3. Caching per site: home page sections and category lists, cleared when an article is saved.
4. Fill test gaps; run the full suite.
5. README: setup, commands, how to add a new site or theme.

## Done when
- On a fresh database, `mediaverse:demo` gives three working sites full of content, and all tests pass.
