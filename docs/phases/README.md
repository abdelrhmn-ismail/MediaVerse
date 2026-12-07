# Build phases

Work goes one phase at a time. Each phase has its own branch (`phase-N-name`), a step list, and a "Done when" check. A phase is merged into `main` only after its check passes.

| # | Phase | Status |
|---|---|---|
| 0 | [Environment](phase-0-environment.md) | ✅ Done |
| 1 | [Foundation: tenancy + modules](phase-1-foundation.md) | ✅ Done |
| 2 | [Core, Sites, Admins + Filament panel](phase-2-admin-and-sites.md) | ✅ Done (merged) |
| 3 | [Content: categories, articles, authors, SEO + site switcher](phase-3-content.md) | ✅ Done (merged) |
| 4 | [Visitor analytics (sources, devices, geo, sessions) + analytics section](phase-4-analytics.md) | ✅ Done (merged) |
| 5 | [Theme system + front-end routes](phase-5-theme-system.md) | ✅ Done (merged) |
| 6 | [The 3 themes (each site its own front end)](phase-6-themes.md) | ✅ Done (merged) |
| 7 | [Advanced admin panel (command center, content ops, SEO health, site health)](phase-7-admin-panel.md) | ✅ Done (merged) |
| 8 | [SEO output on the sites (sitemaps, JSON-LD, RSS)](phase-8-seo.md) | ✅ Done (merged) |
| 9 | [Demo data, tests, caching](phase-9-polish.md) | ✅ Done (full suite green, merged) |
| 10 | [Later: newsletter, markets, deployment](phase-10-later.md) | 🟡 Deployment guide + Newsletter done (merged); Markets paused on `phase-10-markets` (resumes after phase 11) |
| 11 | [One dashboard per site (own link, organised sidebar, pages, menus, media, comments)](phase-11-site-dashboards.md) | 🟡 In progress |
| 12 | [Site media on Cloudflare R2 (one folder per site)](phase-12-r2-media.md) | ⚪ Not started (after phase 11 and Markets) |
| 13 | [Full visitor analysis in every site dashboard](phase-13-analytics-pro.md) | ⚪ Not started (after phase 12) |

Status: ✅ done · 🟡 in progress · ⚪ not started
