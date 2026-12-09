# Phase 18 — Admin panel in Arabic and English

Branch: built on the current branch (`phase-15-ai-newsroom`), step by step. Asked by the owner (Dec 10, 2026):
- translate the whole dashboard;
- every text an admin sees goes through a translation key;
- the values live in files under `resources/`, so more languages can be added later.

For now there are two languages: **English (default)** and **Arabic**.

## Scope
- **Translated:** both Filament panels, the platform admin (`/admin`) and every site dashboard (`/admin/site/{site}`). That covers:
  - the sidebar: navigation groups, labels and badges;
  - page titles, headings and subheadings;
  - forms: labels, placeholders, helper texts, options;
  - tables: columns, filters, empty states;
  - actions, modals, notifications, widgets and charts;
  - enum labels shown in the admin;
  - the admin's own Blade views (`resources/views/filament`, `Modules/*/resources/views/filament`);
  - error messages from services that admins see (`ValidationException` messages).
- **Not translated:**
  - the public sites: they stay English;
  - article content;
  - the weekly analytics email: English for now, a later step can use the admin's language;
  - log and activity records already stored.
- Filament's own texts (buttons, pagination, "Search", dates) already ship in Arabic with Filament. Switching the app locale is enough for them.

## How it works
- **Where the text lives:**
  - Laravel reads `resources/lang` when there is no root `lang/` folder.
  - `resources/lang/en/*.php` and `resources/lang/ar/*.php` hold the values, one file per area:
    - `nav.php`: sidebar groups and labels;
    - `common.php`: shared words (Save, Status, Site, ...);
    - `articles.php`, `seo.php`, `analytics.php`, `newsroom.php`, `integrations.php`, `sites.php`, `admins.php`, `media.php`, `comments.php`, `pages.php`, `markets.php`, `newsletter.php`, `activity.php`;
    - `enums.php`: enum labels.
  - Keys look like `__('articles.fields.title')`.
  - A text with a value inside uses a placeholder: `__('newsroom.stories.found', ['count' => $n])`.
  - Plurals use `trans_choice`.
- **Languages:**
  - `config/admin-locales.php` lists the languages (`en` => English, `ar` => العربية). Adding a language means adding a folder under `resources/lang` and a line in that file.
  - The default is English (`APP_LOCALE=en`).
- **Who sees which language:**
  - Each admin picks a language from the user menu (top right). It is saved on the admin user (new central column `users.locale`), so it follows them on any device.
  - A panel middleware (`SetAdminLocale`) sets the locale on every admin request.
- **Arabic layout:**
  - Filament switches to right-to-left on its own when the locale is `ar`.
  - The admin's own views use logical CSS (`ms-`/`me-`, `start`/`end`) instead of left/right.
  - Charts and maps are checked in both directions.
  - An Arabic font is loaded in the admin theme (e.g. IBM Plex Sans Arabic or Cairo).
- **Missing keys:**
  - English is the fallback, so a missing Arabic value shows English, never a raw key.
  - `php artisan lang:check` lists:
    - keys present in one language but not the other;
    - texts in Filament classes and admin views that are still written directly (not through `__()`).
- **Rule for new code (added to AGENTS.md):** every admin text goes through `__()`, with the value in `resources/lang/en` and `resources/lang/ar`.

## How a screen is translated (from step 2)
- **Pages:** `use TranslatedPage;` and `protected static string $lang = 'newsroom.story_ideas';`. The title comes from `{lang}.title` and the sidebar label from `{lang}.nav` (falls back to the title).
- **Resources:** `use TranslatedResource;` with `{lang}.model`, `.plural` and `.nav`.
- **Sidebar groups:** pages keep the English group name (`'SEO tools'`). `Modules\Core\Filament\NavGroups` labels it from `nav.groups.seo_tools`.
- **Language files:** built per step from a table of `key => [English, Arabic]`, merged into `resources/lang/{en,ar}/*.php`.

