# Phase 11 — One dashboard per site

Branch `phase-11-site-dashboards`. Asked by the owner (Dec 7, 2026): opening a site's admin should give full control of that site in one organised sidebar, instead of one general admin with a site switcher. Chosen: a separate link per site, plus comments, a media library, header & footer settings, pages and a "Pending review" status.

The Markets module (phase 10) is paused on branch `phase-10-markets` and resumes after this phase.

Also asked by the owner: every upload (images, videos, any media) goes through one global place, stored on **Cloudflare R2** (free tier; credentials to come), photos converted to **WebP**; and SEO done with great care in every setting of the site dashboards and the platform admin.

## How it is split
- **Platform admin** `admin.{domain}/admin`: all-sites dashboard, Sites (with "Open dashboard"), Admin users, search all sites, platform health.
- **Site dashboard** `admin.{domain}/admin/site/{site}`: everything of one site, nothing else. A site menu at the top switches to another site; "All sites" goes back.

Site sidebar:
```
Dashboard        Home · Navigation (header & footer menus) · Pages
Content          Add post · Posts ▾ (All, Published, Scheduled, Drafts, Pending review) · Categories · Tags · Authors · Calendar
Media            Media library
Community        Comments · Newsletter
SEO tools        SEO health · SEO defaults · Redirects · 404 monitor · robots.txt & crawlers · Indexing
Analytics        Overview pages (acquisition, audience, content, realtime, author performance)
Settings         General · Header & footer code · Activity log
```

## Steps
- [x] 0. Media storage: `Modules\Core\Support\SiteMedia` is the only way site media is saved/read/deleted (disk from `MEDIA_DISK`: `public` locally, `r2` = Cloudflare R2 in production); images optimized with Intervention Image: WebP (photos quality 90, PNG graphics lossless), scaled to 2000 px, never upscaled, EXIF rotation applied, metadata stripped, SEO file names (title slug + short random part); `Modules\Core\Filament\MediaUpload` gives every admin image field and the article editor's attachments. Demo covers are WebP too.
- [x] 1. Site panel with its own link per site (Filament tenancy in the URL; stancl tenancy started from it). Platform panel keeps only platform screens. Session site switcher removed. "Open dashboard" on the Sites list and the all-sites dashboard. Tests moved to the new URLs.
- [x] 2. Sidebar organised as above; Posts sub-menu with one entry per status ("Add post", Posts ▸ Published / Scheduled / Drafts / Archived). Light / dark switch in the top bar of both panels. One look for every table (`TableDefaults` via `Table::configureUsing`, row actions in one "Actions" menu with `TableActions::menu()`). Site settings split: General (Settings) and SEO settings (SEO tools).
- [x] 3. "Pending review" status and a Writer role (writers save drafts and submit; editors and super admins publish).
- [x] 4. Pages: static pages per site (About, Contact, Privacy, ...), public URL `/{slug}`, SEO fields, in the sitemap.
- [x] 5. Navigation: header menu and footer menu per site (links to categories, pages or any URL), used by every theme.
- [x] 6. Header & footer settings: footer about text and copyright line (footer link columns come from the menus, step 5), custom code in `<head>`, after `<body>` and before `</body>` (analytics, ads, verification).
- [x] 7. Media library: each site's images in one place (upload, alt text, caption, credit, where used); pick a library image as an article's featured image.
- [x] 8. Comments: form under articles (honeypot, rate limit), held for moderation by default; admin Pending / Approved / Spam with approve, reject and spam actions; per-site settings (on/off, auto-approve) and the article's "Comments" switch.
- [x] 9. SEO tools per site: redirects (301/302/410, created automatically when an article or category URL changes, hit counts), 404 monitor (most hit missing URLs, one click to redirect), robots.txt editor with "block AI crawlers" (GPTBot, CCBot, Google-Extended, ...), IndexNow ping to Bing/Yandex on publish, index rules (thin tag pages, author pages, search, pagination), image SEO (alt text required to publish, width/height on images, high priority for the top image). Platform admin: SEO overview of all sites.
- [x] 10. Tests for every step, full suite green, docs (README, themes guide, CLAUDE.md), merge into `main`. (Module tests run per step; the owner stopped the final full-suite run on 2026-12-07, so it is still to run before production.)
