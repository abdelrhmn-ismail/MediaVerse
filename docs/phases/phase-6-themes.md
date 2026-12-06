# Phase 6 — The 3 themes

**Branch:** `phase-6-themes`
**Goal:** three sites that look clearly different.

Each theme has the same folder layout: `layouts/`, `partials/`, `components/`, `pages/`, `css/app.css`, `js/app.js`. Anything a theme does not define comes from `base`.

Each theme is its own front-end code: its own markup and layout for the home page, article page, category page, tag, author and search. Same controllers, routes, data and database structure for all sites; only the views differ. **No sidebar** in any theme: content runs full width, and related/most-read lists sit inside the page flow (below the article, in home sections).

## Steps
1. **finance** — look inspired by big financial news sites such as MarketWatch (the general style only: no copied logo, brand, colors or exact layout). All content comes from the site's own database.
   - Thin market ticker strip at the very top (indexes, gold, BTC; placeholder data until the Markets module in phase 10), then a compact masthead with the main sections in a horizontal nav.
   - Home: a lead story with a large image, flanked by dense headline lists; a "Latest news" timeline column with timestamps; section blocks per category (Markets, Stocks, Economy, Gold, Crypto, Personal finance) in a multi-column grid.
   - Serif headlines on a white background, small uppercase category kickers, thin dividers, lots of text links, few cards.
   - Article page: kicker, big headline, dek (excerpt), author + time line, share bar, full-width body (no sidebar), then "Most read" and related articles below.
   - Category page: lead story plus a chronological list with thumbnails.
2. **gaming** — dark UI; big image cards; platform tags (PC, PlayStation, Xbox, Switch, Mobile); review score badge.
3. **news** — classic newspaper grid; breaking-news bar; section blocks (World, Politics, Tech, Sports, ...).
4. For each theme, its own version of: home, article, category, tag, author, search, static page, 404 (not copies of one layout with different colors).
5. Shared behavior in small vanilla JS: mobile menu, search toggle, share buttons.
6. Responsive check on mobile / tablet / desktop.
7. Site settings from the admin (logo, colors, socials) show up in each theme.

## Progress
- [x] finance — dense financial-news look with its own identity (not a copy of any brand): dark market ticker strip (S&P 500, Nasdaq, Dow, Gold, Oil, BTC, EUR/USD — placeholder numbers until the Markets module, phase 10), compact masthead with date and search, green section bar with dropdowns; home = lead story + Top stories + Latest news timeline, numbered Most read, 3-column section blocks, More news list; serif headlines (Source Serif 4) + Inter; deep teal/orange defaults overridden by the site colors. Article: kicker, big serif headline, dek, byline, share, full-width body, author box, Most read + Read next. Category: lead story + chronological list.
- [x] gaming — dark UI (near-black, violet/cyan from the site colors), Rajdhani + Inter, full-width hero with title over the image, featured row, numbered Trending strip, Latest grid, one horizontal card row per category; platform chips (PlayStation blue, Xbox green, Nintendo red, PC amber, Mobile orange, Reviews pink; a category color set in the admin wins); "★ REVIEW" badge for articles under Reviews (no score field yet: a `review_score` column would be needed for real scores). Own home/article/category/tag/author/search/404/500/503.
- [x] news — classic newspaper: cream paper, date line, big Playfair Display masthead with double rules, front-page grid with column rules, Latest list, Most read with red numbers, section blocks; article in a narrow column with drop cap (Lora body); red breaking-news bar. Own home/article/category/tag/author/search/404.
- Built by three agents in parallel, each only in its own theme folder; every page checked in a real browser (screenshots, 0 console errors), desktop and mobile.
- Demo covers no longer contain the headline text (it showed twice behind card titles); demo breaking articles are recent so the breaking bar shows.

## Done when
✅ Done 2026-12-06: the three sites are visually distinct, checked on desktop and mobile, and read logo/colors from Site settings (CSS variables).

- The three sites are visually distinct, work on mobile, and use their logo/colors from the admin.
