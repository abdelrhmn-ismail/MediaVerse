# Build phases

Work goes one phase at a time. Each phase has its own branch (`phase-N-name`), a step list, and a "Done when" check. A phase is merged into `main` only after its check passes.

| # | Phase | Status |
|---|---|---|
| 0 | [Environment](phase-0-environment.md) | 🟡 Waiting on you: intl, PHP default, MySQL password |
| 1 | [Foundation: tenancy + modules](phase-1-foundation.md) | 🟡 Code done, tests not run yet |
| 2 | [Core, Sites, Admins + Filament panel](phase-2-admin-and-sites.md) | ⚪ Not started |
| 3 | [Content modules](phase-3-content.md) | ⚪ Not started |
| 4 | [Site switcher in the admin](phase-4-site-switcher.md) | ⚪ Not started |
| 5 | [Theme system + front-end routes](phase-5-theme-system.md) | ⚪ Not started |
| 6 | [The 3 themes](phase-6-themes.md) | ⚪ Not started |
| 7 | [Analytics + dashboards](phase-7-analytics.md) | ⚪ Not started |
| 8 | [SEO](phase-8-seo.md) | ⚪ Not started |
| 9 | [Demo data, tests, caching](phase-9-polish.md) | ⚪ Not started |
| 10 | [Later: newsletter, markets, deployment](phase-10-later.md) | ⚪ Not started |

Status: ✅ done · 🟡 in progress · ⚪ not started