## Steps
- [x] 0. Inventory: list every admin text per module (Filament classes, admin views, enums, service messages); decide the file per area and the key names.
- [x] 1. Base:
  - `resources/lang/{en,ar}`;
  - the `admin-locales` config;
  - the `users.locale` column;
  - the language switcher in the user menu of both panels;
  - the `SetAdminLocale` middleware;
  - an Arabic font;
  - an RTL check of the layout and the theme toggle.
- [x] 2. Sidebar of both panels: groups, labels and badges (`nav.php`); the site switcher; the user menu.
  - Done (Dec 10, 2026):
    - 44 pages and resources read their title and sidebar label from the language files.
    - Groups and the post menu items are translated, and the language switch is in the user menu.
    - Checked in the browser in Arabic: right to left, Arabic sidebar, and Filament's own texts in Arabic.
- [x] 3. Enums shown in the admin (statuses, roles, niches, article types, ...): `getLabel()` reads `enums.php`.
  - Done (Dec 10, 2026):
    - All 23 enums use `Modules\Core\Enums\Concerns\TranslatedEnum` (`const LANG`, values in `enums.php`), descriptions and purposes included.
    - AI prompts use `englishLabel()` / `englishPurpose()`, so an admin working in Arabic still gets English articles.
- [x] 4. Platform admin: Sites, Admins, Platform health, Search all sites, Activity, Integrations.
  - Done (Dec 10, 2026):
    - Texts are moved to keys by a converter (labels, helper texts, sections, tabs, notifications, modals). Texts built from pieces, lists and messages were done by hand, with placeholders (`:name`, `:count`).
    - Platform views (health, search all sites, activity changes) use `__()`, logical alignment (start/end) and translated dates.
    - Integration test results are written in the language of the admin who ran the test.
    - Checked in Arabic in the browser: no English left except names (Groq, Cloudflare, ...) and stored data.
- [x] 5. Site dashboard, content: Articles, Categories, Tags, Authors, Pages and menus, Media, Comments, Editorial calendar, Write with AI, Story ideas. Done: also Newsletter subscribers and Newsroom settings; calendar month and weekday names follow the admin language; shared action labels (approve, publish, reply, ...) in `actions.php`.
- [x] 6. Site dashboard, SEO: settings, health, overview, redirects, 404s, robots, IndexNow, index rules, previews. Done: the live SEO checklist (SeoAnalyzer) follows the admin language; issues saved with the score stay English (data shown on SEO health).
- [x] 7. Site dashboard, analytics: every report page, widget, chart, map and CSV header. Done: report titles, columns, weekdays, time buckets and device names go through `Modules\Analytics\Support\Label` (dictionary `analytics.labels`) on screen; CSV files and the weekly email stay English. Report cache keys include the admin language.
- [x] 8. Site dashboard, settings and the rest: site settings tabs, header and footer, newsletter, markets, newsroom settings. Done: markets screens and settings, theme toggle, hidden labels on the Integrations overview.
- [x] 9. Messages from services that admins see (validation errors, notifications); dates and numbers through Laravel/Filament formatting. Done: every `ValidationException` message of the services is a key (English text unchanged); Arabic `validation.php`; numbers keep Western digits in Arabic (tables and schemas use the `en` number locale), dates use translated month and day names.
- [x] 10. `lang:check` command; every key in both languages; no direct text left in admin code. Done: `php artisan lang:check` (Core, `TranslationCheckService`) compares every language with English (Laravel's own files included), checks :placeholders, keys used in code and direct text in Filament code; exits 1 on problems. Arabic auth, pagination and passwords files added.
- [x] 11. Tests: switching language, Arabic pages render (RTL, no missing keys) for the main screens, and `lang:check` passes. Docs (README, AGENTS.md rule, CLAUDE.md). Done: `Modules/Core/tests/Feature/AdminLanguageTest.php` (written, not run: owner rule). Guests opening the language link now go to the login page instead of an error.

## Done when
An admin switches to Arabic from the user menu. Every screen of both panels then shows Arabic, right to left, with no English text left except proper names and the content itself. Switching back shows English. Adding a third language means adding a new folder of files and one config line, with no code changes.
