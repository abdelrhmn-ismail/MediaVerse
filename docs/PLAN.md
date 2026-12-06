# MediaVerse — Implementation Plan

A single Laravel codebase that runs several English news sites (multi-tenant, database-per-tenant), managed from one Filament admin panel.

Coding rules every contributor and AI agent follows (service + repository backend, theme structure): [AGENTS.md](../AGENTS.md).

| Site (tenant) | Niche | Theme folder |
|---|---|---|
| Finance | Business, economy, markets, stocks | `resources/themes/finance` |
| Gaming | Gaming news, reviews, guides | `resources/themes/gaming` |
| News | General news | `resources/themes/news` |

More sites can be added later from the admin panel without code changes, as long as they reuse an existing theme.

---

## 1. Stack (versions checked 2026-12-06)

| Part | Choice | Version |
|---|---|---|
| Framework | Laravel | 13 (framework v13.45, skeleton v13.11) |
| PHP | PHP | 8.4 (Laravel 13 needs ^8.3) |
| Multi-tenancy | `stancl/tenancy` | v3.10.1, multi-database, domain identification |
| Modules | `nwidart/laravel-modules` | v13.6 |
| Admin panel | Filament | v5.12 (admin only, central domain) |
| Database | MySQL | 8.0 (one central DB + one DB per site) |
| Frontend | Blade + Blade components, Tailwind CSS 4, Vite 8 | one theme folder per site |
| Queue / cache | `database` driver to start, Redis later if needed | |

### Environment status
Current status and local commands are kept in [CLAUDE.md](../CLAUDE.md).

---

## 2. Architecture

```
                    ┌──────────────────────────────────────┐
  admin.mediaverse  │  CENTRAL APP                         │
  .localhost  ────► │  Filament panel (/admin)             │
                    │  central DB: mediaverse_central      │
                    │   tenants, domains, admins,          │
                    │   site_daily_stats (analytics roll-up)│
                    └───────────────┬──────────────────────┘
                                    │ tenancy()->initialize($site)
          ┌─────────────────────────┼─────────────────────────┐
          ▼                         ▼                         ▼
 finance.mediaverse.localhost  gaming.mediaverse.localhost  news.mediaverse.localhost
 DB: mv_tenant_finance         DB: mv_tenant_gaming         DB: mv_tenant_news
 theme: finance                theme: gaming                theme: news
```

- **Central domain** (`admin.mediaverse.localhost`): only the Filament admin. No public site.
- **Tenant domains**: each domain maps to one site (stancl `domains` table). The request finds the tenant, switches the DB connection, cache prefix and storage disk, then renders that site's theme.
- Local development uses `*.localhost`, which browsers resolve to 127.0.0.1 without editing `/etc/hosts`.

