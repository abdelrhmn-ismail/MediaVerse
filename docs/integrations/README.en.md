# Integrations: every outside service, step by step

How each outside service is connected, what was done, and what is still waiting, so it can be repeated on the production server or with new accounts.
**Keys are never written here or anywhere in git.** They are entered in the admin (**Integrations**, one page per group, one tab per service, **Save and test**) and stored encrypted in the central database. Per-site channel passwords (Bluesky, Facebook) are in each site's **Settings → Distribution**, also encrypted.
Arabic version: [README.ar.md](README.ar.md).

## Status (Dec 10, 2026)

| Admin page | Service | Used for | Status |
|---|---|---|---|
| AI providers | AI chain (order, pause) | Which AI is tried first, kill switch | ✅ Connected: Groq → OpenRouter → Gemini |
| AI providers | Groq | Writing articles (main, free) | ✅ Connected |
| AI providers | Gemini | Writing articles (fallback, free) | ✅ Connected |
| AI providers | OpenRouter | Writing articles (fallback, free models) | ⚪ Not set (optional) |
| AI providers | OpenAI, Claude | Paid, optional | ⚪ Off |
| Storage | Cloudflare R2 | All site images and files | ✅ Connected, live since Dec 9, 2026 |
| Email | Mail (SMTP) | Newsletter, weekly report, password reset | ⚪ Off (emails go to the log file) |
| Content sources | Unsplash | Article photos | ✅ Connected (Demo: 50 requests/hour) |
| Content sources | Trend sources | Google Trends, GDELT, Wikipedia (no keys) | ✅ Working (GDELT sometimes busy) |
| Market data | Market prices | Ticker, /markets, data articles | 🟡 Demo prices: needs Twelve Data |
| Market data | Event calendars: FRED | US economic report dates | ✅ Connected |
| Market data | Event calendars: Finnhub | Company earnings dates | ✅ Connected |
| SEO | Search Console | Clicks, searches, index status | ⚪ Not set (needs real domains) |
| SEO | Core Web Vitals (Google API key) | Real visitors' speed, PageSpeed tests | ⚪ Not set |
| Channels | Telegram bot | Alerts, Approve/Reject buttons, channel posts | ⚪ Not set |
| Channels | Web push | Breaking news alerts in browsers | ⚪ Not set (keys made in the admin) |
| Site settings | Bluesky, Facebook | Posting each new article | ⚪ Not set (per site) |

---

# Connected

## AI chain (AI providers → Chain)
**Used for:** the order in which the AI providers are tried. When one fails or reaches its daily limit, the next one is used, and the failed one rests for 15 minutes.
**Set to:** order Groq → OpenRouter → Gemini, timeout 180 seconds, pause off.
**Kill switch:** "Pause the newsroom on all sites" on this tab stops every site at once (each site also has its own pause in its Control room).

## Groq (AI providers → Groq)
**Used for:** the main free AI that writes and checks articles.
**Steps**
1. Sign in at https://console.groq.com (Google account works).
2. **API Keys** → **Create API Key** → name it `MediaVerse` → copy the key (it is shown once).
3. Admin → **Integrations → AI providers → Groq**: paste the key, switch it on, models `openai/gpt-oss-120b` and `openai/gpt-oss-20b`, daily limits 1,000 requests and 200,000 tokens → **Save and test**. Result: Connected.

## Gemini (AI providers → Gemini)
**Used for:** the free fallback when Groq is busy.
**Steps**
1. Sign in at https://aistudio.google.com with a Google account.
2. **Get API key** → **Create API key** → copy it.
3. Admin → **Integrations → AI providers → Gemini**: paste the key, switch it on, model `gemini-flash-lite-latest`, 400 requests a day → **Save and test**. Result: Connected.

