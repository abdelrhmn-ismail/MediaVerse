# Phase 19 — Autopilot: content that updates itself, a dashboard that runs itself

Branch `phase-19-autopilot` (from `main`). The owner asked for this on Dec 10, 2026: "suggest advanced things that make the dashboard more automatic and the code more integrated with the AI". From the list of suggestions, the owner picked the seven items below and said to build them one at a time, in this order.

It builds on phases 14 (analytics), 15 and 17 (newsroom, Search Console, review modes, Telegram, distribution) and the SEO health report of phase 7. Nothing here needs a new paid service: the AI is the free chain, and Search Console and Telegram are used when they are connected (each step still works without them, with less data).

## Rules for every step
- Business logic in services, queries in repositories, thin Filament pages and commands (AGENTS.md section 3).
- Admin text in English and Arabic through keys (`lang:check` passes). AI prompts and saved text stay English.
- Anything the AI changes on a live article follows the site's review mode (Settings › Newsroom):
  - **Review first:** the change waits for an editor.
  - **When confident:** the change is applied only when the check found nothing.
  - **Automatic:** the change is applied at once.
- Every automatic change is logged, can be seen in the admin, and never changes an article's URL.
- Each step has its own switch and daily limit per site, inside the AI allowance of the day.
- Tests use fake AI and fake outside APIs (`Http::preventStrayRequests()`). Tests are written, not run (owner's rule); the full suite runs before production.

## A. Content that updates itself
1. **Refresh old articles.** Every morning the newsroom looks for live articles that need an update:
   - Google clicks fell 40%+ in 14 days (Search Console).
   - Views fell 40%+ in 14 days (Analytics).
   - The title names a past year ("Best ETFs for 2025").
   - The prices it quotes are 5%+ away from the live Markets price (finance).

   News reports of past events are left alone: they are a record of their day. For each article, the AI reads fresh sources and rewrites the article with the same URL, structure and internal links. It also covers the searches the page already gets on Google, and lists what it changed. The quality gate checks the new text. Then the change follows the review mode. When applied, a dated "Updated" line goes at the top, the new sources are added to the list, and Google is told (IndexNow). The new screen Content › Refreshes shows each refresh with:
   - why the article was picked, what changed, and what the check found;
   - **Compare** (old next to new), **Apply** and **Dismiss**.
2. **Opportunities from the site's own searches** (Search Console):
   - **New article:** a search with real impressions where no page of the site ranks in the top 20, or only a weak one does. The search goes to the plan as a story with its keywords.
   - **Add a section:** a search where an article ranks 8–20 (striking distance). The AI writes the missing section for that article (an h2 and a few paragraphs from fresh sources), and it goes through the gate and the review mode like a refresh.
   - Shown in SEO tools › Search Console with **Write it** / **Add section** buttons, and done on their own each day up to the limit.
3. **Headline tests.** A new article (or one picked by an editor) gets a second headline (the best runner-up of the writer's five). The two take turns for a few days. Which one wins is measured by how often readers click it:
   - on the site: clicks from the home and category pages per list-page view in each headline's hours;
   - on Google: CTR at a similar position (Search Console), when it is connected.

   The winner is kept and the result is stored, so the writer learns which headline style works on each site. Each test shows in the article's stats, and an editor can stop it.

## B. A dashboard that runs itself
4. **Rules ("when this happens, do that").** A screen per site to add simple rules, built from fixed parts (no code):
   - **When:** an article passes N views in an hour or a day; a category has had no new article for N days; an article gets N comments; Google clicks of an article fall N%; an article is published in category X.
   - **Then:** post it again to the site's channels; send a Telegram message; mark it as featured or breaking; add a story to the plan for that category; plan a refresh; plan a follow-up.

   Each rule has a switch, how often it may fire, and a log of when it fired and what it did.
5. **Morning brief.** Every morning the AI turns the numbers of the day before into a short brief per site: what happened, what worked, what needs attention, with action buttons ("Apply 3 refreshes", "Review 5 articles", "Write this opportunity"). It shows at the top of the site dashboard and is sent on Telegram with the same buttons. The platform dashboard gets one brief for all sites.
6. **Smart alerts for unusual numbers.** Each hour, today's traffic is compared with the same hours on the same weekday in the last 4 weeks. Alerts:
   - a jump or a drop in visits;
   - a new traffic source (a site or a social network that never sent visitors before);
   - an article taking off;
   - Google impressions falling;
   - many articles failing the fact check in one day;
   - the AI allowance running out.

   Before an alert goes out, the AI is given the numbers around it (sources, pages, countries, what was published) and writes the likely reason in one or two sentences. Alerts go to the dashboard and to Telegram, each kind at most once in a few hours. This also finishes the alerts of phase 15 step 11.
7. **Automatic SEO fixer.** The SEO health report's problems get a **Fix with AI** button and an automatic mode:
   - a missing or bad meta title or description;
   - missing image alt text;
   - an article with no internal links, or that nothing links to;
   - a missing focus keyword;
   - an excerpt that is too long or missing.

   The AI writes each fix from the article itself. Fixes follow the review mode (a list to approve, or applied on their own), and each one is logged.

## Steps
- [x] 0. Phase file, order agreed with the owner (Dec 10, 2026)
- [x] 1. Refresh old articles
  - Built (Dec 10, 2026):
    - `RefreshService` + `newsroom:refresh` every day at 05:50 (sites with the newsroom and refreshes on). It picks live articles 30+ days old that:
      - lost 40%+ of their views (Analytics, 30+ views before);
      - lost 40%+ of their Google clicks (Search Console decay);
      - name a past year in the title;
      - quote a price 5%+ from the live Markets price.

      The article with the most reasons goes first. Dated reports the newsroom wrote are never picked: news, fast lane, event previews and results, data articles. An article is looked at again at most every 60 days.
    - For each article:
      - Fresh research on the title and its main searches.
      - The AI is given today's date, the current text, the reasons and the page's Google searches. It returns the updated article (same structure, the site's own links kept, a year in the headline updated or removed), a one-line summary for readers and a list of changes. Or it says "leave it": a dated report, or nothing new.
      - The quality gate checks it. The current text counts as a source, so only new claims need the fresh notes.
    - The review mode decides what happens next:
      - Review first: waits.
      - When confident: applied when the check found nothing and the topic is not sensitive.
      - Automatic: applied unless something blocks.
    - **Apply:**
      - The same URL (slug kept).
      - A dated "Updated …" line at the top, which replaces an older one.
      - The live price table and the disclaimer added again.
      - The old and new sources merged.
      - SEO title and description updated, the other SEO fields kept. An article without a focus keyword gets the AI's.
      - IndexNow through the usual article save.
      - A refresh written before an editor's later change is refused.
    - **Content › Refreshes** (badge for waiting ones):
      - Why the article was picked, the number of changes, what the check flagged.
      - **Compare** (current and new text side by side, with the change list), **Apply**, **Dismiss**.
      - **Find articles now** and **Refresh an article** (any live article).
    - **Settings › Newsroom › Autopilot:** switch (off by default) and refreshes a day (default 3).
    - Fix found on the way: counting a page view changed the article's `updated_at`, so `dateModified` and sitemap `lastmod` moved on every visit. Views are now counted without touching it.
    - Trial on finance with the real AI (temporary article, rolled back):
      - "What is an ETF and how does it work in 2025" was picked for its past year.
      - 4 fresh sources, 8 changes listed, 642 words, about 11k tokens, 2–4 minutes.
      - Applied with the same URL; the year was taken out of the headline.
      - The first try kept "2025" because the AI did not know today's date (fixed).
    - Tests written, not run (`RefreshTest`).
- [x] 2. Opportunities from the site's own searches
  - Built (Dec 10, 2026):
    - **New articles:** a search with 50+ impressions in 28 days where even the site's best page ranks below 20 (new list "Searches without a good page" in SEO tools › Search Console) becomes a story in today's plan:
      - lane `search`, keyword = the search;
      - a guide for "how to / best / top" searches, otherwise an explainer;
      - written by the normal writer and filed by the review mode.

      Searches already planned, or already the words of a live headline, are left out.
    - **Sections:** a search where an article ranks 8–20 (the "close to page one" list) that the article does not answer under a heading yet. The AI reads fresh sources on the search and writes one section (h2 + 120–300 words), placed before the FAQ when there is one. If the article already answers it, or the sources do not, nothing is invented and it is left as it is. It is checked by the gate and filed like a refresh: Content › Refreshes, Compare / Apply, an "Updated" line. An article gets at most one section a month.
    - Buttons: **Write it** and **Add section** in SEO tools › Search Console. Morning run: `newsroom:opportunities` at 06:40, after the Search Console sync.
    - **Settings › Newsroom › Autopilot:** switch (off by default), new articles a day (2) and sections a day (2). Refreshes and sections have separate daily limits.
    - Trial on finance with the real AI (temporary data, rolled back):
      - The idea lists found the right searches, and "best bitcoin etf" was planned as a guide.
      - "etf expense ratio": the AI refused, because the fresh sources had nothing on it (nothing invented).
      - "bitcoin etf outflows": a 4-paragraph section from the sources, placed before the FAQ, 7k tokens, about 2.5 minutes.
    - Checked on screen (temporary Search Console rows, then deleted): both buttons and the new list render in Arabic.
    - Tests written, not run (`OpportunityTest`).
- [x] 3. Headline tests
  - Built (Dec 10, 2026):
    - `HeadlineTestService` + `newsroom:headline-tests` every night at 03:05. The two headlines take turns, **a day each** (A, B, A, B…), for 6 days by default; the number is always even.
    - A turn changes the headline only, quietly:
      - same URL;
      - no IndexNow;
      - no change to `updated_at`;
      - the page cache is cleared.

      Only a winning B is saved as a real change. A second run on the same day changes nothing.
    - **Measure**, per period:
      - list views: views of the home page and the article's category page;
      - clicks: views of the article whose previous page in the same visit was a list page (home, category, tag, topic).

      It counts from the raw analytics page views.
    - **Decision:**
      - Under 20 clicks in total: not enough data, the original stays.
      - One headline at least 10% better (relative): it is kept.
      - Otherwise: no clear difference, the original stays.

      Google is **not** used to decide: it refreshes titles in its results at its own pace, so a day-by-day comparison would mislead.
    - **The writer learns:** the last 6 clear winners ("X" beat "Y") go into the prompt that writes and scores the 5 headlines, as style examples.
    - **Start:**
      - On their own, for newsroom articles published in the last 48 hours that have a runner-up among the writer's 5 headlines (up to N tests at once, default 5).
      - By hand, on any live article, with your own second headline. Left empty: the writer's runner-up, or 5 from the AI.
    - **Ends on its own** when the headline is changed by hand or the article goes offline (nothing is changed).
    - **Content › Headline tests:** both headlines, which one shows, % clicked for each, clicks, status and result; **Start a test**, **Stop** (the original comes back).
    - **Settings › Newsroom › Autopilot:** switch (off), days (6), tests at once (5).
    - Checked on finance (rolled back): B went up with the same URL and updated date, the period was recorded, Stop brought A back. Both screens render in Arabic. The plan said results would also show in the article's stats; they are on the Headline tests screen instead.
    - Tests written, not run (`HeadlineTestTest`).
- [x] 4. Rules ("when this happens, do that")
    - **Built:**
      - Content › Rules: a sentence per rule ("When … then …"), a switch, a log of the last firings, edit and delete.
      - Triggers: views in an hour / a day, comments in a day, Google clicks falling N% (14 days against the 14 before, at least 10 clicks), published in a category (and its sub-categories), a category with no new article for N days.
      - Actions: post again to the ready channels (not web push), Telegram message, featured, breaking, plan a refresh, add a story to today's plan (from the new stories found that match the category's words).
      - "Plan a follow-up" was dropped: it is the same as adding a story or a refresh.
    - **Limits:**
      - Each rule fires once per article (or category) in its wait time (default 24 hours, at most 30 days).
      - Each rule fires at most 5 times per look, and once for the actions that use the AI (refresh, plan).
      - "Published in" only counts articles published after the rule was made, so an old category does not fire for everything at once.
    - Pairs that make no sense (featuring a category) are refused when saving.
    - `newsroom:rules` runs every 15 minutes.
    - Checked on finance (rolled back): a wrong pair was refused; views → Telegram logged "not set up"; a quiet category planned a story.
    - Tests written, not run (`RuleTest`).
- [x] 5. Morning brief (dashboard + Telegram)
    - **Built:**
      - `newsroom:brief` runs every morning at 07:10, after the refreshes (05:50) and search opportunities (06:40), so what they found is counted.
      - It gathers yesterday's numbers:
        - visits against the same weekday a week before (left out when that day had no visits);
        - the 3 most read articles and the top sources;
        - the newsroom's day (published, on their own, held, failed);
        - what waits: review queue, refreshes;
        - the best search opportunity.
      - The AI writes from them a one-sentence headline and up to 3 lines each for "What happened", "What worked" and "Needs attention". It is told to use only those numbers.
      - Without an AI answer, the brief is written from the numbers alone.
    - **Buttons:**
      - **Apply N refreshes** applies the waiting refreshes (up to 10). Ones an editor changed since are left on the Refreshes screen.
      - **Review N articles** opens the review queue.
      - **Write "search"** plans the opportunity for today.
      - A button works once, then shows what it did.
    - **Where it shows:**
      - At the top of the site dashboard, with **Write it now** / **Write again**. Buttons are for editors.
      - The platform dashboard gets one line per site (headline + what needs attention). It is hidden when no site has a brief.
      - Telegram: one message per site with the same buttons. Pressing one answers in the chat. Needs "Morning brief" ticked in Integrations › Telegram (a new choice, so it has to be ticked once).
    - **Settings › Newsroom › Autopilot:** switch (off).
    - The plan said "one brief for all sites" on the platform dashboard. It shows each site's brief in short instead, so no extra AI call and nothing saved in the central database.
    - Checked on finance: the real AI wrote it in 9 s (about 1,150 tokens), naming the most read articles and the held article. The dashboard and the platform dashboard render in Arabic, and the button applied and showed its result. The trial brief and the QA user were deleted.
    - Tests written, not run (`BriefTest`).
- [x] 6. Smart alerts for unusual numbers (with the likely reason)
    - **Built:** `newsroom:alerts` runs each hour at :07, after the analytics roll-up. It looks for:
      - **Visits up / down:** visits today from 00:00 to the last full hour, against the same hours of the same weekday in the last 4 weeks (at least 2 of them must have visits). It only checks from 03:00 on. Up is 1.6× the usual or more; down is half or less, with at least 40 visits.
      - **New source:** a referring site with 10 or more visits today that never sent one before.
      - **Taking off:** an article with 60 or more views in the last hour.
      - **Google impressions down:** the last 7 days against the 7 before, a fall of 30% or more from at least 1,000.
      - **Fact check holds:** 4 or more of today's AI articles held back, and at least 40% of what was written.
    - **The likely reason:**
      - The AI gets the numbers around the alert: sources, referrers, countries, the most read and newly published articles; for impressions the top pages of both weeks; for holds the problems found.
      - It writes the likely reason in one or two sentences, and says so when the numbers do not show one.
      - At most 3 AI calls per look; the rest are saved without a reason.
    - **The same alert** (kind and subject) comes again only after its quiet hours: 6 for visits, 12 for fact-check holds, 3 days for the others.
    - **Where it shows:**
      - Site dashboard, under the morning brief: open alerts of the last 3 days, close one or all. The widget is hidden when there are none.
      - Telegram, when "Unusual numbers" is ticked in Integrations › Telegram (a new choice).
    - **Settings › Newsroom › Autopilot:** switch (off).
    - The AI allowance alert was already there (`TelegramService::problem`, sent when writing finds no model), so it was not added again.
    - Phase 15 step 11: with these, all its alerts are built except Google's manual actions, which the Search Console API does not give.
    - Checked on finance: nothing unusual on the real data. The AI's reason for a made-up visits jump took 1.5 s and pointed at the direct visits. The widget renders in Arabic. The trial alerts and the QA user were deleted.
    - Tests: `AlertTest`.
- [x] 7. Automatic SEO fixer
    - **Problems found** (`SeoFixService::problems`):
      - meta title or meta description outside the lengths the SEO check wants;
      - no focus keyword;
      - excerpt missing or longer than 300 characters;
      - main picture or pictures in the text without alt text;
      - no link to another page of the site;
      - no article linking to it.
    - **The fix:**
      - The AI writes the text fields from the article itself, in one call (about 4 s and 2,500 tokens in the trial).
      - Each field is checked against the SEO rules: lengths, a focus keyword that is really in the article, alt text of 5 to 125 characters. A field that fails is left out and listed.
      - Links need no AI: topic links, and "Read also" lines in related articles (`InternalLinkService`).
    - **Applying it:**
      - Saves the meta fields, excerpt and alt texts without changing the updated date. URL and title never change.
      - Refused when the article was edited after the fix was written.
    - **Review mode** (Newsroom tab):
      - Review first: the fix waits.
      - When confident: applied on its own only when every problem got a fix.
      - Automatic: applied on its own.
      - Fixes asked for by hand always wait.
    - **Where:**
      - SEO health has a **Fix with AI** button on each article (editors).
      - A new screen, SEO tools › SEO fixes, with a badge, the old value next to the new one, Apply / Dismiss, and **Fix the weakest articles now** (3).
      - `newsroom:seo-fix` runs each night at 04:30 on the weakest live articles (score under 80), each article at most once in 30 days.
    - **Settings › Newsroom › Autopilot:** switch (off), articles per night (10).
    - Checked on finance (rolled back): an article went from SEO score 61 to 79 with the same URL, title and updated date. Its links could not be added because the local data has no topic pages or related articles. Both screens render in Arabic. The trial fixes and the QA user were deleted.
    - Tests: `SeoFixTest`.
- [ ] 8. Tests (fake AI and fake APIs), docs, merge into `main`
    - **Docs (done, Dec 11, 2026):**
      - README: the 7 new commands and an "Autopilot" section; the module list now has Markets, Integrations, Newsroom and Distribution.
      - DEPLOYMENT: the autopilot schedule and `tenants:migrate`.
      - CLAUDE.md: the phase 19 progress line.
      - docs/integrations (en, ar) and the Telegram description in the admin: morning brief and unusual numbers.
      - Phase 15 step 11: its alerts are done here (step 6).
    - **Full suite:** running (Dec 11, 2026) on a copy of the code at step 5, in 8 parallel runs, with fake AI so no tokens are spent. A broken dataset in `NewsSourcesTest` (`Http::response()` called before the app is up) stopped one run and was fixed. `AlertTest` and `SeoFixTest` run on their own.

## Done when
- Each of the seven items works on finance with its switch, daily limit and admin screen.
- Every automatic change can be seen, compared and undone or dismissed by an editor.
- Tests are written for every step, `lang:check` and `php artisan optimize` pass, and the phase is merged into `main`.
