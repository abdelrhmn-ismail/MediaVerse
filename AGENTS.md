# MediaVerse — Rules for every developer and AI agent

These rules are mandatory for all code in this repository. Read them before writing code.
Project context, local environment and progress: [CLAUDE.md](CLAUDE.md). Full plan: [docs/PLAN.md](docs/PLAN.md). Phase checklists: [docs/phases/](docs/phases/README.md).

MediaVerse is one Laravel 13 codebase that runs several English news sites (multi-tenant, one database per site, `stancl/tenancy` v3), with one Filament v5 admin panel on the central domain. The product is article-based and should stay **simple**: prefer the plain solution over the clever one.

---

## 1. General

- Everything in the product is English: UI, content, code, comments, docs, commit messages. The one exception is the admin panel, which is shown in each admin's language (section 5).
- PHP 8.4. Every PHP file starts with `declare(strict_types=1);`. Type all parameters and return values.
- Feature code lives in a module under `Modules/` (`nwidart/laravel-modules`). `app/` holds only framework-level setup (tenancy, the `Tenant` and `User` models, panel provider).
- Site (tenant) tables: migrations in the module's `database/migrations/tenant/`. Central tables: `database/migrations/`.
- No new Composer or npm package without a clear reason stated in the commit message.
- Each phase is built on its own `phase-N-name` branch and merged into `main` when its checklist in `docs/phases/` is done. Tick the steps there as you go.

## 2. Where data lives: central vs site databases

| Central database (`mediaverse_central`) — global only | Each site's database (`mv_tenant_{id}`) — everything of that site |
|---|---|
| Sites (tenants): id, name, theme, niche, status | Categories, sub-categories, tags, articles, authors, pages |
| Domains of each site | SEO data of every item, and the site's SEO defaults |
| Admin users and roles | Site settings: branding, contact, social, verification codes |
| Cross-site analytics summary (daily totals per site) | Visits, visitors, page views and the site's analytics roll-ups |
| Cache, sessions, queued jobs | |

Rules:
1. Every site database has **exactly the same structure**: site tables are created only by migrations in `Modules/*/database/migrations/tenant/`. Never add a table or column to one site only. Sites differ in data and theme, never in schema.
2. Anything that belongs to one site goes in that site's database, never in the central `tenants.data` column.
3. Site files (images, logos) are saved only through `Modules\Core\Support\SiteMedia` (admin fields: `Modules\Core\Filament\MediaUpload`), on the media disk (`MEDIA_DISK`: local `public` or Cloudflare `r2`) under `{site_id}/{folder}/...`. Folders come from `Modules\Core\Enums\MediaFolder` only; never call `Storage` directly for site media.
4. Code that reads site data runs with tenancy initialized (public site requests by domain; admin through the site switcher). Admin screens for site data use the `RequiresSelectedSite` trait.

## 3. Backend: Service + Repository

Business logic is separated from database access.

```
Controller / Filament page / Command / Job
            │  calls
            ▼
        Service            ← business logic, rules, orchestration (no query building)
            │  calls
            ▼
  RepositoryInterface      ← contract, bound in the module's service provider
            │  implemented by
            ▼
   Eloquent Repository     ← the only place that builds queries
            │
            ▼
          Model            ← relations, casts, small accessors; no business logic
```

### Rules
1. **Repositories** are the only classes that query the database.
   - Interface: `Modules/{Module}/app/Repositories/Contracts/{Name}RepositoryInterface.php`, extending `Modules\Core\Repositories\Contracts\RepositoryInterface`.
   - Implementation: `Modules/{Module}/app/Repositories/Eloquent/{Name}Repository.php`, extending `Modules\Core\Repositories\Eloquent\BaseRepository`.
   - Bind interface → implementation in the module service provider's `public array $bindings`.
   - Methods are named after what they return: `findBySlug()`, `latestPublished(int $limit)`, `popularInCategory()`. No generic "query everything" methods that leak query builders out.
2. **Services** hold the business logic: `Modules/{Module}/app/Services/{Name}Service.php`.
   - Depend on repository **interfaces** (constructor injection), never on Eloquent query builders.
   - One public method per use case: `create()`, `update()`, `publish()`, `schedule()`, `delete()`.
   - Business rules are enforced here (e.g. "the last Super Admin cannot be demoted"), so every entry point (Filament, controller, command, job) gets them.
   - Throw `ValidationException` for rule violations users should see.
3. **Controllers, Filament pages, commands and jobs are thin**: validate input, call one service method, return a response/view. No queries, no business rules.
4. **Filament**:
   - Create/edit/delete go through the service: override `handleRecordCreation()` / `handleRecordUpdate()` on the pages and use `DeleteAction::make()->using(...)`.
   - Table listings may use Filament's Eloquent query (Filament requires a query builder); keep filters and query tweaks small.
   - Resource layout: `Filament/Resources/{Plural}/{Name}Resource.php` + `Schemas/{Name}Form.php` + `Tables/{Plural}Table.php` + `Pages/`. Modules' Filament classes are registered automatically by `Modules\Core\Filament\ModulesPlugin`.
5. **Models**: relations, casts, scopes and tiny accessors only (e.g. `isActive()`, `url()`).
6. **Enums** for fixed value sets (statuses, roles, niches), implementing Filament's `HasLabel` / `HasColor` where shown in the admin.
7. Interfaces are for repositories (and anything with more than one implementation). Do not add interfaces for services unless a second implementation exists.