## Cloudflare R2 (Storage → Cloudflare R2)
**Used for:** every uploaded image and file of every site (bucket `media-verse`, one folder per site).
**Steps**
1. Cloudflare dashboard → **R2** → create the bucket `media-verse`.
2. R2 → **Manage API tokens** → **Create API token** → permission **Object Read & Write**, limited to the bucket → copy the access key ID and the secret. (A read-only token fails every upload with "Access Denied".)
3. The bucket → **Settings → Public access**: switch on the `r2.dev` address for now (testing only, rate limited). For production connect a custom domain such as `media.<domain>`.
4. Admin → **Integrations → Storage**: access key ID, secret, bucket `media-verse`, the S3 endpoint (`https://<account id>.r2.cloudflarestorage.com`, shown on the R2 page), the public address → **Save and test** (writes, reads and deletes a small file). Then switch on **Save site media on R2**.
5. Files that were already on the server: `php artisan media:move-to-r2` (details in [DEPLOYMENT.md section 7](../DEPLOYMENT.md#7-site-media-on-cloudflare-r2)).
**Still to do:** the custom domain once the domain is chosen, then change the public address.

## Unsplash (Content sources → Unsplash photos)
**Used for:** one photo per AI-written article, hot-linked from Unsplash, with "Photo by {name} on Unsplash" and links under it; Unsplash is told each time a photo is used.
**Steps**
1. Create an account on unsplash.com and confirm the email.
2. https://unsplash.com/oauth/applications → **New Application**.
3. Tick the 4 guideline boxes → **Accept terms**.
4. Name `MediaVerse`, description `MediaVerse News sites article photos` → **Create application**.
5. Leave the Redirect URI as it is; keep only **Public access** ticked.
6. In **Keys** copy the **Access Key** only (the Secret key is not used).
7. Admin → **Integrations → Content sources → Unsplash photos** → paste → **Save and test**. Result: Connected.
**Later:** when the sites are live on real domains, **Apply for production** on the app page (5,000 requests/hour). Unsplash asks for screenshots of a live page showing the photographer credit; the code already meets the rest of their checklist.

## Trend sources (Content sources → Trend sources)
**Used for:** the trend radar (what people search and read now). No keys: Google Trends, GDELT and Wikipedia are free and open.
**Set to:** all three on. GDELT allows one request every few seconds, so a test can say "busy": test again a moment later.

## FRED (Market data → Event calendars)
**Used for:** dates of the main US reports (CPI, jobs report, GDP, PCE, PPI, retail sales), read every day at 05:20. The newsroom writes a preview the day before and a news piece on the day.
**Steps**
1. Free account at https://fred.stlouisfed.org (account menu, top right).
2. Account menu → **API Keys** → **Request API Key**.
3. Description `Economic release dates for our news sites' event calendar.` → tick the terms → **Request API Key**.
4. Copy the key (32 letters and digits).
5. Admin → **Integrations → Market data → Event calendars** → FRED field → **Save and test**. Result: Connected ("FRED: 5 reports in the next 30 days").
**Per site:** site dashboard → **Settings → Newsroom** → event feeds: tick FRED (not ticked on any site yet).

## Finnhub (Market data → Event calendars)
**Used for:** company earnings dates (previews and results articles for big stocks).
1. https://finnhub.io → **Get free API key** → register (email or Google) and confirm the email.
2. The **Dashboard** shows the API key: copy it.
3. Admin → **Integrations → Market data → Event calendars** → Finnhub field → **Save and test**.
4. Per site: Settings → Newsroom → event feeds: tick Finnhub.
**Done (Dec 10, 2026):** key from the Dashboard, saved and tested: Connected ("Finnhub: 3 earnings dates"). Not ticked on any site yet (step 4).

---

# Waiting

## Twelve Data (Market data → Prices)
**Used for:** real prices instead of the "Demo prices" (ticker, /markets, data articles, price checks in AI articles). Data articles stay drafts while prices are demo.
1. https://twelvedata.com → sign up → **Dashboard → API Keys** → copy.
2. The free plan does not allow showing prices to the public: a live site needs a paid plan whose licence allows public display and whose per-minute credits cover the instruments (one credit per instrument per refresh).
3. Admin → **Integrations → Market data → Prices**: provider **Twelve Data**, the key, refresh every 15 minutes → **Save and test**.
4. Per site: Settings → Markets → switch markets on.

## Telegram bot (Channels → Telegram bot)
**Used for:** alerts to the owner (breaking stories, articles waiting for review with Approve / Reject buttons, daily report, morning brief with its buttons, unusual numbers, problems), and posting articles to each site's channel. Tick what you want under **Send**: "Morning brief" and "Unusual numbers" are new (phase 19) and have to be ticked once.
1. In Telegram open **@BotFather** → `/newbot` → a name, then a username ending in `bot` → copy the **token**.
2. Send any message to the new bot (so it can find your chat).
3. Admin → **Integrations → Channels → Telegram bot**: paste the token → **Save and test**: it finds your chat id from the message you sent and shows it → put it in the chat id field → **Save and test** again (a test message arrives).
4. For channel posts: create a channel per site, add the bot as **admin**, then the site's **Settings → Distribution** → Telegram channel `@name` → **Save and check**.

## Web push (Channels → Web push)
**Used for:** "Get breaking news alerts" button on every site; browsers get a notice for "Developing" articles. Nothing to get from outside.
1. Admin → **Integrations → Channels → Web push** → **Generate keys** (once: new keys cancel existing browser subscriptions) → set the contact email → **Save and test**.
2. Per site: Settings → Distribution → switch browser alerts on.

## Bluesky (site Settings → Distribution)
**Used for:** posting each new article with a link card and its photo.
1. Create a Bluesky account per site (bsky.app).
2. **Settings → Privacy and security → App passwords → Add App Password** → copy it.
3. The site's **Settings → Distribution** → Bluesky: handle (e.g. `site.bsky.social`) and the app password → **Save and check**.

## Facebook page (site Settings → Distribution)
**Used for:** posting each new article on the site's page.
1. A Facebook page per site.
2. https://developers.facebook.com → **Create App** (type Business).
3. **Graph API Explorer**: choose the app and the page, permissions `pages_manage_posts` and `pages_read_engagement` → generate a **Page access token**, then make it long-lived (Access Token Debugger → Extend).
4. The site's **Settings → Distribution** → Facebook: page ID and token → **Save and check**.
5. Posts are seen by the public only after Meta's **App Review** of those two permissions.

## Google API key: Core Web Vitals (SEO → Core Web Vitals)
**Used for:** real visitors' speed (LCP, INP, CLS) and PageSpeed tests in SEO tools.
1. https://console.cloud.google.com → create a project (e.g. `MediaVerse`).
2. **APIs & Services → Library**: enable **Chrome UX Report API** and **PageSpeed Insights API**.
3. **Credentials → Create credentials → API key** → copy (best: restrict it to those two APIs).
4. Admin → **Integrations → SEO → Core Web Vitals** → **Save and test**.
Data appears only for public sites with visitors.

## Google Search Console (SEO → Search Console)
**Used for:** clicks, searches and index status per article, headline suggestions, content cleanup. Needs the real domains.
1. In the same Google Cloud project: enable **Google Search Console API**.
2. **IAM & Admin → Service Accounts → Create** → then **Keys → Add key → JSON**: a file downloads.
3. https://search.google.com/search-console: add each site (domain property), then **Settings → Users and permissions → Add user**: the service account's email, permission Full (or Restricted).
4. Admin → **Integrations → SEO → Google Search Console**: paste the JSON file's content → **Save and test**.

## Email (Email → Sending email)
**Used for:** newsletter confirmations, the weekly analytics email, admin password resets. Now off: emails are written to the log file.
1. Pick an SMTP service (e.g. Brevo, Resend, Amazon SES, or the domain's mail host) and verify the sending domain there (SPF and DKIM records in DNS).
2. Copy the SMTP host, port (587), username and password.
3. Admin → **Integrations → Email → Sending email**: mailer SMTP, host, port, username, password, from address (e.g. `news@<domain>`) and name → **Save and test** (sends a test email to the signed-in admin).

## OpenRouter (AI providers → OpenRouter), optional
**Used for:** a second free fallback (free models).
1. https://openrouter.ai → sign in → **Keys → Create key** → copy.
2. Admin → **Integrations → AI providers → OpenRouter**: key, switch on, a free model (names ending in `:free`) → **Save and test**.

---

**On a new server:** enter each key again in the same admin place (or keep the same database). Nothing goes in `.env` except APP_KEY, database, domains and drivers.
