# Phase 15 — AI newsroom: an AI that runs a site's content on its own

Branch `phase-15-ai-newsroom`. Asked by the owner (Dec 7, 2026). **Started on the owner's go-ahead (Dec 7, 2026), finance site first, on free AI providers.**

## What the owner wants
Open a site's dashboard (e.g. Finance) and have an AI that:
- runs that dashboard: it can do what an editor does (categories, sub-categories, tags, posts, SEO fields, images);
- every day, finds out on its own what is happening in the site's niche today;
- plans the day: which stories to cover, under which category, and creates a category or sub-category when one is missing;
- writes and publishes **30–50 articles a day** per site, with a length that fits each story (see "Article lengths");
- gives every article a good image that fits the story and is **free of copyright problems** (Unsplash, see "Images");
- never depends on one AI company and costs nothing to run: it chains **free AI providers** and moves to the next one when a limit is reached (see "AI providers");
- reads the day's trends for free (Google Trends RSS, news RSS feeds, GDELT), no paid search API;
- works alone, day after day, with the owner able to watch and step in.

## Read this first: risks the plan has to handle
Research done before writing this plan (sources at the end). These shape every step below:

1. **Google's "scaled content abuse" spam policy.** Publishing many pages mainly to rank, without adding value, breaks Google's spam policies whether a person, a script or an AI wrote them. Google's guidance on generative AI says the same. Google is reported to look at whole **site networks**, not just single pages, which matters for MediaVerse because it runs several sites from one owner. 50 long AI articles a day on a new site is exactly the pattern these updates target. The answer is not to stop. It is to make every article worth reading (real reporting, sources, analysis, data), ramp up slowly, and watch Search Console.
2. **Finance is "Your Money or Your Life" content.** Wrong numbers or invented facts hurt readers and the site's trust. Every article needs a fact check against its sources, and the site needs a review mode.
3. **Length follows the story, not a fixed number.** A short market move padded to 3,000 words reads as filler, which Google and ad networks both treat as low value. Lengths per article type are set in "Article lengths" below.
4. **Bylines must be honest.** Google News expects real bylines and author information. Inventing reporters (made-up names, AI headshots, fake credentials) counts as deception. The AI writes under an openly labelled desk author such as "Finance Desk", with a page that explains how articles are produced and checked.
5. **Images come from Unsplash, used the way Unsplash asks.** The image is shown from Unsplash's own link (hot-linked, not copied to R2) with the credit "Photo by X on Unsplash" linking to the photographer and Unsplash. A stock photo never shows the real event; it illustrates it.
6. **Never copy the sources.** The AI reads several sources and writes its own article with its own structure and analysis, citing the sources. An originality check blocks articles too close to a source.
7. **Cost: free tiers only.** The owner wants no AI bill. Free tiers have small daily limits that change without notice (late 2026: Gemini Flash about 20 requests a day; Groq about 1,000 requests and 200,000 tokens a day per model; OpenRouter `:free` models 50 a day, 1,000 after a one-time $10 credit). So the newsroom counts tokens per provider and model, sends the AI short source notes instead of whole pages, and moves to the next provider when one is used up. Paid providers (OpenAI, Claude) can be added later as extra links in the chain.

## Owner decisions (Dec 7, 2026)

### First site
**Finance only** at the start (brand name not chosen yet). Gaming and news come later, after finance has run well.

