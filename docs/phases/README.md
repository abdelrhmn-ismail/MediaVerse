# Build phases

Work goes one phase at a time. Each phase has its own branch (`phase-N-name`), a step list, and a "Done when" check. A phase is merged into `main` only after its check passes.

| # | Phase | Status |
|---|---|---|
| 0 | [Environment](phase-0-environment.md) | ✅ Done |
| 1 | [Foundation: tenancy + modules](phase-1-foundation.md) | ✅ Done |
| 2 | [Core, Sites, Admins + Filament panel](phase-2-admin-and-sites.md) | 🟡 In progress |
| 3 | [Content: categories, articles, authors, SEO + site switcher](phase-3-content.md) | 🟡 In progress |
| 4 | [Visitor analytics (sources, devices, geo, sessions) + dashboards](phase-4-analytics.md) | ⚪ Not started |
| 5 | [Theme system + front-end routes](phase-5-theme-system.md) | ⚪ Not started |
| 6 | [The 3 themes](phase-6-themes.md) | ⚪ Not started |
| 7 | ~~Analytics~~ → moved to phase 4 | — |
| 8 | [SEO output on the sites (sitemaps, JSON-LD, RSS)](phase-8-seo.md) | ⚪ Not started |
| 9 | [Demo data, tests, caching](phase-9-polish.md) | ⚪ Not started |
| 10 | [Later: newsletter, markets, deployment](phase-10-later.md) | ⚪ Not started |

Status: ✅ done · 🟡 in progress · ⚪ not started
