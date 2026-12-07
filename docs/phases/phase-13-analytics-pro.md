# Phase 13 — Full visitor analysis in every site dashboard

Branch `phase-13-analytics-pro`. Asked by the owner (Dec 7, 2026), to start after phase 12.

The owner will also add Google Analytics 4 through the custom code in Header & footer settings (phase 11 step 6), but wants a full analysis from MediaVerse's own backend, inside each site's dashboard. Phase 4 already records visits, page views, sources, devices, country/city, sessions, engaged time and scroll depth in each site's database. This phase turns that data into complete reports.

## Steps
- [ ] 1. Overview of one site: visitors, new vs returning, sessions, page views, pages per session, average engaged time, bounce / engagement rate; each with the change against the previous period; date range picker (today, 7, 28, 90 days, custom) and "compare to previous period".
- [ ] 2. Geography: countries table and world map, then cities per country, with visitors, engaged time and pages per session for each.
- [ ] 3. Time on site: average and median engaged time per visit, per page, per category and per author; time buckets (0–10 s, 10–30 s, 30 s–1 min, 1–3 min, 3+ min).
- [ ] 4. Behaviour: entry pages, exit pages, scroll depth per article (how many read to 25 / 50 / 75 / 100 %), next page visited, internal search terms (with "no results" searches).
- [ ] 5. Sources: referrers, search engines, social networks, AI assistants (ChatGPT, Perplexity, ...), UTM campaigns (source / medium / campaign), Google News / Discover.
- [ ] 6. Technology: devices, browsers, operating systems, screen sizes, languages.
- [ ] 7. When: visits by hour and weekday (heat map), best hours to publish.
- [ ] 8. Article report: every article with views, visitors, engaged time, scroll depth, sources, countries over time; top and rising articles.
- [ ] 9. Goals: newsletter sign-ups, comments, outbound clicks, share-button clicks, with conversion rate per source and per article.
- [ ] 10. Real time: visitors right now, pages they are on, where they came from, their countries.
- [ ] 11. Export (CSV) for every report, and a weekly email summary per site for its editors.
- [ ] 12. Platform admin: the same main numbers for all sites side by side.
- [ ] 13. Speed: the reports read the daily roll-ups (and cache), never scan raw visits for long ranges; tests; docs; merge into `main`.

## Done when
Opening a site's dashboard → Analytics shows, for any date range, where visitors come from (country, city, source), how long they stay, what they read and how far, on which devices, and how that compares to the previous period.
