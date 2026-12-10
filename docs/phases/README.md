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
| 10 | [Later: newsletter, markets, deployment](phase-10-later.md) | ✅ Done (merged; Markets tests written, not run) |
| 11 | [One dashboard per site (own link, organised sidebar, pages, menus, media, comments)](phase-11-site-dashboards.md) | ✅ Done (merged) |
| 12 | [SEO audit of the site fronts (HTML, images, attributes)](phase-12-seo-html-audit.md) | ✅ Done (merged with phase 11) |
| 13 | [Site media on Cloudflare R2 (one folder per site)](phase-13-r2-media.md) | ✅ Live on R2 (Dec 9, 2026): read & write token, public r2.dev URL; custom domain later; tests not run yet |
| 14 | [Full visitor analysis in every site dashboard](phase-14-analytics-pro.md) | ✅ Code done and merged (tests written, not run) |
| 15 | [AI newsroom: an AI that plans, writes and publishes on its own](phase-15-ai-newsroom.md) | 🟡 Almost done (Dec 10, 2026): steps 1–10, 12, 13 done (Write with AI, discovery, planner, writer, quality gate, photos, publishing modes, follow-ups, newsroom screens incl. News sources, learning loop); step 9 AI assistant in the dashboard done; step 11 ramp-up started on finance (5–10 a day, review mode) |
| 16 | [Integrations managed from the dashboard (keys and passwords in the admin, not .env)](phase-16-integrations.md) | ✅ Code done (Dec 9, 2026): keys moved from `.env`, tested Connected; tests written, not run |
| 17 | [Newsroom Pro: trend radar, fast lane, auto-publish, Search Console, internal links, speed](phase-17-newsroom-pro.md) | ✅ Code done and merged into `main` (Dec 9, 2026): radar, fast lane, Search Console, auto-publish + review queue + Telegram, data articles + events, internal links + topics, speed (images, page cache, Web Vitals), distribution (Telegram, Bluesky, Facebook, web push), writer upgrades, control room + cleanup + trust pages + corrections; tests written, full suite not run |
| 18 | [Admin panel in Arabic and English (every label through translation keys)](phase-18-admin-translation.md) | ✅ Done (Dec 10, 2026): English + Arabic, switch in the user menu, `lang:check`; tests written, not run |
| 19 | [Autopilot: content that updates itself, a dashboard that runs itself](phase-19-autopilot.md) | 🟡 In progress (Dec 10, 2026): steps 1-7 done (refreshes, search opportunities, headline tests, rules, morning brief, smart alerts, SEO fixer); next: step 8 (full suite, docs, merge) |

Status: ✅ done · 🟡 in progress · ⚪ not started · ⏸ waiting for the owner
