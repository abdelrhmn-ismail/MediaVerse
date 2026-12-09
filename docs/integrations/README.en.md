# Integrations set up: steps followed

What was done to connect each outside service, so it can be repeated on the production server or with a new account.
**Keys are never written here or anywhere in git.** They are entered in the admin (Integrations) and stored encrypted in the database.
Arabic version: [README.ar.md](README.ar.md).

| Service | Used for | Status | Date |
|---|---|---|---|
| Unsplash | Photos for AI-written articles | ✅ Connected (Demo: 50 requests/hour) | Dec 9, 2026 |
| FRED | Dates of US economic reports (event calendar) | ✅ Connected | Dec 9, 2026 |

---

## Unsplash

**Used for:** the newsroom picks one photo per article, hot-linked from Unsplash, with "Photo by {name} on Unsplash" and links under it, and tells Unsplash each time a photo is used.

**Steps**
1. Create an account on unsplash.com and confirm the email.
2. Open https://unsplash.com/oauth/applications → **New Application**.
3. Tick the 4 guideline boxes → **Accept terms**.
4. Application name: `MediaVerse`. Description: `MediaVerse News sites article photos` → **Create application**.
5. Leave **Redirect URI** as it is and keep only **Public access** ticked.
6. In the **Keys** section copy the **Access Key** only (the Secret key is not used).
7. Admin → **Integrations → Content sources → Unsplash** → paste the Access Key → **Save and test**. Result: Connected.

**Later (when the sites are live on real domains):** on the same app page, **Apply for production** (5,000 requests/hour). Unsplash asks for screenshots of a live page showing the photographer credit. The code already meets the checklist: hot-linked photos, a download event on each use, the photographer and Unsplash credited and linked, and the app is not named like Unsplash.

**On a new server:** repeat step 7 with the same key (or create a new app).

---

## FRED (Federal Reserve Bank of St. Louis)

**Used for:** the event calendar reads the dates of the main US reports (CPI, jobs report, GDP, PCE, PPI, retail sales) every day at 05:20. The newsroom writes a preview the day before and a news piece on the day.

**Steps**
1. Create a free account on https://fred.stlouisfed.org (account menu at the top right).
2. Account menu → **API Keys** → **Request API Key**.
3. Description: `Economic release dates for our news sites' event calendar.` → tick the terms box → **Request API Key**.
4. Copy the key shown (32 letters and digits).
5. Admin → **Integrations → Market data → Event calendars** → paste it in the FRED field → **Save and test**. Result: Connected ("FRED: 5 reports in the next 30 days").

**Then, per site:** site dashboard → Settings → Newsroom: switch on the FRED event feed (finance first).

**On a new server:** repeat step 5 with the same key.

---

## Not set up yet

Finnhub (company earnings dates), Telegram bot, Twelve Data (live prices), Google API key (Core Web Vitals), Google Search Console (needs the real domains), Bluesky, Facebook page, Web push keys (generated in the admin). How to get each one: [docs/DEPLOYMENT.md, section 6](../DEPLOYMENT.md#6-queue-worker-and-scheduler).
