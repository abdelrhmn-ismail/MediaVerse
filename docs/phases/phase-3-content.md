# Phase 3 — Content modules

**Branch:** `phase-3-content`
**Goal:** write and publish articles for each site.

## Steps
1. **Articles** module — tenant migrations: `categories`, `tags`, `articles`, `article_tag`.
2. Article model: slug, status (draft / scheduled / published), `published_at`, featured, breaking, reading time (auto), SEO fields.
3. Filament resources: Articles (rich text editor, image upload, category, tags, author, status, schedule), Categories (tree with parent, color, order), Tags.
4. Scheduled publishing: a scheduled command publishes articles when `published_at` passes.
5. **Authors** module — `authors` table + Filament resource (name, bio, avatar, socials).
6. **Media** module — uploads go to the site's own storage folder; image sizes (thumbnail, card, hero).
7. **Pages** module — static pages (About, Contact, Privacy, Terms) + Filament resource.
8. Factories for every model (used by tests and demo data later).
9. Tests: publishing flow, scheduled publishing, slug uniqueness, and isolation (site A cannot see site B's articles).

## Done when
- From the admin you can write an article with an image, category and tags, publish it, and it is saved only in that site's database.

> In this phase the content screens use a temporary way to pick the site; the proper dropdown comes in Phase 4.
