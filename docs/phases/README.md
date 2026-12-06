# Build phases

Work goes one phase at a time. Each phase has its own branch (`phase-N-name`), a step list, and a "Done when" check. A phase is merged into `main` only after its check passes.

| # | Phase | Status |
|---|---|---|
| 0 | [Environment](phase-0-environment.md) | ✅ Done |
| 1 | [Foundation: tenancy + modules](phase-1-foundation.md) | ✅ Done |
| 2 | [Core, Sites, Admins + Filament panel](phase-2-admin-and-sites.md) | ✅ Done (merged) |
| 3 | [Content: categories, articles, authors, SEO + site switcher](phase-3-content.md) | ✅ Done (merged) |
| 4 | [Visitor analytics (sources, devices, geo, sessions) + analytics section](phase-4-analytics.md) | ✅ Done (21 tests passing) |
| 5 | [Theme system + front-end routes](phase-5-theme-system.md) | ✅ Done (tests passing, branch pushed) |
| 6 | [The 3 themes (each site its own front end)](phase-6-themes.md) | ✅ Done (branch pushed) |
| 7 | [Advanced admin panel (command center, content ops, SEO health, site health)](phase-7-admin-panel.md) | ✅ Done (branch pushed) |
| 8 | [SEO output on the sites (sitemaps, JSON-LD, RSS)](phase-8-seo.md) | ✅ Done (branch pushed) |
| 9 | [Demo data, tests, caching](phase-9-polish.md) | ⚪ Not started |
| 10 | [Later: newsletter, markets, deployment](phase-10-later.md) | ⚪ Not started |

Status: ✅ done · 🟡 in progress · ⚪ not started
