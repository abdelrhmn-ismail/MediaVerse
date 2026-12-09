# Phase 17 — Newsroom Pro: better trends, faster publishing, stronger SEO

Branch `phase-17-newsroom-pro`. Asked by the owner (Dec 9, 2026): "look at the platform (admin and the sites) and plan advanced things that make the work faster, make publishing automatic, improve SEO, and make the automatic AI find more trending stories."

**Status: the owner approved the suggested order (Dec 9, 2026).** It builds on phase 15. Phase 15 steps 3–8 (discovery, planner, writer, quality gate, images, publishing) come first, because most items here extend them.

## Where the platform stands (Dec 9, 2026)
- **Admin:** one dashboard per site, with content, media, comments, pages and menus. It also has SEO tools (redirects, 404s, robots, IndexNow, index rules, SEO score per article), full analytics, Integrations, and Write with AI (one article from a topic, checked, saved as a draft).
- **Sites:**
  - Three themes.
  - Sitemaps, a news sitemap, RSS and JSON-LD (NewsArticle, breadcrumb, author).
  - `max-image-preview:large`, WebP, content cache.
- **Gaps found:**
  - No discovery or planner yet: every article starts with a person typing a topic.
  - No automatic publishing.
  - No Google Search Console data in the admin.
  - Images have no `srcset` (one size for every screen).
  - No automatic internal links or topic pages.
  - No story updates: a story that develops would become a second article.
  - No distribution: nothing posts new articles to social channels.

## A. Find better trending stories (trend radar)
The goal is to find the story early, while search interest is rising, not after every outlet has covered it.

