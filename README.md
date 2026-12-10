# MediaVerse

One Laravel codebase that runs several English news sites (Finance, Gaming, General News).
Each site has its own database, its own domain and its own theme. All sites are managed from one Filament admin panel.

- **Rules for all code** (Service + Repository, theme structure): [AGENTS.md](AGENTS.md)
- **Full plan:** [docs/PLAN.md](docs/PLAN.md)
- **Build phases and progress:** [docs/phases/](docs/phases/README.md)
- **Theme data contract** (what every page view receives): [resources/themes/README.md](resources/themes/README.md)
- **Deploying to a server** (Nginx, SSL, workers, backups): [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)

## Stack

Laravel 13 · PHP 8.4 · MySQL 8 · `stancl/tenancy` v3 (one database per site, sites found by domain) · `nwidart/laravel-modules` (feature code in `Modules/`) · Filament v5 (admin panel only) · plain Blade + Tailwind 4 + Vite for the public sites · Pest on real MySQL.

## Setup (local)

You need PHP 8.4 with `intl` and `pdo_mysql`, Composer, Node 22 and MySQL 8.

1. **Install the packages**
   ```bash
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   ```
2. **Create a MySQL user** that can create databases. Each site gets its own database, `mv_tenant_{site}`.
   ```sql
   CREATE USER 'mediaverse'@'localhost' IDENTIFIED BY 'secret';
   GRANT ALL ON `mediaverse\_%`.* TO 'mediaverse'@'localhost';
   GRANT ALL ON `mv\_%`.* TO 'mediaverse'@'localhost';
   CREATE DATABASE mediaverse_central;
   ```
   Put the password in `.env` (`DB_PASSWORD`).
3. **Migrate the central database and set up the demo**
   ```bash
   php artisan migrate
   php artisan mediaverse:demo
   ```
4. **Run it**
   ```bash
   npm run build          # or `npm run dev` while working on themes
   php artisan serve --port=8010
   ```
   `*.localhost` always points to your own machine, so you don't need to edit the hosts file.

   | What | URL |
   |---|---|
   | Admin panel | http://admin.mediaverse.localhost:8010/admin |
   | Finance site | http://finance.mediaverse.localhost:8010 |
   | Gaming site | http://gaming.mediaverse.localhost:8010 |
   | News site | http://news.mediaverse.localhost:8010 |

5. **Background tasks.** Some work runs on a schedule: publishing scheduled articles, hourly analytics roll-ups, pruning old data and updating the GeoIP database.
   - Locally, keep `php artisan schedule:work` running.
   - In production, add one cron line: `* * * * * php artisan schedule:run`.

6. **Visitor countries (optional)**
   ```bash
   php artisan analytics:update-geoip
   ```
   This downloads the free DB-IP country/city database to `storage/app/geoip/`.

## The demo command

```bash
php artisan mediaverse:demo
```

It creates the finance, gaming and news sites. Each one gets:
- its own database
- the niche's default categories
- 40 demo articles, with authors, tags and cover images
- no visits: analytics start at zero and count only real visitors
- a few newsletter sign-ups

It also creates a Super Admin and prints the login: `admin@mediaverse.localhost` with a random password.

Running it again keeps the existing sites and the admin as they are. Options:

| Option | Meaning |
|---|---|
| `--fresh` | Delete the three demo sites (and their databases) first, then build them again |
| `--articles=40` | Demo articles per site |
| `--domain=mediaverse.localhost` | Base domain; sites get `finance.<domain>`, ... |
| `--email=` / `--password=` | Super Admin login |

The demo command refuses to run in production.

## Other commands