### Article count
**30–50 articles a day per site** (the site's daily range, editable in its settings). Ramp-up (step 11) still starts lower.

### Article lengths
Ad networks (Google AdSense, Ezoic, Mediavine, Raptive) set **no word limit**: they reject sites for thin, copied or low-value content, not for long articles. Too short reads as thin; padded long articles lose readers, and engaged time is what ad revenue follows. So the length depends on the article type:

| Type | Words | Used for |
|---|---|---|
| News | 600–900 | what happened today, with context |
| Analysis | 1,000–1,500 | why it matters, numbers, what comes next |
| Explainer | 1,200–1,800 | a topic explained from the start |
| Guide | 1,500–2,500 | how-to and evergreen pages |

- Hard floor **600 words** (nothing thin), hard ceiling **2,500 words** (no padding).
- The planner picks the type per story; a normal day is mostly news and analysis (average about 1,000–1,200 words).
- The owner can change the ranges per site in the settings page.

### Images
- **Unsplash only** for AI articles. The article stores the Unsplash image link (hot-linked), never a copy in R2.
- Shown with the credit "Photo by {name} on Unsplash", both linked, as the Unsplash API guidelines require. When the image is used, the AI calls Unsplash's download endpoint (also required by the guidelines).
- **R2 stays for the owner's own files**: images uploaded manually from a computer go through `SiteMedia` as today. An editor may also paste any image link by hand.
- Unsplash API limits: a new app gets a low hourly limit (demo); production needs Unsplash's approval for a higher one. Apply before going live.
- When no Unsplash image fits well, the article is published with a branded card made in code (headline over the site's colours) or flagged for a human to pick one.

### AI providers: free chain, no single provider
Used in this order; when one is used up or fails, the next one takes over:

1. **Groq** (free plan, open models such as `openai/gpt-oss-120b`): main writer, fast.
2. **OpenRouter** (free `:free` models): second.
3. **Google Gemini** (free tier in Google AI Studio): third, also good for short jobs (tags, SEO fields).

Paid providers are optional extra links, off until the owner turns them on: **OpenAI (ChatGPT)** uses the same client (its API has the same format); **Claude** gets its own class with the official Anthropic PHP SDK when needed.

- Groq, OpenRouter, Gemini and OpenAI all accept the same "chat completions" request, so one client class (Laravel HTTP, no new package) serves all four; only the URL, key and model names differ.
- Each provider has a list of models; the chain tries each model of a provider before moving on.
- Moves on after: a rate limit (429), a used-up daily token allowance (counted by us, per provider and model), a timeout or server error. The model rests for a cool-down (the provider's Retry-After, else 15 minutes; a bad key rests a day) and comes back by itself.
- Order, models, keys and daily token allowances live in `.env` / the module config; nothing is hard-coded in the code that writes articles.
- The fact check prefers a **different** model from the writer, so one AI does not only check its own work.
- Usage per provider and model per day is counted in the central database (the free limits are per account, shared by all sites); every AI call is also logged in the site's database (stage, provider, model, tokens, time, result).

## How it works (one day, one site)
```
 06:00  Discover   ─ read the site's sources (RSS feeds of trusted outlets, news APIs, web search),
                     group items that are about the same story, drop what the site already covered
 06:15  Plan       ─ AI editor picks today's 30–50 stories, gives each an angle, type, length,
                     category (creates missing ones within limits), tags, keywords, publish time
 06:30→ Research   ─ per story: fetch and read 3+ sources, pull facts, numbers, quotes, with links
        Write      ─ article in the site's style: title, excerpt, body, sub-headings, FAQ, sources list,
                     SEO title and description, internal links to the site's own articles
        Check      ─ fact check every number and claim against the research notes; originality check;
                     SEO and readability check; finance disclaimer; fix or hold for a human
        Image      ─ search licensed images, AI vision picks the best fitting one, or makes a branded card
        Publish    ─ through ArticleService: published, scheduled across the day, or "Pending review"
 23:00  Report     ─ what was published, held, failed, AI used, early traffic, tomorrow's ideas
```

## Building blocks
- **Module** `Modules/Newsroom` (Service + Repository like the rest). The AI uses the existing services (`ArticleService`, `CategoryService`, `SiteMedia`, ...) as its tools. It never writes to the database directly, so every business rule (slugs, review flow, cache flush, IndexNow, sitemap) still applies.
- **AI providers** behind one `AiClient` interface with the free chain above (`AiService` picks the provider and model, counts usage, falls back). JSON answers with fixed fields for plans, articles and checks. API keys in `.env` only.
- **Queue jobs + scheduler**: one job per stage per story, so a failure retries one step, not the day. Runs on the central queue with the site's tenancy started (like analytics jobs).
- **Site databases** (same tables in every site, by tenant migration): `newsroom_sources`, `newsroom_stories` (found stories, their plan, notes, sources and the article made), `newsroom_runs` (each AI call: stage, provider, model, tokens, result).
- **Central database**: `newsroom_ai_usage`, requests and tokens per provider and model per day, with cool-downs (the free limits belong to the account, shared by all sites).

## Steps
- [x] 0. Owner decisions: finance first; 30–50 a day (start lower); lengths per type; Unsplash images; free AI chain (Groq → OpenRouter → Gemini). Set later in the settings page: review mode or full auto (default: review), trusted sources.
- [x] 1. Foundations: Newsroom module; `AiClient` + OpenAI-compatible client + `AiService` (free chain, fallback, cool-downs, usage per day in the central DB); tenant tables (`newsroom_sources`, `newsroom_stories`, `newsroom_runs`); settings page per site (on/off, review or auto, daily range, lengths per type, publishing hours, style guide, banned topics, new categories per day) with the AI providers' status; the desk author ("{Site} Desk").
- [x] 2. One article by hand: the editor types a topic (and optional source links) → research → write → check → save as draft. Measure quality and real tokens per article, and tune the prompts with a small eval set (10–20 topics per niche with a checklist: facts right, sources cited, no copied passages, structure, SEO fields).
  - Done (Dec 10, 2026): Write with AI (site dashboard › Content). First real run on finance: 656 words in 97 seconds, about 18k tokens, a photo from Unsplash; the check held one trial for a contradiction between sources, as designed. The eval set is in phase 17 step 9 (`newsroom:eval`). Fixes from the trials: wait up to 60 s for a model under a per-minute limit, short rests for overloads, at least 1,500 tokens for thinking models, search by the topic's main words, photo chosen from descriptions when no picture-seeing model is free.
  - Built (Dec 9, 2026): site dashboard › Content › **Write with AI** (topic, type, optional links, category or "let the AI choose", notes for the writer). Research: the editor's links, else the site's news feeds (starting feeds per niche, checked to be readable without a browser) then GDELT; pages are reduced to their paragraphs, and the AI writes short numbered notes. Writer works from the notes only; a second model checks every claim; one automatic revision when the check finds problems or the text is too short, then a second check. Saved as a draft by the desk author with tags, SEO fields, a sources list and (finance) a disclaimer; the story keeps sources, notes, problems, models and tokens. First real runs: about 20–55 seconds and 10–16k tokens per news article. Tests written, not run (`WriterTest`). Still to do in this step: the eval set (10–20 topics per niche) and prompt tuning.
- [x] 3. Discovery (free, no keys): Google Trends "Trending now" RSS for the site's country, RSS feeds of trusted outlets per site, GDELT; the newsroom reads the linked pages itself and keeps short notes; story clustering, de-duplication against the site's own articles, scoring (fresh, fits the niche, search interest, gaps in the site's coverage).
  - Built (Dec 10, 2026):
    - `newsroom:discover`, every 30 minutes, on sites with the newsroom on.
    - **Sources:** the site's news feeds (last 36 hours) and Google Trends "Trending now" for the site's country, each trend with its news articles and search volume.
    - **Grouping:** items about the same story are grouped by shared headline words (`Support\Headline`).
    - **Matching:** new items are added to stories found in the last 3 days. Stories the site already wrote about (articles of the last 3 days) are skipped.
    - **Rating:** one AI call rates up to 60 new stories for fit with the site (0–10). Below 5 is skipped as off-topic. Stories found while no AI answered are rated on the next run.
    - **Score (0–100):** fresh 30 + outlets 25 + search volume 25 + fit 20.
    - Stories not seen for 48 hours are dropped.
    - **Screen:** site dashboard › Content › **Story ideas**, with Write now (`WriterService::writeStory`: the story's own articles first, then the feeds and GDELT), Items, Skip / Bring back, and Look for stories now.
    - **First run on finance:** 93 items in 74 stories; the top ones were IRS 2027 tax brackets (Trends 5K+, 3 outlets), Nvidia, the Fed and mortgage rates; celebrity and sport stories were skipped as off-topic.
    - GDELT stays in research only (too strict a rate limit for discovery).
    - Tests written, not run (`DiscoveryTest`).
- [x] 4. Daily planner: the AI editor builds the day's plan from the scored stories, inside the daily range and the free AI allowance left today. It may create categories and sub-categories, with limits: at most 2 new per day, only when at least 3 planned stories need it, never a duplicate or near duplicate, always placed under the right parent. The plan is visible in the dashboard and can be edited before it runs.
  - Built (Dec 10, 2026):
    - `PlannerService` + `newsroom:plan` (hourly at :45, sites with the newsroom on; `--whole-day` fills the day at once).
    - **Rounds:** a quarter of the day's maximum before the publishing hours, the rest spread over them, so later news still gets a place. Each round stays inside the daily maximum and the AI allowance left today (about 4 requests and 16,000 tokens per article; stories planned but not written count too).
    - **AI editor:** one call picks the stories from the best-scored found ones (fit 5+, seen in the last 48 hours) and gives each a type, an angle (a direction, never new facts), a category and keywords. Each row repeats the story's first title words; a row whose words match another story is moved to it (models shift the numbers), and a row matching none is dropped.
    - **New categories:** only under an existing main category, only when 3+ stories of the round need it, never a duplicate or near duplicate ("ETF" / "ETFs", 85% similar), at most the day's limit (settings, default 2). Made hidden from the menu. A refused request falls back to the closest section or the parent.
    - Without an AI answer, the best-scored stories are planned as news.
    - Publish times: spread over the round's hour (at least 10 minutes apart), inside the publishing hours. Publishing itself is step 8.
    - **Screen:** site dashboard › Content › **Today's plan** (time, story and angle, type, category, score, status; day filter; Change, Remove, Plan the next round, Plan the whole day). Story ideas got **Add to today's plan**.
    - **First run on finance:** 22 of 30 planned at 17:30: tax brackets, Nvidia, mortgage rates, Fed, oil, retirement tax moves; a mix of news, analysis and one guide.
    - Tests written, not run (`PlannerTest`).
- [x] 5. Writer: article types and lengths, the site's style guide, a clear structure (key points box, sub-headings, data tables where useful, FAQ, sources list), internal links, SEO title / description / slug / tags, finance disclaimer on finance sites. Facts only from the research notes; nothing invented.
  - Built (Dec 9, 2026):
    - `newsroom:write` (every 5 minutes, sites with the newsroom on, 2 articles per site per run) through `DeskService`: writes today's planned stories about an hour before their publish time, earliest first. Stories of earlier days that were never written are skipped; a story stuck in "writing" for 30 minutes (a crash) is marked failed.
    - When no AI answers, the story goes back to the plan and the run stops; the next run tries again.
    - The writer gets the plan's type, angle and keywords (plus the research keywords), the site's style guide and banned topics, and up to 8 of the site's live articles that share at least two headline words; it links 2–4 of them inside sentences. Only those paths survive the HTML cleaner; outside links get `nofollow`.
    - The AI gives a short slug with the main keyword; title, excerpt, SEO title / description / focus keyword, tags, Key points list, sub-headings, tables, FAQ (explainers and guides), sources list and the finance disclaimer as before.
    - **Today's plan** got **Write now** (planned or failed stories).
    - First run on finance: "IRS Raises 2027 Tax Bracket Thresholds, Impact on Planning", 830 words, 2 min 40 s, 18.5k tokens over Groq and Gemini. The check still found two wrong dates after the revision: step 6 holds such articles.
- [x] 6. Quality gate: a second AI pass checks each claim and number against the notes; an originality check compares n-grams with each source; SEO and readability checks; a duplicate check against the site's articles. A fail gets one automatic revision, then is held for a human with the reasons shown.
  - Built (Dec 9, 2026): `QualityGateService`, run on every article (planned, Story ideas, Write with AI).
    - **Blocking:** claims the fact check (a second model, not the writer's) finds unsupported or wrong; more than 8% of the article's 8-word phrases shared with one source; the same story as a site article of the last 30 days (headline words); shorter than 80% of the type's minimum.
    - **Warnings:** the failed ("bad") checks of the site's SEO checklist (image left out: it is chosen after) and readability (sentences averaging over 26 words, paragraphs over 140 words).
    - Anything found gets one automatic revision, then the gate runs again. Still blocking: the article is saved as a draft, the story is **Held** with the reasons (Today's plan, Story ideas and Write with AI show them). Warnings never hold an article; they stay in the story's notes.
    - First run on finance: a Culper Research / AppLovin story was held: the check found a time span and two "according to Yahoo Finance" lines that were not in the notes. 5 AI calls, 15.6k tokens.
- [x] 7. Images: search Unsplash; AI vision scores each candidate for fit and quality and rejects watermarks, logos, text-heavy or misleading images (no stock photo passed off as the real event); save the Unsplash link (hot-linked, not copied to R2), alt text, caption and the "Photo by X on Unsplash" credit with links; call Unsplash's download endpoint. Themes show external image links and their credit. Fallback: a branded card made in code, or flag for a human. Manual uploads keep going to R2 through `SiteMedia`.
  - Built (Dec 9, 2026): `ImageService`, after the quality gate, for every article.
    - Searches Unsplash for the main keyword, then the headline's words: landscape photos at least 1600 px wide, safe-search on, up to 6 candidates.
    - The AI picks one or none. It sees the small pictures when a model that sees images is in the chain (Gemini; Llama 4 on Groq or OpenRouter; GPT-4o/4.1/5; Claude: `vision` patterns per provider in the newsroom config), else it reads Unsplash's descriptions. It rejects watermarks, logos, text-heavy or poor photos and anything that would pass for the real event, person or place, and writes the alt text and an "illustration" caption.
    - The photo is hot-linked (new article columns `featured_image_url` and `featured_image_credit_url`; an uploaded image still wins), credited "Photo by X on Unsplash" with the photographer's link (`utm_source` = the app name in Integrations) through a new theme component `image-credit`; Unsplash's download endpoint is called.
    - The article form has the two new fields (outside image link, credit link); og:image, the SEO score and the admin list use the outside image when there is no upload.
    - No key, no fitting photo or no answer: the article is saved without an image and the reason is kept in the story's warnings (no branded card yet).
    - **Owner:** add the Unsplash key in Integrations › Content sources (free: unsplash.com/oauth/applications). Tests written, not run (`ImageTest`).
- [x] 8. Publishing: spread across the publishing hours (not 50 at 06:00); "Pending review" in review mode; IndexNow ping and sitemap through the existing flow; corrections: when a fact changes later, the AI can propose an update with an "Updated" note.
  - Built (Dec 9, 2026):
    - A planned story that passes the quality gate follows the site's review mode: **Pending review** (review mode, the default), or published at its planned time (**full auto**: scheduled when the time is still ahead, so `articles:publish-scheduled` puts it live). Held articles and articles from Story ideas or Write with AI stay drafts. Times come from the plan, so articles are spread over the publishing hours. IndexNow, sitemaps and feeds go through the usual article flow.
    - **Corrections and updates:** `newsroom:follow-up` (hourly at :15, 3 stories per site) looks at stories published in the last 48 hours that got 2+ new items from discovery since the article (or since the last look, at most every 3 hours). The AI reads the new reporting and, when something new matters, proposes an update: a one-line summary, one or two paragraphs with the new facts, the new sources, and anything in the article that may no longer be right. **Today's plan** shows such stories whatever the day, with **Review update** → **Add to the article** (an "Updated {date}" note at the top, an "Update" section before the sources, the new sources in the list; the modified date changes and IndexNow is pinged) or **Dismiss**.
    - Discovery now keeps a story's newest items when it has more than 15.
    - Tests written, not run (`DeskTest`).
- [x] 9. AI assistant inside the dashboard: a chat panel in each site's dashboard. The owner writes "create a sub-category ETFs under Markets", "rewrite the intro of this post", "what did best yesterday?", "pause today's plan". It works through the same services as tools and is limited by the user's role. Anything that deletes or publishes asks for a click to confirm.
  - Built (Dec 10, 2026):
    - **Content › Assistant** (`/admin/site/{site}/assistant`): a chat (messages, text box, Send; Ctrl + Enter sends). The conversation is kept in the page and the session per site (no table); **Clear conversation** empties it. `?article={id}` opens it about one article ("this post").
    - `AssistantService`: one AI call per message (stage `assistant`) with the tools the user may use; free models have no tool calling, so the AI answers JSON `{"reply", "action": {"tool", "args"} | null}`. The service checks the tool name and the role, then runs it through the existing services. The reply is in the admin's language; tool results are fixed admin texts (en + ar).
    - Tools: `find_articles` (title words or id), `top_articles` (yesterday, today, 7 or 28 days, from the analytics roll-ups), `plan_summary` (control room pipeline + on/off), `create_category` (main or sub-category; refuses near duplicates and unknown parents), `rewrite_section` (ReviewService's section rewrite: intro or a sub-heading), `publish_article` (a pending article goes through the review queue), `archive_article`, `pause_newsroom`, `resume_newsroom`. Articles are found by id or title words; when several match, the assistant lists them and asks which.
    - Limits: writers may find articles, see the most read, see the plan and rewrite their own drafts (ArticleService::canEdit); creating categories, publishing, archiving, pausing and resuming are for editors and super admins. Publish, archive, pause, resume, and a rewrite of a live article come back as a pending action with **Confirm** / **Cancel**; only Confirm runs it, and the role is checked again. Nothing deletes.
    - Tests written, not run (`AssistantTest`).
- [x] 10. Newsroom screens: Today (plan, progress, held items with reasons), Runs (every AI call with provider, model and tokens), Sources, Settings, AI usage per day, and a kill switch per site and for all sites (platform admin).
  - Done: Today's plan, Story ideas, Review queue, Control room (pipeline, AI use today, every story's AI calls with model, tokens and time; phase 17 step 10), AI usage per provider in Integrations › AI providers, kill switch per site (Control room) and for all sites (Integrations › AI providers). **News sources** screen added Dec 10, 2026 (site dashboard › Content › News sources): the RSS feeds the newsroom reads, each checked before it is saved, Check / Stop reading / edit / delete (`SourceService`, `NewsSourcesTest`). Finance got Cointelegraph and Bitcoin Magazine (crypto news was missing); both are now in the business defaults.
- [ ] 11. 🟡 Ramp-up and monitoring: start each site low (e.g. 5–10 a day in review mode), raise the daily range week by week while quality and Search Console stay healthy; alerts on falling impressions, a manual action, a fact-check failure spike, or the free AI allowance running out.
  - Started Dec 10, 2026: finance newsroom on, 5–10 articles a day, review mode (every article waits for approval). Alerts that exist: AI allowance used up and writing failing (Telegram, once Telegram is set up). Falling impressions and fact-check failure spikes were built in phase 19 step 6 (smart alerts, with the AI's likely reason). A Google manual action cannot be read from the Search Console API, so it has no alert. What is left of this step is running it: raise each site's daily range week by week.
- [x] 12. Learning loop: feed each article's analytics (phase 14: engaged time, scroll depth, sources of traffic) back into planning, so the AI favours the kinds of stories readers actually finish.
  - Done in phase 17 step 9: the planner gets how the newsroom's articles of the last 28 days did per category and type (views and engaged seconds per view), best 3 and weakest 2.
- [x] 13. Tests (fake AI responses, no real API calls in tests), docs, merge into `main`.
  - Done: tests with fake AI and `Http::preventStrayRequests()` (no real calls), merged into `main` with phase 17 (Dec 9, 2026). The full suite has not been run yet (owner's rule).

## Done when
With the newsroom on for one site, it runs a full day alone: finds the day's stories, plans them, creates a missing sub-category when needed, and publishes (or queues for review) the planned articles with sources, a licensed image and SEO fields, on the free AI chain. The dashboard shows each step, the AI used and anything it held back.

## Sources (research for this plan)
- Google spam policies (scaled content abuse): https://developers.google.com/search/docs/essentials/spam-policies
- Google guidance on generative AI content: https://developers.google.com/search/docs/fundamentals/using-gen-ai-content
- Google Search and AI-generated content (bylines, disclosure): https://developers.google.com/search/blog/2023/02/google-search-and-ai-content
- Google News policies (transparency, bylines): https://support.google.com/news/publisher-center/answer/6204050
- Reports on network-level AI spam detection: https://www.cmswire.com/digital-experience/googles-new-ai-spam-detector-judges-networks-not-pages-high-ai-sites-are-already-slipping/
- Unsplash API guidelines (hot-linking, attribution): https://help.unsplash.com/api-guidelines/unsplash-api-guidelines
- Pexels licence and API: https://www.pexels.com/api/ · https://pexels.com/terms-of-service
- News API comparison (GDELT, Finnhub, NewsAPI): https://geekflare.com/guides/global-news-api/