### Tenancy configuration (stancl v3)
- `Tenant` model (central) with custom columns: `id` (slug, e.g. `finance`), `name`, `theme`, `niche`, `status` (active/draft/maintenance), `settings` JSON (logo, colors, social links, SEO defaults, contact email).
- Bootstrappers enabled: Database, Filesystem, Queue, plus a custom `CachePrefixBootstrapper` (stancl's cache bootstrapper needs cache tags, which the database store lacks).
- The `Tenant` model lives in `app/Models/Tenant.php`, next to the tenancy setup; the Sites module only adds its admin screens.
- Database naming: `mv_tenant_{id}`.
- Tenant migrations live in each module under `Database/Migrations/tenant` and run with `php artisan tenants:migrate`.
- Creating a site from Filament fires `TenantCreated`, which creates the DB, migrates it, and seeds default categories and pages.
- Routes: `routes/web.php` holds central routes only. Tenant routes are loaded from each module with the `InitializeTenancyByDomain` + `PreventAccessFromCentralDomains` middleware.

---

## 3. Modules (`nwidart/laravel-modules`)

Each module owns its models, migrations (central and/or tenant), Filament resources, front controllers, routes and tests.

| Module | DB | What it holds |
|---|---|---|
| **Core** | – | Shared base classes, helpers, settings service, theme resolver, base Blade components |
| **Sites** | central | Filament `SiteResource` for the `App\Models\Tenant` model (create site, domains, theme, settings, status), site switcher |
| **Admins** | central | Admin users, roles (Super Admin, Editor), Filament auth |
| **Articles** | tenant | Articles, categories, tags, publish workflow (draft / scheduled / published), featured / breaking flags, reading time, Filament resources, front controllers |
| **Authors** | tenant | Author profiles (name, bio, avatar, socials) shown on articles and author pages |
| **Media** | tenant | Image uploads per site (tenant storage disk), featured images, image sizes |
| **Pages** | tenant | Static pages: About, Contact, Privacy, Terms |
| **Analytics** | tenant + central | Page-view tracking, daily roll-ups, dashboard widgets, global aggregation |
| **Seo** | tenant | Meta tags, Open Graph, `NewsArticle` schema.org JSON-LD, `sitemap.xml`, `news-sitemap.xml`, RSS feed, `robots.txt` |
| **Newsletter** *(phase 2)* | tenant | Subscriber capture form and list export |
| **Markets** *(phase 2, finance only)* | tenant | Stock ticker bar / market widgets, behind a per-site feature flag |

Module layout example:
```
Modules/Articles/
├── app/
│   ├── Models/ (Article, Category, Tag)
│   ├── Filament/Resources/ (ArticleResource, CategoryResource, TagResource)
│   ├── Http/Controllers/Front/ (ArticleController, CategoryController, TagController)
│   ├── Actions/ (PublishArticle, ...)
│   └── Providers/ArticlesServiceProvider.php
├── database/
│   ├── migrations/tenant/
│   ├── factories/
│   └── seeders/
├── routes/tenant.php
└── tests/
```

Every module's service provider registers its Filament resources/pages/widgets into the admin panel, so modules plug in without editing the panel provider.

---

## 4. Admin panel (Filament v5, central only)

URL: `http://admin.mediaverse.localhost/admin`

### Site switcher (top bar dropdown)
- Options: **All sites** (default) and each site (Finance, Gaming, News, ...).
- The choice is stored in the session. A persistent panel middleware reads it and calls `tenancy()->initialize($site)` on every request, Livewire requests included, so site-scoped resources read and write that site's DB.
- Filament's built-in tenancy is single-database, so it is **not** used; the switcher is custom and drives stancl.
- Each dropdown entry also has a "View site ↗" link that opens the public domain.

### Navigation
| When "All sites" is selected | When one site is selected |
|---|---|
| Global dashboard | Site dashboard |
| Sites (create / edit / domains / themes) | Articles, Categories, Tags |
| Admin users | Authors, Media, Pages |
| | Site settings (logo, colors, socials, SEO defaults) |

### Dashboards
The admin should feel like a full CMS / database admin console, with analysis on every screen, not a stock Filament install. Analytics get their own section (Overview, Realtime, Acquisition, Audience, Content) in phase 4; the rest of the advanced admin (command center, content operations, SEO health, site health) is phase 7.

**Global dashboard (All sites)**
- Stat cards: total views today / 7d / 30d, articles published (30d), active sites.
- Line chart: daily views per site (one line per site).
- Bar chart: articles published per site.
- Table: top 10 articles across all sites (site badge, title, views).
- Site cards: each site's views, trend vs previous period, last published article, "Open site" link.

**Site dashboard (one site)**
- Stat cards: views, unique visitors, published articles, drafts / scheduled.
- Views over time, top articles, top categories, top referrers, device split.
- Latest drafts, for quick editing.

---

## 5. Analytics

Full design, packages and privacy rules: [docs/phases/phase-4-analytics.md](phases/phase-4-analytics.md). Everything is recorded in each site's own database; the central database keeps only daily totals per site.

---

## 6. Frontend (Blade themes)

Plain Blade with Blade components. No SPA, no Livewire on the public sites.

**Each site has its own front end, on one shared backend.** All sites use the same controllers, services, routes and database structure, and get the same data. Each theme has its own code and its own way of presenting the home page, article pages, category pages, tags and authors, so no two sites look alike. Site differences live only in the theme views, never as site checks in controllers. No sidebar on any theme. Tailwind 4 + a little vanilla JS (mobile menu, search toggle, share buttons).

### Folder structure
```
resources/themes/
├── base/                         # fallback views + shared components used by all themes
│   ├── views/
│   │   ├── components/ (seo-meta, pagination, share-buttons, image, time-ago, ...)
│   │   └── errors/ (404, 500, maintenance)
│   └── css/base.css
├── finance/
│   ├── views/
│   │   ├── layouts/app.blade.php
│   │   ├── partials/ (header, footer, nav, ticker-bar)
│   │   ├── components/ (article-card, article-hero, category-block, market-widget, ...)
│   │   └── pages/ (home, article, category, tag, author, search, page)
│   ├── css/app.css
│   └── js/app.js
├── gaming/   (same structure, its own look: dark UI, review score badges, platform tags)
└── news/     (same structure, its own look: classic newspaper grid, breaking-news bar)
```

### How a theme is resolved
- `Core` registers a `ThemeManager`. After tenancy starts, it reads `tenant()->theme` and:
  - adds the view namespace `theme::` → `resources/themes/{theme}/views`, falling back to `resources/themes/base/views`;
  - registers anonymous components so `<x-theme::article-card :article="$article" />` resolves to the active theme (falling back to base);
  - tells Vite which entry points to load (`resources/themes/{theme}/css/app.css`, `.../js/app.js`).
- Front controllers in the modules always return `view('theme::pages.article', ...)`, so controllers are shared and only the views differ per site.
- `vite.config.js` declares one input pair per theme, so each site ships only its own CSS/JS.

### Public pages per site
Home, article, category, tag, author, search, static page, RSS, sitemaps, 404/500.

Home sections (each theme lays them out its own way): breaking/featured hero, latest, per-category blocks, most read (from analytics), newsletter box.

---

## 7. Data model (tenant DB)

- `categories`: name, slug, description, color, parent_id, sort_order, is_featured
- `tags`: name, slug
- `authors`: name, slug, bio, avatar, socials JSON
- `articles`: title, slug, excerpt, body (rich text), featured_image, category_id, author_id, status, published_at, is_featured, is_breaking, reading_time, views_count, seo_title, seo_description, og_image
- `article_tag` (pivot)
- `media`: path, alt, caption, width, height, size
- `pages`: title, slug, body, status
- `page_views`, `daily_stats`
- `settings` (key/value, site-level options not stored on the tenant record)

Central DB: `tenants`, `domains`, `users` (admins), `site_daily_stats`, Laravel's jobs/cache/sessions tables.

Article body editing uses Filament's RichEditor with image uploads into the site's storage.

---

## 8. Build phases

Step-by-step checklist for each phase: [docs/phases/](phases/README.md).

| # | Phase | Result you can check |
|---|---|---|
| 0 | Environment: intl, PHP 8.4 default, Node 22, MySQL DB + user, `.env` | `php artisan about` runs clean |
| 1 | Install stancl/tenancy, laravel-modules, Filament; configure multi-DB tenancy and domain routing | Creating a tenant creates its DB |
| 2 | **Core**, **Sites**, **Admins** modules; Filament panel + login; Sites CRUD | Create the 3 sites from the admin |
| 3 | Site switcher + **Seo**, **Articles** (categories/sub-categories, tags, articles), **Authors** modules; full SEO fields in the admin; default categories per niche | Pick Finance, write an SEO-ready article |
| 4 | **Visitor analytics**: device-detector, referrer/UTM classification, GeoIP, sessions, engaged time; site + all-sites dashboards | Each visit shows source, device, country, pages |
| 5 | Theme system + `base` theme + front controllers/routes | Each domain renders its articles |
| 6 | Build the 3 themes: finance, gaming, news | 3 visually different sites |
| 7 | **Advanced admin panel**: own look, command-center dashboard, content operations, SEO health report, site/database health, activity log, global search | The admin sees every site's state and what needs attention |
| 8 | SEO output on the sites: meta tags, JSON-LD, sitemaps, RSS, robots | Valid sitemap/RSS per site |
| 9 | Demo seeders (realistic articles per niche), feature tests, caching (page/fragment cache per tenant), README | `php artisan mediaverse:demo` sets everything up |
| 10 | *(later)* Newsletter, Markets widgets, scheduled publishing UI polish, deployment guide (Nginx wildcard domains, queue worker, scheduler) | |

Tests: Pest, with a helper that creates a temporary tenant per test; feature tests for tenancy isolation (site A cannot see site B's articles), publishing, theme resolution and analytics roll-ups.

---

## 9. Decisions to confirm before starting

1. **Site names / brands**: placeholders are "Finance", "Gaming", "News". Do you want real brand names for each site?
2. **Domains**: local `finance.mediaverse.localhost` etc. Do you already have production domains?
3. **Admin roles**: only a Super Admin to start, or Editors limited to certain sites as well?
4. **Comments** on articles: not planned. Needed?
5. **Phase 2 items** (Newsletter, Markets widgets): keep for later, or include in the first build?