| Command | What it does |
|---|---|
| `php artisan mediaverse:admin` | Create a Super Admin (asks for name, email and password) |
| `php artisan articles:demo {site} --count=40` | Add demo articles to one site |
| `php artisan articles:seed-defaults {site?}` | Create the niche's default categories on sites that have none |
| `php artisan articles:publish-scheduled` | Publish scheduled articles that are due (every minute) |
| `php artisan analytics:rollup` | Build the daily analytics totals (hourly; `--days=400` rebuilds the past from the raw visits) |
| `php artisan analytics:weekly-report` | Email each site's weekly analytics summary to its editors (Mondays 07:00) |
| `php artisan seo:rescore` | Recalculate the SEO score of every article |
| `php artisan seo:search-console --site=finance` | Copy clicks, searches and index status from Google Search Console (daily at 06:10) |
| `php artisan tenants:migrate` | Run new site migrations on every site database |
| `php artisan newsroom:plan --site=finance` | Plan the next round of today's articles from the found stories (hourly; `--whole-day` fills the day) |
| `php artisan newsroom:write --site=finance` | Write the planned stories whose time is near (every 5 minutes; checked, then filed by the review mode) |
| `php artisan newsroom:follow-up --site=finance` | Propose updates to articles of the last 48 hours whose story has new reporting (hourly) |
| `php artisan newsroom:fast-lane --site=finance` | Write rising stories now as short "Developing" pieces and keep them updated (every 5 minutes) |
| `php artisan newsroom:telegram` | Carry out the Approve / Reject buttons pressed in the Telegram bot (every minute) |
| `php artisan newsroom:daily-report` | Send the day's newsroom numbers to Telegram (21:00) |
| `php artisan newsroom:data-articles [--report=market_close] [--force]` | Write the data articles that are due (market close on weekdays after 21:20 UTC, crypto daily after 13:00) |
| `php artisan newsroom:events [--import]` | Plan event previews and news pieces (every 15 minutes); `--import` reads FRED and Finnhub first (05:20) |
| `php artisan seo:internal-links` | Re-read the links between articles (weekly); shows how many live articles nothing links to |
| `php artisan newsroom:refresh --site=finance [--limit=3]` | Refresh old articles that lost traffic or went out of date, from fresh sources; same URL (05:50) |
| `php artisan newsroom:opportunities --site=finance` | New articles and sections from the site's Google searches with no good page (06:40) |
| `php artisan newsroom:headline-tests --site=finance` | Headline tests: switch headlines once a day, keep the one clicked more (03:05) |
| `php artisan newsroom:rules --site=finance` | Run the site's rules ("when this happens, do that") (every 15 minutes) |
| `php artisan newsroom:brief --site=finance [--no-send]` | Write the morning brief about yesterday and send it on Telegram (07:10) |
| `php artisan newsroom:alerts --site=finance` | Smart alerts about unusual numbers, with the AI's likely reason (hourly at :07) |
| `php artisan newsroom:seo-fix --site=finance [--limit=3]` | Fix the SEO problems of the weakest articles with the AI (04:30) |
| `php artisan newsroom:learn-style` | Suggest style rules from what editors change in AI drafts (weekly) |
| `php artisan newsroom:eval --site=finance [--limit=5]` | Score the AI writer on the eval set (by hand after a prompt change; real AI calls) |
| `php artisan media:sizes {site?} [--force]` | Make the responsive image sizes (WebP copies for `srcset`) of images saved before step 7 of phase 17; new uploads get them at once |
| `php artisan distribution:send [--site=finance]` | Send social posts and web push alerts still waiting after their article went live (every 5 minutes; normally the queue sends them at once) |
| `php artisan lang:check` | Check the admin translations (same keys in English and Arabic, no direct text in admin code) |

## Tests

```bash
php vendor/bin/pest                       # everything (slow: each test creates real MySQL databases)
php vendor/bin/pest Modules/Articles      # one module
```

Tests use `mediaverse_testing` and site databases prefixed with `mv_test_tenant_` (see `phpunit.xml`). Create the database once:

```sql
CREATE DATABASE mediaverse_testing;
```

## How it is put together

- **Central database** (`mediaverse_central`): sites, their domains, admin users, cross-site analytics totals, cache, sessions and jobs.
- **Each site's database** (`mv_tenant_{id}`): categories, articles, tags, authors, SEO data, site settings and that site's analytics.
  - Every site database has exactly the same tables.
  - Site tables are created only by migrations in `Modules/*/database/migrations/tenant/`.
