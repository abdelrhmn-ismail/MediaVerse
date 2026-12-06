# Phase 4 — Visitor analytics

**Branch:** `phase-4-analytics`
**Goal:** know everything about each visit — where the visitor came from, which device, which pages — stored in each site's own database, with dashboards per site and across all sites.

Replaces the old Phase 7 (analytics now comes right after the content).

## Packages
| Package | Used for |
|---|---|
| `matomo/device-detector` | Device type (desktop / phone / tablet / TV), brand and model, OS + version, browser + version, bot detection (thousands of bots) |
| `matomo/searchengine-and-social-list` | Maintained lists of search engines and social networks, to classify referrers |
| `geoip2/geoip2` + **DB-IP IP-to-City Lite** database (free, no account; refreshed monthly by a scheduled command) | Country, region, city, timezone from the IP |

## What is recorded (site database)
- **visitors**: anonymous first-party visitor id (cookie, hashed), first seen, last seen, visits count, first source → new vs returning
- **visits** (sessions, 30 min inactivity): landing page, exit page, pages count, duration, bounce, source type (direct / search / social / referral / email / campaign / internal), referrer host + URL, search engine, social network, UTM source / medium / campaign / term / content, click ids (gclid, fbclid, msclkid), device type, brand, model, OS, browser, screen size, language, country, region, city, timezone
- **page_views**: path, article / category / author, title, referrer, time on page and scroll depth (sent by a tiny vanilla JS beacon), timestamp
- **daily_stats**: roll-ups per day (views, visitors, visits, bounce rate, avg. engaged time, by source / country / device / article)
- Central **site_daily_stats**: daily totals per site for the "All sites" dashboard

## Privacy
- No raw IP stored: only a hash with a daily rotating salt, used for unique counts; geo lookup happens before the IP is dropped
- Bots are recorded separately (not counted as visits)
- Honors Do-Not-Track / Global Privacy Control when enabled in Site settings

## Steps
1. **Analytics** module: tenant migrations, models, repositories, services
2. `TrackVisit` middleware on public pages → queued job (pages stay fast)
3. Visitor / session resolution, device detection, referrer + UTM classification, geo lookup
4. JS beacon for engaged time and scroll depth (`POST /_mv/beacon`)
5. `analytics:rollup` (hourly) and `analytics:prune` (raw page views older than 90 days, configurable)
6. `analytics:update-geoip` (monthly) downloading the DB-IP Lite database
7. **Site dashboard**: real-time visitors (last 30 min), views / visitors / visits / bounce / engaged time with trends, traffic sources, top referrers, search engines, social networks, UTM campaigns, countries and cities, devices / OS / browsers, top articles, categories and authors, entry and exit pages
8. **All sites dashboard**: totals and trends per site from `site_daily_stats`
9. Tests: classification of sources and devices, sessions, roll-up math, isolation between sites

> Tracking needs public pages, which come in Phase 5. This phase builds and tests the tracking pipeline; it starts recording as soon as the site pages exist.

## Done when
- Visiting a site from Google on a phone shows up in that site's dashboard with source, device, country and pages, and in the "All sites" totals.
