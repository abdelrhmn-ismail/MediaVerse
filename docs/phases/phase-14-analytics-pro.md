# Phase 14 — Full visitor analysis in every site dashboard

Branch `phase-14-analytics-pro`. Asked by the owner (Dec 7, 2026), to start after phase 13.

The owner will also add Google Analytics 4 through the custom code in Header & footer settings (phase 11 step 6), but wants a full analysis from MediaVerse's own backend, inside each site's dashboard. Phase 4 already records visits, page views, sources, devices, country/city, sessions, engaged time and scroll depth in each site's database. This phase turns that data into complete reports.

## Steps
- [x] 1. Overview of one site: visitors, new vs returning, sessions, page views, pages per session, average engaged time, bounce / engagement rate; each with the change against the previous period; date range picker (today, 7, 28, 90 days, custom) and "compare to previous period".
- [x] 2. Geography: countries table and world map, then cities per country, with visitors, engaged time and pages per session for each.
- [x] 3. Time on site: average and median engaged time per visit, per page, per category and per author; time buckets (0–10 s, 10–30 s, 30 s–1 min, 1–3 min, 3+ min).
- [x] 4. Behaviour: entry pages, exit pages, scroll depth per article (how many read to 25 / 50 / 75 / 100 %), next page visited, internal search terms (with "no results" searches).
- [x] 5. Sources: referrers, search engines, social networks, AI assistants (ChatGPT, Perplexity, ...), UTM campaigns (source / medium / campaign), Google News / Discover.
- [x] 6. Technology: devices, browsers, operating systems, screen sizes, languages.
- [x] 7. When: visits by hour and weekday (heat map), best hours to publish.
- [x] 8. Article report: every article with views, visitors, engaged time, scroll depth, sources, countries over time; top and rising articles.
- [x] 9. Goals: newsletter sign-ups, comments, outbound clicks, share-button clicks, with conversion rate per source and per article.
- [x] 10. Real time: visitors right now, pages they are on, where they came from, their countries.
- [x] 11. Export (CSV) for every report, and a weekly email summary per site for its editors.
- [x] 12. Platform admin: the same main numbers for all sites side by side.
- [x] 13. Speed: the reports read the daily roll-ups (and cache), never scan raw visits for long ranges; tests; docs; merge into `main`. *(Code, roll-ups, cache, tests and docs done; the tests were written but not run yet, and the branch is not merged.)*

## Done when
Opening a site's dashboard → Analytics shows, for any date range, where visitors come from (country, city, source), how long they stay, what they read and how far, on which devices, and how that compares to the previous period.

## Notes (implementation)
- Roll-ups: `analytics_daily_stats` got scroll (25/50/75/100 %) and engaged-time bucket columns and new dimensions (`ai_assistant`, `news_source`, `utm`, `utm_medium`, `country_city`, `screen_size`, `screen`, `hour`, `page_total`, `next_page`, `article_source`, `article_country`, `article_category`, `article_author`). New tables: `analytics_events` (raw searches and goals), `analytics_daily_goals`, `analytics_daily_searches`. `visits.source_name` holds the AI assistant / Google News / Discover name.
- Reports: `Modules\Analytics\Services\SiteReportService` (all site reports, CSV), cached with `Support\ReportCache` (flushed by every roll-up); today is rolled up again at most every 5 minutes when a report shows it. Medians are estimated from the time buckets so they add up over days.
- The heat map hours are in the app timezone (UTC).
- Goals: browser goals through `POST /_mv/event` (analytics.js), server goals through `Modules\Core\Events\GoalReached` (Newsletter, Comments). Search terms through `TrackingContext::search()`.
- Weekly email: `analytics:weekly-report` (scheduled weekly, `config/analytics weekly_report`).
- To do after merge: `php artisan tenants:migrate`, `php artisan analytics:rollup --days=400`, `npm run build`; run the tests (`php vendor/bin/pest Modules/Analytics Modules/Newsletter Modules/Comments Modules/Articles`).
