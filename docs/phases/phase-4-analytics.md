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
- [x] 1. **Analytics** module: tenant migrations, models, repositories, services
- [x] 2. `TrackPageView` middleware on public pages → recorded after the response or on the queue (pages stay fast)
- [x] 3. Visitor / session resolution, device detection, referrer + UTM classification, geo lookup
- [x] 4. JS beacon for engaged time and scroll depth (`POST /_mv/beacon`, `resources/themes/base/js/analytics.js` + `<x-theme::analytics-beacon />`)
- [x] 5. `analytics:rollup` (hourly) and `analytics:prune` (daily; raw data older than `ANALYTICS_RETENTION_DAYS`, default 400) — scheduled in the module provider
- [x] 6. `analytics:update-geoip` (monthly) downloading the DB-IP City Lite database (CC BY 4.0: the admin must show "IP Geolocation by DB-IP" with a link)
- [x] 7. **Analytics section in the admin** (an "Analytics" navigation group with its own pages, not just widgets on the home dashboard), all with a period filter and comparison with the previous period:
   - **Overview**: KPI cards with trends and sparklines, traffic chart, sources and devices split
   - **Realtime**: visitors on the site now, active pages, latest visits feed (source, device, country), auto-refresh
   - **Acquisition**: source types, referrers, search engines, social networks, UTM sources / campaigns
   - **Audience**: countries and cities, devices / OS / browsers / screen sizes, languages, new vs returning
   - **Content**: top pages, top articles, categories and authors, landing and exit pages, engaged time and scroll depth per page
- [x] 8. **All sites** view (when "All sites" is selected): totals and trends, one line per site, a site comparison table (views, visitors, bounce, engaged time, articles published, change vs previous period)
- [x] 9. Tests (`Modules/Analytics/tests/Feature`, 21 passing): classification of sources and devices, sessions, roll-up math, isolation between sites

### What was built (step 7–8)
- Admin home = `Modules\Analytics\Filament\Pages\Dashboard`: "All sites" shows platform KPIs, page views per site, sites comparison; one site shows its KPIs, realtime box, traffic, sources, devices, top pages/referrers.
- "Analytics" group (site selected): Realtime (refreshes every 15 s, latest visits feed), Acquisition, Audience, Content. Period filter (today → 12 months), "Refresh numbers" action.
- `analytics:demo` (fake traffic) was removed on 2026-12-07: analytics count only real visitors.
- Verified end to end on finance (phase 5 pages): a visit from Google on an iPhone is recorded as search/Google/smartphone with the article linked; the beacon saves engaged time and scroll depth; `articles.views_count` goes up.

## How it works
- Public site routes use the `site` middleware group (`bootstrap/app.php`: web + tenancy by domain). The Analytics module pushes `TrackPageView` into it, so every HTML page of every site is tracked; front controllers say what the page is with `TrackingContext::set()`.
- `ANALYTICS_DISPATCH` decides when a page view is written: `after_response` (default, no worker needed), `queue` (production, with a queue worker) or `sync` (tests).
- Site settings → **Privacy & analytics**: turn analytics on/off per site, and respect Do-Not-Track / Global Privacy Control.
- No raw IP is stored: it is used only for the geo lookup and the daily visitor hash. The GeoIP database lives in `storage/app/geoip/` (git-ignored).

> Tracking needs public pages, which come in Phase 5. This phase builds and tests the tracking pipeline; it starts recording as soon as the site pages exist.

## Done when
- Visiting a site from Google on a phone shows up in that site's dashboard with source, device, country and pages, and in the "All sites" totals.
