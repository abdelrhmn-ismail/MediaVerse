# Phase 3 — Content: categories, articles, authors, SEO + site switcher

**Branch:** `phase-3-content`
**Goal:** pick a site in the admin and write fully SEO-optimized articles in categories and sub-categories. First site: **finance**.

## One structure for every site
Every site database has exactly the same tables. They come from the modules' `database/migrations/tenant` folders, so a new site (and any future theme) gets the same structure automatically. Sites differ only in their data (default categories per niche) and their theme.

## Steps
1. **Site switcher** (was Phase 4): dropdown in the admin top bar — "All sites" or one site; the choice is kept in the session and a persistent panel middleware starts that site's tenancy on every request (Livewire included). Content screens show only when a site is selected.
2. **Media storage**: site files go to the public disk under `sites/{site_id}/...`, so the same URL works in the admin and on the site.
3. **Seo module** (tenant): one polymorphic `seo_meta` table used by articles, categories, tags and authors.
   - Meta title/description, focus keyword + secondary keywords, canonical URL
   - Robots: index/follow, noarchive, nosnippet, max-image-preview, max-snippet
   - Open Graph and Twitter card (title, description, image, type)
   - Schema type (NewsArticle, Article, AnalysisNewsArticle, OpinionNewsArticle, ...) and custom JSON-LD
   - Sitemap: exclude, priority, change frequency; Google News keywords
   - Admin: character counters, Google result preview, SEO checklist
4. **Articles module** (tenant):
   - `categories`: main categories and sub-categories (`parent_id`, max 2 levels), slug, description, color, image, order, active, show in menu
   - `tags`
   - `articles`: title, subtitle, slug, excerpt, body, featured image (+ alt, caption, credit), category (main or sub), author, tags, status (draft / scheduled / published / archived), `published_at`, featured, breaking, reading time and word count (auto), `created_by` / `updated_by` (admin user ids), soft deletes
   - Services + repositories, Filament resources, scheduled publishing command
5. **Site settings** in the site's own database (`site_settings`): branding, contact, social, SEO defaults (title template, robots, default share image, Google News), Organization schema, verification codes. Removed from the central site record.
6. **Authors module** (tenant): public author profiles (name, slug, title, bio, avatar, socials, active) + SEO.
7. **Default content per niche**: when a site is created, its default categories are created (finance: Markets, Gold & Metals, Crypto, Economy, Companies, Personal Finance with sub-categories). Existing sites get it from a command.
8. Tests for the services (isolation between sites, publishing, slugs).

## Progress
- [x] Site switcher (dropdown, persistent middleware, `RequiresSelectedSite`)
- [x] Media storage under `sites/{site_id}/`
- [x] Site settings moved into the site database + Site settings page
- [x] Seo module: `seo_meta`, SeoService, SeoAnalyzer, SeoFields (Google preview + checklist + score)
- [x] Authors module
- [x] Articles module: categories (2 levels), tags, articles, services, Filament screens, `articles:publish-scheduled` (every minute)
- [x] Default categories per niche (on site creation + `articles:seed-defaults`); finance seeded
- [x] Article flow tests (6 passing); full suite green, merged into `main` on 2026-12-06
- [ ] Try it in the browser and polish what you want changed

## Done when
- In the admin you pick **Finance**, create an article in *Crypto › Bitcoin* with an image, tags, an author and full SEO, publish it, and it is stored only in the finance database.