- **Requests.**
  - A request to a site domain switches to that site's database (`routes/tenant.php`, `site` middleware group).
  - Each site has its own dashboard at `/admin/site/{site}` ("Open dashboard" on the Sites list). The platform panel at `/admin` keeps only platform screens (sites, admins, all-sites reports).
- **Modules** in `Modules/`: Core, Sites, Admins, Articles, Authors, Seo, Analytics, Activity, Newsletter, Media, Comments, Pages, Markets, Integrations, Newsroom, Distribution.
  - Each module has its services, repositories, admin screens, routes and tests.
  - Controllers and admin screens call services, and only repositories query the database ([AGENTS.md](AGENTS.md)).
- **Caching.**
  - What the home page shows, "most read", sitemaps and RSS feeds are cached per site (`Modules\Core\Support\ContentCache`).
  - The cache is rebuilt as soon as an article, category, tag, author or SEO setting is saved.

- **Admin languages.**
  - The admin is in English by default. Each admin can switch to Arabic (right to left) from the user menu; the choice is saved on the admin.
  - Texts live in `resources/lang/{en,ar}`. To add a language, add a folder there and one line in `config/admin-locales.php`. Public sites stay English.

- **Newsletter.**
  - Readers sign up with the box in every theme's footer, or on `/newsletter`. Each site has its own list.
  - In the admin, **Audience → Newsletter** lists the subscribers. You can add one by hand, unsubscribe or delete, and export a CSV.
  - The CSV includes each reader's personal unsubscribe link. The platform sends no email itself: import the CSV into your mailing tool and use that link in the emails.

