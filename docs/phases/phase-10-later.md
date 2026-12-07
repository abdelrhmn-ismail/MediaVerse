# Phase 10 — Later

Not part of the first build unless you decide otherwise (PLAN.md §9).

- [x] **Newsletter** module (branch `phase-10-newsletter`, chosen by the owner):
  - `Modules/Newsletter`: `newsletter_subscribers` table in every site database (email, status, secret token, source page, dates); `SubscriberRepository`, `NewsletterService` (subscribe, resubscribe, unsubscribe, delete, counts, CSV).
  - Public: `<x-theme::newsletter-box />` in the footer of every theme (finance, gaming, news, base; own title and text per theme) and a `/newsletter` page. Single opt-in; honeypot field and 5 sign-ups per minute per IP against spam; the source page is recorded. Unsubscribe link `/newsletter/unsubscribe/{token}` asks first and unsubscribes on POST (mail scanners open links), noindex.
  - Admin: **Audience → Newsletter** for the selected site: Subscribed / Unsubscribed / All tabs with counts, add a subscriber, unsubscribe, delete, open a reader's unsubscribe link, export CSV (subscribed only or everyone) with each reader's unsubscribe link for the mailing tool. The platform sends no email itself.
  - `mediaverse:demo` adds 12 demo sign-ups per site. Checked in the browser on all three themes and through the full sign-up and unsubscribe flow.
  - Tests: `Modules/Newsletter/tests/Feature/NewsletterTest.php`.
- [x] **Markets** module (branch `phase-10-markets`):
  - `Modules/Markets`: `market_instruments` table in every site database (symbol, name, group, decimals, position, ticker / active flags, latest quote); `MarketInstrumentRepository`, `MarketService` (create, update, delete, reorder, default instruments, refresh, theme data). Prices come from a `MarketDataProvider` chosen with `MARKETS_PROVIDER`: `demo` (made-up prices, no key, labelled "Demo prices") or `twelvedata` (needs a plan licensed for public display).
  - Per-site switch: site dashboard **Settings → Markets** (on / off, ticker bar, `/markets` page); off by default. `markets:refresh` runs every `MARKETS_REFRESH_MINUTES` (15) on every active site with markets on; a provider error is logged and the old prices stay.
  - Public: every theme gets `$markets` (cached, flushed after a refresh or an instrument change). Ticker bar (`<x-theme::market-ticker />`, finance has its own under the header), finance home markets overview, `/markets` page (base page + finance page). Up green, down red.
  - Admin: **Content → Markets**: instruments with price, change and quote time; add / edit / delete, drag-and-drop order, "Refresh prices now", "Add default instruments" (14: indices, stocks, currencies, commodities, crypto).
  - `mediaverse:demo` turns markets on for finance with the default instruments and demo prices.
  - Tests: `Modules/Markets/tests/Feature/MarketsTest.php` (written, not run yet).
- Comments, if wanted.
- [x] Deployment guide: Nginx with wildcard/custom domains, SSL per domain, queue worker, scheduler, backups for every site database. Done: [docs/DEPLOYMENT.md](../DEPLOYMENT.md).
