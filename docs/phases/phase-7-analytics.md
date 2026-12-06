# Phase 7 — Analytics + dashboards

**Branch:** `phase-7-analytics`
**Goal:** real view numbers per site and across all sites in the admin.

## Steps
1. **Analytics** module — tenant tables `page_views`, `daily_stats`; central table `site_daily_stats`.
2. Tracking middleware on public pages → queued job writes the view (hashed visitor id, no raw IPs, bots skipped).
3. `analytics:rollup` command (hourly): totals per site into `daily_stats` and into central `site_daily_stats`.
4. Prune raw `page_views` older than 90 days.
5. **Global dashboard** (All sites): stat cards, daily views per site chart, articles per site chart, top 10 articles across sites, a card per site.
6. **Site dashboard** (one site): views, unique visitors, published/drafts/scheduled, views over time, top articles, top categories, referrers, devices, latest drafts.
7. Tests: tracking, bot filtering, roll-up math.

## Done when
- Browsing the sites makes the charts move, both in "All sites" and in each site's dashboard.
