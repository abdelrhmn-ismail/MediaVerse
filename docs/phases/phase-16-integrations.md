# Phase 16 — Integrations managed from the dashboard

Branch `phase-16-integrations` (built on `phase-15-ai-newsroom`, because the AI pages use the Newsroom module). Asked by the owner (Dec 9, 2026): every outside service (AI providers, R2, mail, markets, images, ...) gets its own page in the admin dashboard, where keys and passwords are entered, tested and changed. **No `.env` for integrations**: their keys live only in the database, entered from the dashboard.

## What stays in `.env` (cannot move)
Only what the app needs *before* it can read the database, or what protects the stored keys:
- `APP_KEY` (encrypts the stored keys; if it changes, the keys must be entered again)
- Database connection (`DB_*`), `CENTRAL_DOMAINS`, `TENANT_DB_PREFIX`
- App basics: `APP_ENV`, `APP_DEBUG`, `APP_URL`, session/cache/queue drivers, log level

Everything else that is a key, password, token, URL of an outside service or a provider choice moves to the dashboard and is removed from `.env` and `.env.example`.

## Integrations and their pages
Central admin, new sidebar group **Integrations** (Super Admin only). Owner (Dec 9, 2026): settings grouped by kind: one page per group (AI, Storage, Email, Content sources, Market data), one tab per service inside it:

| Page | Fields | Test button |
|---|---|---|
| Overview | One card per integration: Connected / Not set / Failing, last test time, last error | Test all |
| AI providers | Order of the free chain (drag to sort); one section per provider: Groq, OpenRouter, Gemini, OpenAI (paid), Claude (paid): enabled, API key, models, daily requests/tokens; today's usage | Send a tiny prompt to each model |
| Cloudflare R2 (media storage) | Access key ID, secret, bucket, endpoint, public URL; media disk: local / R2 | Write, read and delete a test file |
| Email (sending) | Mailer (SMTP / Resend / Postmark / log), host, port, user, password, from address and name | Send a test email to the signed-in admin |
| Markets data | Provider (demo / Twelve Data), API key, refresh minutes | Fetch one quote |
| Images (Unsplash) | Access key, app name (needed for the credit links) | Search one photo |
| Trend sources | Google Trends region, RSS feed list, GDELT on/off | Fetch each feed |

Site-specific settings (verification codes, analytics IDs, IndexNow key, ...) stay in each site's own settings pages: those are per site, these are platform-wide.

## How it works
- **One central table** `integration_settings`: `key` (e.g. `ai.groq`, `storage.r2`, `mail`), `values` (encrypted JSON with `APP_KEY`), `is_enabled`, `last_tested_at`, `last_test_ok`, `last_error`, `updated_by`. Central DB, because these are global (AGENTS.md section 2).
- **One class per integration** in a new `Modules/Integrations` module, implementing an `Integration` contract: `key()`, `label()`, `fields()` (Filament schema), `toConfig(array $values): array` (maps saved values to Laravel config keys), `test(array $values): TestResult`. A registry lists them; adding a service later = one new class.
- **Applied on every request**: the module's provider reads all rows (one small query on the central DB, no cache, so a save takes effect at once) in its `boot()` and calls `config()->set(...)`. So the existing code (`AiService`, the `r2` disk, mail, Markets) keeps reading `config()` and needs no change. Config files drop their `env()` calls for these keys and keep only safe defaults (e.g. provider URLs).
- **Secrets on screen**: password fields never show the saved value, only `•••• last 4`. Leaving a secret field empty keeps the old value; a "Clear" action removes it. Values never appear in logs, the activity log (only "R2 settings changed by X") or error messages.
- **After saving**: cache cleared and `queue:restart` signalled so running workers pick up the new keys.
- **Service + repository**: `IntegrationSettingRepository` (only DB access), `IntegrationService` (`save()`, `test()`, `clear()`, `status()`), thin Filament pages.

## Steps
- [x] 1. `Integrations` module: table, model with encrypted cast, repository, service, `Integration` contract and registry, boot-time config loading with cache.
- [x] 2. Overview page + shared page base (form with masked secrets, Save, Save and test, Remove saved settings, last test result; a status badge on every tab).
- [x] 3. AI providers page (move the provider status table from the site's Newsroom settings here); `Modules/Newsroom/config/config.php` without `env()`. Owner (Dec 9, 2026): each provider tab shows today's use and what is left: MediaVerse's own count against the free allowance (with a bar), and the provider's own figures where it reports them (Groq: requests left today and tokens this minute; OpenAI and Claude: per minute; OpenRouter: free tier or credits, from its account API; Gemini reports nothing, so only the own count).
- [x] 4. Cloudflare R2 page + media disk choice; `config/filesystems.php` `r2` disk without `env()`.
- [x] 5. Email page + test email.
- [x] 6. Markets page (Twelve Data).
- [x] 7. Content sources page: Unsplash and the free trend sources (Google Trends, GDELT; each site's own RSS feeds stay in its Newsroom settings). Used by phase 15 steps 3 and 7.
- [x] 8. One-time move: `integrations:import-env` copies today's `.env` values into the dashboard, then those lines are deleted from `.env` and `.env.example`. Done locally on Dec 9, 2026: Groq, Gemini, the chain and R2 tested Connected, Google Trends answered (GDELT was busy right after a manual check: test it again), then the keys were deleted from `.env`.
- [x] 9. Tests written, not run yet (`Modules/Integrations/tests/Feature/IntegrationsTest.php`: encrypted storage, config applied, empty secret kept, status after change and test, R2 switch, no secret in pages or error messages, Super Admin only) and docs (DEPLOYMENT.md, README, .env.example).

## Done when
- Every integration above is set and tested from its own page, with no key for it left in `.env`.
- Changing a key in the dashboard takes effect without editing files or restarting the server.
- Only Super Admins can open the Integrations pages, and no secret is ever shown in full.