- **Site dashboard (per site).**
  - Roles: Super Admin, Editor, Writer. Writers save drafts and send them to **Pending review**; editors publish.
  - **Pages** (About, Contact, Privacy, ...) at `/{slug}`, and **Navigation** for the header and footer menus.
  - **Header & footer**: footer text, copyright line (`{year}`, `{site}`), custom code in `<head>`, after `<body>` and before `</body>` (Google Analytics, ads, verification).
  - **Media library**: every image of the site with alt text, caption and credit (`php artisan media:sync` indexes files already on disk, old and new layout).
  - **Comments** under articles: held for moderation by default (Pending / Approved / Spam), on/off and auto-approve per site.
  - **SEO tools**: redirects (made automatically when an article, category or page URL changes), 404 monitor, robots.txt editor, IndexNow, index rules.
  - Uploads all go through `Modules\Core\Support\SiteMedia` (WebP, max 2000 px), on the `public` disk locally or Cloudflare R2 (switched on in Integrations → Storage).
  - Media layout: `{site}/{folder}/...` (e.g. `finance/branding/finance-logo-d4e5f6.webp`, `finance/articles/2026/12/...`). Allowed folders: articles, branding, authors, pages, library, categories, seo, platform (`Modules\Core\Enums\MediaFolder`); articles and library are split by year/month; central files go to `platform/`. A replaced or removed file is deleted when nothing else uses it. Files saved before phase 13 (`sites/{site}/...`) keep working.
  - Moving local files to R2: `php artisan media:move-to-r2 --dry-run`, then `php artisan media:move-to-r2` (see [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md#7-site-media-on-cloudflare-r2)).

- **Autopilot (per site, phase 19).** Each part is off until it is turned on in **Settings → Newsroom → Autopilot**. AI changes follow the site's review mode (wait for an editor, apply when confident, or apply on their own) and never change a URL.
  - **Refreshes** (Content → Refreshes): old articles that lost traffic, show a past year or outdated prices are rewritten from fresh sources, with a dated "Updated" line.
  - **Search opportunities**: Google searches with no good page become planned articles; searches an article ranks 8–20 for get a new section (also buttons in SEO tools → Search Console).
  - **Headline tests** (Content → Headline tests): two headlines take turns a day each; the one clicked more from list pages stays, and the writer learns from the winners.
  - **Rules** (Content → Rules): "when an article passes N views / gets N comments / loses Google clicks / is published in a category, or a category goes quiet, then repost, send a Telegram message, mark featured or breaking, plan a refresh or a story".
  - **Morning brief** (top of the site dashboard, and Telegram): yesterday's numbers in a short AI brief with buttons (apply the waiting refreshes, open the review queue, write the best search opportunity).
  - **Smart alerts** (site dashboard and Telegram): visits up or down against the same weekday, a new referring site, an article taking off, Google impressions falling, fact-check holds; each with the AI's likely reason.
  - **SEO fixer** (SEO tools → SEO fixes, and "Fix with AI" in SEO health): meta title and description, focus keyword, excerpt and image alt text written from the article; internal links added. URL, title and updated date stay.

- **Analytics (per site, sidebar group "Analytics").**
  - Pages: **Overview**, **Realtime**, **Geography** (world map, countries, cities per country), **Time on site**, **Behaviour** (entry / exit pages, scroll depth, next page, internal searches and searches with no results), **Sources** (websites, search, social, AI assistants, Google News / Discover, UTM campaigns), **Technology**, **When** (weekday × hour heat map, best hours to publish), **Articles** (every article, rising articles, one article over time with its sources and countries) and **Goals** (newsletter sign-ups, comments, outbound and share clicks, conversion per source and per article).
  - One date filter on every page (today, yesterday, 7 / 28 / 90 days, 12 months, custom dates) and "compare to previous period": every number shows its change.
  - Every report has a CSV download (the button on each table, or **Export CSV** at the top of the page).
  - Reports read daily roll-ups (`analytics:rollup`, hourly) and are cached per site; only today and Realtime read the raw visits. After upgrading, run `php artisan tenants:migrate` and then `php artisan analytics:rollup --days=400` once to fill the new reports for the past.
  - Goals: outbound and share clicks come from `analytics.js` (`POST /_mv/event`); newsletter sign-ups and comments from the `GoalReached` event that those modules dispatch. Rebuild the theme assets (`npm run build`) so the sites get the new script.
  - A weekly email goes to every Super Admin and Editor (site setting `analytics.weekly_report_emails` overrides the list, `analytics.weekly_report = false` turns it off; mail settings in `.env`).
  - The platform dashboard (`/admin`) shows all sites side by side with the same filter.

## Adding a new site

1. In the admin panel, go to **Sites → New site**.
2. Fill in:
   - **id**: a short slug, which also names the database (e.g. `tech` → `mv_tenant_tech`).
   - **name**
   - **niche**
   - **theme**
   - **domain(s)**: e.g. `tech.mediaverse.localhost` locally, or the real domain in production.
3. Save. The site's database is created and migrated, and the niche's default categories are added.
4. Pick the site in the site switcher (top bar) and set its branding, SEO and content.

From code, use `Modules\Sites\Services\SiteService::create()`.

## Adding a new theme

1. Create `resources/themes/{name}/` with the same folders as the other themes: `views/layouts`, `views/partials`, `views/components`, `views/sections`, `views/pages`, `css/app.css`, `js/app.js`.
   - Start by copying the closest theme.
   - Any view you leave out falls back to `resources/themes/base`.
2. Use only the data described in [resources/themes/README.md](resources/themes/README.md).
   - Every theme receives the same data.
   - No queries or logic in the views.
3. Run `npm run build`. Vite picks up every theme folder by itself.
4. The theme now appears in the site form's **Theme** list. Choose it for a site.

## Production notes

Full guide: [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md). In short:


- Point each site's domain at the app and add it to the site in the admin panel.
- Put the admin domain in `CENTRAL_DOMAINS`.
- Set `APP_ENV=production` and `APP_DEBUG=false`. The demo commands then refuse to run.
- Run `php artisan migrate --force` and `php artisan tenants:migrate --force` on each deploy.
- Run the scheduler (cron, see above).
- In `app/Providers/TenancyServiceProvider.php`, consider queueing site creation (`shouldBeQueued(true)`) and running a queue worker.
