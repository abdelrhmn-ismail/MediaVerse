# Phase 12 — SEO audit of the site fronts (HTML, images, attributes)

Branch `phase-12-seo-html`. Asked by the owner (Dec 7, 2026): read the HTML the Finance, Gaming and News fronts send and fix anything that can hurt Google Search (missing attributes, headings, meta tags, images). Started right away, next to phase 11.

## Audit (Dec 7, 2026)
Pages checked on each site: home, category, sub-category, article, author, search, page 2, 404. Script: parses each page and checks title and description length, canonical, robots, Open Graph / X tags, one `<h1>`, heading order, image `alt` / `width` / `height` / `loading`, the first image not lazy, duplicate ids, links and buttons without a name, `target="_blank"` without `noopener`, form fields without labels, JSON-LD that parses.

Already right: `lang`, canonical on every page (page 2 points to itself), `noindex, follow` on search, real 404 status, `max-image-preview:large`, NewsArticle / BreadcrumbList / Organization / WebSite / ProfilePage JSON-LD, `<time datetime>`, alt text on every image.

Found:
| # | Problem | Where | Why it matters |
|---|---|---|---|
| 1 | No `<h1>` | Home page of all three sites | The main heading tells Google what the page is about |
| 2 | Home `<title>` is only the site name ("Finance", 7 characters) | Home, when no SEO home title is saved | Weak title in search results |
| 3 | No meta description | Home (Gaming, News), every category and search page | Google writes its own snippet, usually worse |
| 4 | No `og:image` | Home, categories, authors, search | Bare link previews on social and in Discover |
| 5 | Images without `width` / `height` | Every card on every page | Layout shift (CLS, a Core Web Vitals metric) |
| 6 | First image lazy-loaded | Author and search pages | Slower LCP (Core Web Vitals) |
| 7 | Main (LCP) image has no `fetchpriority="high"` | All pages | Slower LCP |
| 8 | `og:image` can be an SVG | Demo images | Google, Facebook and X do not show SVG previews |
| 9 | Heading jumps `h1 → h3` | Category and search lists (Gaming, Finance search) | Broken outline for search engines and screen readers |
| 10 | ~~Spam-trap field visible to screen readers~~ | Newsletter box | False alarm: it is already inside `aria-hidden` and off-screen |

## Steps
Merged into `phase-11-site-dashboards` (Dec 7, 2026), so it goes to `main` with phase 11. Step 7 is done when the full suite is green.

- [x] 1. Home: a real `<h1>` in every theme (site name and tagline); home title falls back to "{Site} – {tagline}"; description falls back to tagline, then a sentence built from the site name.
- [x] 2. Categories, tags, authors, search: description fallback ("Latest {category} news and analysis from {site}."), and `og:image` falls back to the default share image, then the site logo.
- [x] 3. Never send an SVG as `og:image` / `twitter:image`; add `og:image:alt`.
- [x] 4. Image component: `width` / `height` always set (16:9 by default, square for avatars); `fetchpriority="high"` on the eager (LCP) image; the first card of each list eager, the rest lazy.
- [x] 5. Heading order: lists under an `<h1>` start at `<h2>`.
- [x] 6. Newsletter spam-trap field: already hidden from assistive tech (`aria-hidden`, off-screen); nothing to change.
- [x] 7. Tests: `Modules/Seo/tests/Feature/FrontHtmlTest.php` (passing for all three themes) — a front-end SEO test that runs the same checks on every theme's main pages; full suite; merge.
- [x] Later (with phase 13, R2): responsive images (`srcset` / `sizes`, 400 / 800 / 1200 / 2000 px WebP variants made at upload).
  - Done in phase 17 step 7 (Dec 9, 2026): 480 / 800 / 1200 px WebP copies made on save, `srcset` + `sizes` in the base image component, the first image preloaded; `media:sizes` for older images.
