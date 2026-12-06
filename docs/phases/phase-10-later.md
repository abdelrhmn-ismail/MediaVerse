# Phase 10 — Later

Not part of the first build unless you decide otherwise (PLAN.md §9).

- [x] **Newsletter** module (branch `phase-10-newsletter`, chosen by the owner):
  - `Modules/Newsletter`: `newsletter_subscribers` table in every site database (email, status, secret token, source page, dates); `SubscriberRepository`, `NewsletterService` (subscribe, resubscribe, unsubscribe, delete, counts, CSV).
  - Public: `<x-theme::newsletter-box />` in the footer of every theme (finance, gaming, news, base; own title and text per theme) and a `/newsletter` page. Single opt-in; honeypot field and 5 sign-ups per minute per IP against spam; the source page is recorded. Unsubscribe link `/newsletter/unsubscribe/{token}` asks first and unsubscribes on POST (mail scanners open links), noindex.
  - Admin: **Audience → Newsletter** for the selected site: Subscribed / Unsubscribed / All tabs with counts, add a subscriber, unsubscribe, delete, open a reader's unsubscribe link, export CSV (subscribed only or everyone) with each reader's unsubscribe link for the mailing tool. The platform sends no email itself.
  - `mediaverse:demo` adds 12 demo sign-ups per site. Checked in the browser on all three themes and through the full sign-up and unsubscribe flow.
  - Tests: `Modules/Newsletter/tests/Feature/NewsletterTest.php`.
- **Markets** module (finance only): ticker bar and market widgets from a data provider, behind a per-site feature flag.
- Comments, if wanted.
- [x] Deployment guide: Nginx with wildcard/custom domains, SSL per domain, queue worker, scheduler, backups for every site database. Done: [docs/DEPLOYMENT.md](../DEPLOYMENT.md).