1. **More free signals, scored together.** Each signal is one small reader class, switched on per site in Integrations › Content sources:
   - Google Trends "Trending now" RSS: several countries per site (US, UK, CA, AU for English sites), not only one.
   - **Wikipedia pageviews API** (free, no key): the most-read pages yesterday and pages whose views are jumping. A strong, clean signal of what people look up.
   - **Market movers** from the Markets module (finance): the biggest gainers and losers, a coin up more than 10%, index records. Each one is a ready story with real numbers.
   - **Event calendars:**
     - Finance: Fed and ECB meetings, CPI and jobs reports (FRED, free key), earnings dates (Finnhub free tier).
     - Gaming: release dates and big showcases.
     - News: scheduled elections and summits.
   - RSS feeds of trusted outlets per niche (already used by Write with AI) and GDELT.
   - The site's own data: **internal search queries** (Analytics already stores them) and **404 hits**. Both show what readers looked for and did not find.
   - Optional, check the terms first: Reddit (commercial use needs Reddit's approval), Google News RSS topic feeds, YouTube trending (free key, daily quota).
2. **Speed of growth, not just volume.** The radar takes a snapshot every 15–30 minutes and stores mentions per story cluster. The score combines:
   - growth since the last snapshot;
   - the number of independent sources;
   - source authority;
   - fit with the niche;
   - freshness;
   - whether the site already covered it.

   A story that jumps past a "breaking" threshold goes to the fast lane (B1).
3. **Better grouping of items into one story.** Items are grouped by keyword overlap (shingles) first. Embeddings are an optional second step: Gemini embeddings are free and cheap. This stops the site writing two articles on one story.
4. **Gap check against competitors.** The radar compares what the top outlets in the niche published today with what the site has. Missing stories with rising interest go to the top of the plan.
5. **Plan ahead for known events.** For a known event (a Fed meeting, CPI day, a big game launch), the planner writes a **preview or explainer a day or two before**. On the day it publishes a fast news piece and links the two. These are the moments when search interest peaks, and the site is already ready for them.
6. **Evergreen map per category.** Each category gets a list of the "must-have" explainers and guides (for example "what is an ETF" under Markets). The planner fills one or two gaps a day between news stories. These pages keep traffic after the news is old.
7. **Radar screen** in the site dashboard: rising stories with their score, their signals and the sources behind them. Buttons on each story: "Write now", "Add to plan", "Ignore".

## B. Publish faster and automatically
1. **Fast lane for breaking stories.** A breaking story gets a short, checked news piece (about 300–500 words) published within about 10–15 minutes. It is marked "Developing" and expands on its own as more sources arrive. It runs on a priority queue with its own workers, so it never waits behind the day's plan.
2. **Update instead of duplicate.** When a new item belongs to a story the site already published, the AI:
   - updates that article instead of writing a new one;
   - adds an "Updated {time}: ..." note;
   - sets `dateModified` and pings IndexNow.

   Developing stories can show as a live blog (`LiveBlogPosting`).
3. **Articles built from data.** Some articles are made from the site's own numbers, not from the AI's memory:
   - market close report;
   - crypto daily;
   - biggest movers;
   - earnings summary;
   - gaming sales or score round-ups (when a data source exists).

   The numbers and tables come straight from the data. The AI only writes the text around them. They are cheap in tokens, fast, and the figures cannot be wrong.
4. **Auto-publish by confidence.** "Review mode" or "full auto" for the whole site becomes a rule per article. It is published on its own when:
   - the check found no problems;
   - it has 3 or more independent sources;
   - the topic is not on the site's sensitive list;
   - its type and category have earned trust.

   Trust grows with each article an editor approves without changes. Everything else waits for review, with the reason shown.
5. **Review in one click.** The review queue:
   - shows the draft next to its sources and notes, with the claims the checker flagged highlighted;
   - offers Approve, Reject (with a reason), "Rewrite this section" and "Give me 5 headlines";
   - has keyboard shortcuts and bulk approve.
6. **Telegram bot for the owner** (free Bot API):
   - breaking alerts;
   - the review queue with Approve / Reject buttons;
   - a daily report;
   - alerts when the AI allowance runs out or checks start failing.

   It lets the owner approve from the phone.
7. **Spend fewer tokens per article.**
   - Small jobs (tags, SEO fields, headlines) go to small fast models. The best free model is kept for writing.
   - Notes are reused when the same story is written twice (update, other type).
   - A paid "quality lane" (Claude or OpenAI) is optional, only for analysis pieces, and switched on in Integrations.
8. **Automatic distribution.** Each new article is posted to the site's channels:
   - Telegram channel and Bluesky (free APIs);
   - Facebook page (Graph API, needs app review);
   - X only if the owner pays for its API.

   Breaking stories can also go out as **web push** notifications (VAPID, self-hosted). This needs one Composer package (`minishlink/web-push`), to be justified when built.

## C. Stronger SEO
1. **Google Search Console in the admin** (free API, one property per site, connected in Integrations).
   - Per article: impressions, clicks, CTR and position, plus the queries it ranks for.
   - It feeds the AI:
     - **Headline fix:** articles with many impressions and a low CTR get new title and description suggestions.
     - **Striking distance:** queries where the site ranks 8–20 get a section added to the article that ranks for them.
     - **Decay:** articles losing clicks week over week get a refresh.
   - **Index status** per article (URL Inspection API) shows "not indexed" pages early.
2. **Automatic internal links.**
   - On publish, each article links to 3–5 related older articles and to its topic page.
   - Older related articles get a link to the new one.
   - The admin shows "orphan" articles (no internal links pointing to them).
3. **Topic and entity pages.** Hub pages for the topics the site covers most (Bitcoin, the Fed, Nvidia, GTA 6...): a short evergreen intro, key data (live price for tickers from Markets), and the latest articles. These pages collect links and rank for the head term. They are only built where the site has real coverage and data, never thin pages made by the thousand.
4. **Faster pages (Core Web Vitals).**
   - **Images:**
     - several sizes with `srcset`/`sizes`, made on upload;
     - AVIF/WebP;
     - the LCP image preloaded;
     - Cloudflare Image Resizing (or resizing when the image is saved to R2).
   - **Pages:** a full-page cache for anonymous visitors, flushed by the existing content events. Cloudflare in front of the sites.
   - **Monitoring:** the CrUX API and the PageSpeed Insights API (both free) show real Core Web Vitals per site in the admin.
5. **Structured data and freshness.**
   - `LiveBlogPosting` for developing stories.
   - Correct `dateModified` on updates.
   - `ImageObject` with the credit and license link (Unsplash).
   - The news sitemap only holds the last 48 hours, which it already should.
   - Not worth doing:
     - FAQ rich results: Google limits them to government and health sites since 2023.
     - Google's Indexing API: it is only for job posts and livestreams.
6. **Clean up weak content.**
   - Detect two articles competing for the same query (cannibalization), and merge them with a 301.
   - Keep thin tag pages `noindex` (index rules exist) until they have enough articles.
   - Flag old news with no traffic for an update or a merge.
7. **Trust signals (E-E-A-T, very important for finance).**
   - Pages explaining how the newsroom works:
     - an editorial policy;
     - an AI disclosure ("how articles are produced and checked");
     - a corrections page listing every correction.
   - Desk author pages that explain the process.
   - A "Reviewed by {editor}" line on articles a human checked.
8. **Network safety.** MediaVerse runs several sites for one owner, so:
   - each site has its own brand, style and author pages;
   - no story is published with the same text on two sites;
   - the sites do not link to each other in a pattern;
   - each site has its own Search Console property.

## D. A smarter AI writer
1. **Eval set and automatic scoring** (finishes phase 15 step 2).
   - 10–20 topics per niche, scored on: facts, sources, structure, length, SEO fields and originality.
   - A prompt change only ships if the score does not drop.
2. **Learn from the editors.** When an editor changes an AI draft before publishing, the change is stored. Once a week the AI turns the repeated changes into rules in the site's style guide. Example: "always give the % change next to the price".
3. **Headlines that earn clicks honestly.**
   - The AI writes 5 headlines and scores them.
   - Search Console CTR later shows which style works per site.
   - No clickbait: the headline must match the facts in the article.
4. **Real added value in each article.** These help both readers and Google's "helpful content" checks:
   - a "Key points" box;
   - a "What it means for you" section;
   - data tables and simple charts drawn from Markets data;
   - attributed quotes from the sources.
5. **Numbers checked against live data.** In finance, every price or % in the text is compared with the Markets data at publish time. A mismatch is fixed or held.
6. **Learning loop** (phase 15 step 12, extended). Engaged time, scroll depth and Search Console clicks per story type, category and source tell the planner what to write more of.

## E. Control room
- **Pipeline board per site:** Found → Planned → Writing → Checking → Review → Published.
  - Live counts.
  - Each story's timeline: what each step did, which AI, tokens, time.
- **Daily report** by email or Telegram: published, held, failed, top articles, AI used, and the radar's top stories for tomorrow.
- **AI articles vs human articles:** traffic, engaged time, corrections.
- **Kill switches:** one per site and one for all sites (already planned in phase 15 step 10).

## Suggested order
| # | Step | Why first |
|---|---|---|
| 1 | Finish phase 15 steps 3–8 (discovery, planner, auto publishing, images) | Everything else builds on them |
| 2 | Trend radar with more signals and growth scoring (A1–A3, A7) | The most direct gain in "more trending stories" |
| 3 | Fast lane + update instead of duplicate (B1, B2) | Speed on breaking news, no duplicate articles |
| 4 | Search Console integration + its AI suggestions (C1) | The best free SEO data we can get |
| 5 | Auto-publish by confidence + one-click review + Telegram bot (B4–B6) | Removes the human bottleneck safely |
| 6 | Data articles + event calendar (B3, A5) | Many cheap, accurate articles per day |
| 7 | Internal links + topic pages (C2, C3) | Long-term rankings |
| 8 | Images `srcset` + page cache + Core Web Vitals (C4) | Faster sites, better ranking and ad income |
| 9 | Distribution: Telegram, Bluesky, Facebook, web push (B8) | Traffic outside Google |
| 10 | Smarter writer, learning loop, control room, cleanup (D, E, C5–C8) | Keeps quality rising as volume grows |

## Steps
- [x] 0. Owner picks the order and what to drop: the table above, as is (Dec 9, 2026)
- [x] 1. Trend radar: new signal readers, snapshots and growth scoring, story grouping, radar screen
  - Built (Dec 9, 2026, branch `phase-17-newsroom-pro`, on top of phase 15):
    - **More signals:** Google Trends for the site's country plus up to four more (Settings › Newsroom › More countries for trends); Wikipedia's most-read English pages of the last full day (Wikimedia API, free, switch in Integrations › Trend sources); the site's own internal searches without results (last 7 days, 1,000 views each). Market movers and event calendars come with step 5 (data articles and events).
    - **Growth instead of volume alone:** each run (every 30 minutes) counts the outlets with an item about the story in the last two hours (`growth`), and adds up the views of every looked-up topic whose words all appear in the story's headlines (`interest`). Stories that get nothing new slow down on the next run.
    - **Score (0–100):** fresh 25, outlets 20, growth 20 (5 per outlet), interest 20 (Trends volume or views), fit 15.
    - **Rising:** 3+ outlets in two hours and a fit of 6+ (or not rated yet) marks the story rising (`rising_at`), for the fast lane (step 2).
    - **Grouping:** stays on shared headline words (it groups well in the trials); a story's newest items are kept. Embeddings only if duplicates show up.
    - **Radar screen:** Story ideas now shows growth (+N, red from 3), "Looked up" views, a rising arrow with "Rising since", and a Rising filter, next to Write now, Add to today's plan and Skip.
    - First run on finance: 500 Wikipedia pages read; 2 stories rising (Rivian, a San Francisco building sale: 3 outlets in two hours); 14 stories with looked-up interest (Warren Buffett 49k, Jensen Huang 36k, Rivian 21k).
    - Tests written, not run (`RadarTest`).
- [x] 2. Fast lane for breaking stories and article updates ("Developing", `LiveBlogPosting`, `dateModified`)
  - Built (Dec 9, 2026):
    - `newsroom:fast-lane` every 5 minutes (its own schedule, never behind the plan): a story the radar marks rising in the last 3 hours is planned for now in the "fast" lane and written as a short news piece (350–550 words, "what happened, what is confirmed, what is not known yet"), through the same quality gate. It is filed by the review mode (published at once in full auto, pending review otherwise) and marked **Developing** (the article's breaking flag: the themes' breaking bar and a new red "Developing" badge above the headline). Limit per day in Settings › Newsroom (default 3, 0 = off); counts in the daily maximum.
    - Discovery now runs every 15 minutes.
    - **Update instead of duplicate:** new reporting on a story the site already published goes to that story's items instead of a skipped "already covered" story, so follow-ups see it. "Developing" articles are looked at every 20 minutes from one new item; in full auto their updates are added at once, otherwise they wait on Today's plan. After 12 hours the article stops being "Developing".
    - Every update changes the article's `dateModified` and pings IndexNow (article flow). A "Developing" article with "Updated" notes is described as `LiveBlogPosting` (each note one `liveBlogUpdate`, `coverageStartTime`); it goes back to `NewsArticle` when developing ends.
    - First run on finance: "Rivian posts record Q3 deliveries, narrows losses but stock stays down", 409 words in 43 seconds, 10.5k tokens, passed the gate, pending review (the site is in review mode).
    - Tests written, not run (`FastLaneTest`).
- [x] 3. Google Search Console integration: data per article, headline, striking-distance and decay suggestions, index status
  - Built (Dec 9, 2026):
    - Integrations › SEO › Google Search Console: a Google Cloud service account's JSON key (stored encrypted, never in `.env`); the test lists the properties the account can read. Each site's property is `sc-domain:` + its main domain unless another is set in SEO tools › Indexing › Search Console.
    - `seo:search-console` every morning at 06:10 (sites without Search Console are passed over): clicks, impressions and position per page and day (28 days on the first run, then the last 5 days again), the searches of each page over 28 days, and the index status of up to 30 articles published 2–30 days ago (each checked at most once a week). Three new site tables (`search_console_pages`, `_queries`, `_inspections`).
    - SEO tools › Search Console per site: clicks, impressions and position with the change against the 28 days before; **close to page one** (searches where an article ranks 8–20 with 30+ impressions) with **Suggest a headline** (the AI writes a new SEO title and description from the page's real searches; the editor saves or closes); **losing clicks** (40%+ fewer clicks in the last 14 days than the 14 before); **not indexed**; top pages. Setup steps are shown until the first sync.
    - Not connected yet: needs the service account and the production domains (the sites must be verified in Search Console).
    - Tests written, not run (`SearchConsoleTest`, fake Google answers and a throwaway key).
- [x] 4. Auto-publish by confidence, review queue upgrade, Telegram bot
  - Built (Dec 9, 2026):
    - New review mode **Publish on its own when confident** (Settings › Newsroom). A planned article publishes without a person only when: the quality gate found nothing (not even a warning), the notes come from 3+ independent sites, the headline and keywords touch none of the site's **sensitive topics** (editable list, sensible default), and editors **trust** its category and article type (of the last 10 reviewed, at least "approvals needed" — default 5 — approved without changes, none rejected, at most 2 changed). 25 points per check = the article's confidence; the reasons it waits are kept on the story. "Review first" and "Publish automatically" work as before (confidence is still shown).
    - Trust is learned: each article filed by the newsroom keeps a fingerprint of its text; approving it unchanged counts as "approved", changed as "edited", rejected / archived / deleted / left a week in drafts as "rejected". Decisions made in the articles list are picked up every 5 minutes (`newsroom:write`).
    - **Review queue** (Content › Review queue, with a badge): confidence, why it waits, category, waiting time; **Read** (the draft next to why it waits, what the check flagged and its sources, Approve from there), **Approve**, bulk **Approve selected**, and in the menu **Reject** (with a reason), **Other headlines** (the AI offers 5, pick one), **Rewrite a section** (pick a section, say what to change; the AI rewrites it from the notes), Edit. Keyboard shortcuts were left out (Filament has none for table rows).
    - **Telegram bot** (Integrations › Telegram, one bot for all sites; token from @BotFather, the test finds your chat id): breaking alerts (fast lane), articles waiting for review with **Approve / Reject** buttons (read every minute by `newsroom:telegram`, no public webhook needed; only the owner's chat may press them), the daily report at 21:00 (`newsroom:daily-report`), and alerts when no AI can write or writing fails 3 times in an hour (each at most once in 6 hours). Messages are English.
    - Writer fix found while checking: "(source 2)" / "[1]" markers the AI left in the text are removed.
    - Not connected yet: the owner creates the bot and enters the token.
    - Tests written, not run (`ReviewTest`).
- [x] 5. Data-driven articles (finance first) and the event calendar with preview articles
  - Built (Dec 9, 2026):
    - **Data articles** (Settings › Newsroom › Data articles, off by default; needs Markets on): **market close report** on weekdays after 21:20 UTC (indices must have a quote from today, so no report on market holidays) and **crypto daily** after 13:00 UTC. `newsroom:data-articles` every 20 minutes refreshes the prices, builds the table of figures in code, and asks the AI only for the text around it from the same figures (what moved and by how much, never why). Every number in the AI text is checked against the data (names such as "S&P 500", rounded percents, the date and small counts are allowed); a wrong number gets one revision, then the article is held as a draft. One article per report and day, own lane `data`, filed by the review mode ("when confident": the category must have earned trust; no source rule, since the figures are the site's own). Demo prices are only ever saved as drafts.
    - **Event calendar** (Content › Event calendar): events added by editors, or read every morning from free calendars switched on per site: FRED (US CPI, jobs, GDP, PCE, PPI, retail sales at 8:30 New York) and Finnhub (earnings dates of the site's Markets stocks). Keys in Integrations › Market data › Event calendars. `newsroom:events` every 15 minutes plans a **preview** about a day before (moved into the publishing hours) and a **news piece on the day** about 90 minutes after the start, linking to the preview. Both are written by the normal writer (fresh research, quality gate) with their own instructions, count in the day's plan, and show on the calendar (not planned yet / planned / written / live). "Write preview now" plans one at once.
    - Trial on finance (demo prices, markets switched on for the trial and back off): "Dow Jones leads gains, Bitcoin jumps as Nasdaq falls", all figures right; the check flagged the "500" of "S&P 500" (fixed: numbers in names are allowed), and the AI read USD/JPY's rise as the yen rising (fixed: pairs are described as the pair). Trial article removed. A Fed meeting 30 hours ahead got its preview planned in Central banks.
    - Not connected yet: FRED and Finnhub keys (both free), a real price provider (Twelve Data) before data articles can be published.
    - Tests written, not run (`DataEventsTest`).
- [x] 6. Internal links on publish, orphan report, topic and entity pages
  - Built (Dec 9, 2026):
    - **Links recorded:** every saved article's links to other articles of the site are kept (`article_links`, read from the text: relative links and links to the site's own domains). `seo:internal-links` re-reads them all (weekly, Sunday 04:30, and once after deploying).
    - **On publish:** when an article goes live (written, approved or scheduled), up to 3 older related live articles (2+ shared headline words, no link to it yet) get a "Read also" line before their disclaimer and sources, at most 3 such lines per article; the new article gets a "More on" line with its topic pages. These lines do not change an article's updated date (`dateModified`). The writer still adds 2–4 links of its own.
    - **SEO tools › Internal links:** live articles nothing links to ("orphans"), with how many are linked, "Link to it" (adds lines in related articles, older or newer) and "Re-read all links".
    - **Topic pages** (`/topic/{slug}`, SEO tools › Topic pages): name, matching words (whole words in headlines, or tags of that name), a short timeless intro ("Write intro with AI", the editor checks it), and an optional live price from Markets. "Suggest from coverage" adds the tags on 5+ live articles, switched off. A topic with fewer than 5 articles is `noindex` and left out of the sitemap; the others are in `sitemap-main.xml`. One shared view in the base theme (`pages/topic`), used by every site until a theme makes its own.
    - Checked on finance: the topic page answers with its intro and `noindex` (no articles yet), it is not in the sitemap, and only the site's own article links are read. Finance has only 5 local articles, so the links were not tried on real content.
    - Tests written, not run (`InternalLinksTest`).
- [x] 7. Responsive images, full-page cache, Core Web Vitals in the admin
  - Built (Dec 9, 2026):
    - **Responsive images:** every image saved through `SiteMedia` (featured images, library, authors, branding) gets smaller WebP copies next to it (`x.w480.webp`, `x.w800.webp`, `x.w1200.webp`; widths in `media.images.sizes`, never upscaled, quality 80), with Intervention Image (already installed; GD here). They are deleted with the original, moved by `media:move-to-r2` and never listed in the media library. `php artisan media:sizes {site?} [--force]` makes them for older images. Hot-linked Unsplash photos use Unsplash's own `w=` parameter. The base `image` component (used by every theme's cards, heroes and avatars) adds `srcset` + `sizes` (cards and heroes have sensible defaults; avatars pass their own), and the first eager image of a page (article hero, home lead) is preloaded from the `<head>` with `imagesrcset` and `fetchpriority="high"`. Which images have copies is remembered in the cache, so pages never ask R2 more than once in a while.
    - **Full-page cache:** pages kept for visitors (5 minutes by default, Settings › General › Speed, per site; `PAGE_CACHE=false` switches it off for the platform, as in tests). Only GET pages without a query string except `?page=N` (campaign tags such as `utm_*` are ignored), not signed in, no flash message waiting (form errors, "subscribed"); only 200 HTML answers that set no cookie of their own (never 404s, redirects, POST, previews). Stored in `ContentCache`, so every content change clears it: articles, categories, tags, authors, pages, SEO data, prices, and now also settings, comments and topic pages. Each hit gets the visitor's own form token and analytics page view id put back; what the page told analytics (article, category, search) is kept with it, so cached views are counted for the right page (`X-Page-Cache: hit|miss`). The middleware is the innermost of the `site` group, so redirects, the maintenance page and analytics run as before.
    - **Core Web Vitals** (SEO tools › Core Web Vitals): real visitors' LCP, INP and CLS (p75, Chrome UX Report, all devices) for the whole site and the home page + 5 most read articles, each rated good / needs improvement / poor, kept 12 hours ("Ask Google again" refreshes); **Test with PageSpeed** (PageSpeed Insights v5, mobile) on any page of the site, the last 10 results listed (score, LCP, CLS, TBT, FCP). The free Google API key is entered in Integrations › SEO › Core Web Vitals (stored encrypted; the test asks CrUX about web.dev). Clear empty states when the key is missing or the site has no public domain (`*.mediaverse.localhost` has no data).
    - Checked on the local sites: second visit answers `X-Page-Cache: hit` with a new form token and page view id, both views counted for the right category; `?page=2` cached, search, 404 and unknown query strings not; copies made and listed in `srcset` (local disk), Unsplash `srcset` and a single preload rendered. The local sites have no images yet, and R2 was left alone (no `media:sizes` run against it).
    - Not connected yet: the Google API key, and the production domains (CrUX needs public sites with visitors). After deploying: `php artisan media:sizes` once.
    - Tests written, not run (`ImageSizesTest`, `PageCacheTest`, `WebVitalsTest`).
- [x] 8. Distribution to social channels and web push
  - Built (Dec 9, 2026), new `Distribution` module:
    - **When:** an article that goes live (written, approved or scheduled; review-queue articles only once published), or a live article that becomes "Developing", gets one post per switched-on channel (`distribution_posts`, one row per article and channel, so never twice). Articles that went live more than 12 hours ago are not posted (old articles published again, imports). Sending is queued (`DistributeArticle`); `distribution:send` every 5 minutes sends anything still waiting (no worker, a restart). A failure never touches the article's save: it is kept on the post.
    - **Settings › Distribution** per site: post every new article or only "Developing" ones, a message template (`{title}`, `{excerpt}`, `{url}`, `{category}`, `{site}`; English), and per channel a switch, its credentials and **Save and check** (checks without posting).
      - **Telegram channel:** the platform's bot (Integrations › Channels › Telegram bot) posts to the site's channel (`@name`, `t.me/name` or a `-100…` id); the check confirms the bot is an admin there.
      - **Bluesky:** the site's own account, handle + app password (session kept an hour, encrypted); posts with a link card and the featured image as thumbnail (up to ~1 MB).
      - **Facebook page:** page id + page access token, `/{page-id}/feed` with the message and the link.
      - **X:** not supported (paid API); said on the page.
      - The Bluesky app password and the Facebook token are stored encrypted in the site's settings, never sent back to the form ("leave empty to keep"), and masked out of error messages (as is the bot token).
    - **Web push** for "Developing" articles (VAPID, self-hosted, `minishlink/web-push`): Integrations › Channels › Web push holds one key pair for all sites (**Generate keys**, private key encrypted; Test checks the pair). Each site switches alerts on in Settings › Distribution. Every theme's footer gets a "Get breaking news alerts" button (`<x-theme::push-button />`, `base/js/push.js`, no framework) shown only where the browser supports push; the service worker is `/sw.js`; browsers subscribe through `POST /_mv/push/subscribe` / `unsubscribe` (no CSRF token so pages stay cacheable; the Origin must be the site, throttled). Subscriptions are a site table (`push_subscriptions`: endpoint and keys only); expired ones (404/410) are dropped when sending.
    - **Community › Social posts:** what went where (link to the post, browsers reached for web push), errors, **Post again**.
    - Checked locally: VAPID keys generated and validated, a message encrypted and signed for a test browser; on finance (inside a rolled-back transaction, fake APIs) an article going live made and sent one post each to Telegram, Bluesky and Facebook, and a second save posted nothing; `/sw.js`, the button and the subscribe rules answered as expected; the settings, posts and Integrations screens render.
    - Not connected yet (the owner): add the Telegram bot as an admin of each site's channel; create each site's Bluesky account and an app password; a Facebook page access token with `pages_manage_posts` and `pages_read_engagement`, and **Meta app review** for those permissions before the posts are public; press **Generate keys** in Integrations › Channels › Web push (and set the contact address) once, then switch alerts on per site. After pulling: `composer install`, `tenants:migrate`, `npm run build`.
    - Tests written, not run (`DistributionTest`, fake APIs and a fake push sender).
- [x] 9. Writer upgrades: eval scoring, learning from editor changes, headlines, numbers checked against live data
  - Built (Dec 9, 2026):
    - **Eval set** (`newsroom:eval --site=finance [--limit=5]`, by hand after a prompt change; real AI calls): 12 timeless topics per niche (config `newsroom.eval`), written by the normal writer and scored out of 100: facts 30 (what still blocks after the revision), sources 15, structure 15 (Key points, sections, "What it means for you"), length 15, SEO fields 15, originality 10. Drafts and their stories are deleted after scoring; scores stay per prompt version (`WriterService::PROMPT_VERSION`) and the command fails when the average drops against the previous version. Trial on finance: "How the Federal Reserve sets interest rates" scored 68 (628 words, 16k tokens); two fixes found and made (the facts score counted SEO warnings, and odd headline capitals).
    - **Learning from editors:** each filed article keeps the newsroom's draft; when an editor approves it with changes, what changed is kept paragraph by paragraph (`EditDiff`; the platform's own "Read also" / "More on" lines are left out). `newsroom:learn-style` (weekly, Monday 05:40) asks the AI for up to 5 rules from changes that repeat in 3+ edited articles; they wait as **style suggestions** in Settings › Newsroom (button at the top), and an editor adds the chosen ones to the style guide or dismisses them.
    - **Headlines:** after the check, the AI writes 5 headlines for the finished article, scores them against the text (accurate, clear, keyword) and the best one replaces the current headline only when it scores higher; the options are kept on the story. Switch in Settings › Newsroom › Style (on by default; one small AI call per article). Search Console CTR per headline style is left for later (needs live data).
    - **Added value:** news and analysis get a "What it means for you" section (no buy/sell advice) and one or two word-for-word quotes from the notes with who said them; articles that name the site's Markets instruments get a **"Prices at publication"** table built from the live data (never with demo prices).
    - **Numbers checked against live data:** in the quality gate, each instrument the text names is checked: the first price-sized number after the name may be at most 5% from the live price, or it is a problem for the revision (and a warning that keeps the article out of "publish on its own"). Trial: "Bitcoin at $91,000" against a live 100,401 was flagged; Gold and the S&P 500 within range were not.
    - **Learning loop:** the planner now gets how the newsroom's articles of the last 28 days did per category and type (views and engaged seconds per view from Analytics, groups of 3+ articles): the best 3 and weakest 2.
    - Tests written, not run (`WriterUpgradesTest`).
- [x] 10. Control room, daily report, cannibalization and content cleanup, trust pages
    - **Control room** (site dashboard › Content › Control room): today's pipeline (found in 24 h, planned, writing, held, failed, waiting for review, published today), AI use today (calls, tokens, failures), AI vs human articles over 28 days (count, views each, engaged seconds per view), and every story of today with lane, stage, article, confidence and a **timeline** of its AI calls (step, model, tokens, time, result).
    - **Kill switch:** Pause / Resume per site in the control room, and "Pause the newsroom on all sites" in Integrations › AI providers (`newsroom.paused`); `NewsroomService::isEnabled()` respects both, so every command stops.
    - **Daily report** (Telegram) now adds the most read article of the day and what the radar found.
    - **Content cleanup** (SEO tools): articles competing for the same Google search (two or more pages with 20+ impressions each, 28 days) with **Merge** (archive + 301 to the stronger one), and old articles nobody reads (live 120+ days, no views and no Google clicks in 60 days) with **Retire** (archive + 301 to the category) or Update. Thin tag pages were already noindex by the index rules.
    - **Trust pages:** Pages › "Add trust pages" creates "Editorial policy" and "How we use AI" as drafts to read and publish.
    - **Corrections:** Articles › "Add correction" puts a dated note at the top of the article and lists it on the public `/corrections` page.
    - Tests written, not run (`ControlRoomTest`).
- [x] 11. Tests (fake AI and fake outside APIs), docs, merge into `main`
  - Done (Dec 9, 2026): every test runs with `Http::preventStrayRequests()` (no real outside call can happen; AI, Telegram, Google, prices are faked), tests read against the code and fixed (sites of the Business niche start with default categories), scheduler fix (`newsroom:data-articles` used a method that does not exist and stopped `schedule:run`), `php artisan optimize` passes, deployment guide (schedule, where each key goes, page cache, `media:sizes`). The full suite was not run (owner's rule): run it before production. Merged into `main` together with phases 15, 16 and 18, which it is built on.

## Done when
On the finance site:
- the radar finds a rising story before the big outlets have finished covering it;
- a checked article is live within 15 minutes and updates itself as the story develops;
- routine articles publish on their own when they pass the confidence rule, and the owner reviews the rest from Telegram;
- Search Console data is in the admin and drives headline fixes and refreshes;
- new articles get internal links and are posted to the site's channels.