### Module layout
```
Modules/{Module}/
├── app/
│   ├── Console/                 # artisan commands (thin, call services)
│   ├── Enums/
│   ├── Filament/Resources/      # admin screens (thin, call services)
│   ├── Http/Controllers/Front/  # public site controllers (thin, call services)
│   ├── Models/
│   ├── Providers/               # {Module}ServiceProvider with $bindings, $commands
│   ├── Repositories/
│   │   ├── Contracts/           # interfaces
│   │   └── Eloquent/            # implementations
│   └── Services/
├── config/config.php            # read as config('{module}.key')
├── database/
│   ├── migrations/              # central tables
│   ├── migrations/tenant/       # site tables
│   ├── factories/
│   └── seeders/
├── routes/tenant.php            # public site routes, if the module has any
└── tests/Feature/
```

## 4. Frontend: themes in plain Blade

Each public site renders one theme from `resources/themes/{theme}`. Shared pieces live in `resources/themes/base`, and any view missing from a theme falls back to `base`.

**One backend, different front ends.** Every site uses the same controllers, services, routes and database structure, and receives the same data. What differs is only the theme: each site has its own front-end code and its own way of showing the home page, articles, categories, tags and authors (layout, cards, grids, sections). Never add a site-specific branch (`if site == finance`) to a controller or service; put the difference in that site's theme views. Themes have **no sidebar**.

### Rules
1. **Plain Blade + Blade components only.** No Livewire, Alpine, Vue, React or other JS framework on the public sites. Small vanilla JS in the theme's `js/app.js` is allowed (mobile menu, search toggle, share buttons).
2. **Keep it basic.** Simple, readable markup and Tailwind classes. No clever abstractions.
3. **Everything is split into its own file**, with this exact structure in every theme:
   ```
   resources/themes/{theme}/
   ├── views/
   │   ├── layouts/
   │   │   └── app.blade.php          # html/head/body skeleton only; includes partials, yields content
   │   ├── partials/
   │   │   ├── head.blade.php         # meta, fonts, Vite assets
   │   │   ├── header.blade.php
   │   │   ├── nav.blade.php
   │   │   └── footer.blade.php
   │   ├── components/                # reusable UI: <x-theme::article-card />
   │   │   ├── article-card.blade.php
   │   │   ├── article-list.blade.php
   │   │   ├── category-block.blade.php
   │   │   └── ...
   │   ├── sections/                  # big blocks of a page (home hero, latest, most read)
   │   └── pages/                     # one file per route: home, article, category, tag, author, search, page
   ├── css/app.css
   └── js/app.js
   ```
4. **Pages compose, components render.** A page file only arranges sections/components; markup that appears twice becomes a component.
5. **No logic in views**: no queries, no model method chains that hit the database, no `@php` blocks with business logic. Controllers pass ready data (from services) to the view.
6. **Components** are anonymous Blade components with typed `@props`, named in kebab-case, used as `<x-theme::name />`. Shared ones (seo-meta, pagination, image, time-ago, share-buttons) live in `base`.
7. Views are referenced through the theme namespace only: `view('theme::pages.article')`. Never hard-code a theme name in a controller.
8. Each theme has its own CSS/JS entry in `vite.config.js`. A site loads only its own theme's assets.
9. Accessible, semantic HTML (`header`, `nav`, `main`, `article`, `footer`, alt text on images), mobile first.

## 5. Admin languages (translations)

The admin panel (both Filament panels) is in English by default and in Arabic for admins who pick it in the user menu. Public sites, content, AI prompts, CSV files and emails stay English.

1. **No direct text in admin code.** Every label, heading, description, placeholder, helper text, notification, empty state and Blade text of the admin goes through a key: `__('file.key')`, `trans_choice()` for counts, `:placeholders` for values (never glue translated pieces together).
2. **Files:** `resources/lang/{locale}/{file}.php`, one file per module (`articles.php`, `seo.php`, ...) plus shared ones: `common.php`, `nav.php` (sidebar), `fields.php` (default field / column / filter labels), `actions.php` (default action labels), `enums.php`. Keys look like `{file}.{screen}.{text}`. Every key exists in **every** language.
3. **Pages and resources** use the `TranslatedPage` / `TranslatedResource` traits with `protected static string $lang = 'module.screen'`; sidebar groups come from `NavGroups`. **Enums** use the `TranslatedEnum` trait; `englishLabel()` is for AI prompts and data that must stay English.
4. **Service messages** an admin can see (`ValidationException`, notifications) are keys too. Text that is saved (SEO issues, logs) stays English.
5. **Views:** logical CSS (`text-align: start`, `margin-inline-start`), dates with `translatedFormat()`. Numbers keep Western digits in every language.
6. **New language:** add `resources/lang/{code}/` (copy `en`, translate) and one line in `config/admin-locales.php`. No code changes.
7. **Helper:** `python3 scripts/admin_text_to_keys.py` finds fixed English text in Filament code and admin Blade views and swaps it for keys (dry run first, then `--write`; texts already in the lang file reuse their key). It writes the Arabic to translate in `storage/app/lang-todo.json`; fill it and run `--apply-todo`. Texts with values are listed for a hand-made `:placeholder`.
8. Run `php artisan lang:check` before committing: same keys in every language, same placeholders, no unknown keys, no direct text in Filament code.

## 6. Tests

- Pest. Module tests in `Modules/{Module}/tests/Feature`; framework/tenancy tests in `tests/Feature`.
- Tests run on real MySQL (each site has its own database), so they are slow: run the tests of the module you changed (`php vendor/bin/pest Modules/Sites`), the full suite before merging a phase.
- Test services directly, and Filament pages with Livewire tests for the main flows.
