# Deploying MediaVerse

This guide covers one Linux server (Ubuntu 24.04 or similar) running Nginx, PHP-FPM 8.4 and MySQL 8, and serving every site plus the admin panel. Local setup is covered in the [README](../README.md).

## 1. Server packages

```bash
sudo apt install nginx mysql-server php8.4-fpm php8.4-{cli,mysql,intl,mbstring,xml,curl,zip,bcmath,gd} unzip git supervisor certbot python3-certbot-nginx
```

You also need Composer, and Node 22 to build the assets. Node is only needed for the build, which can also run in CI.

## 2. Database user

Each site has its own database (`mv_tenant_{id}`), so the app user must be able to create databases with that prefix:

```sql
CREATE USER 'mediaverse'@'localhost' IDENTIFIED BY '<strong password>';
GRANT ALL ON `mediaverse\_%`.* TO 'mediaverse'@'localhost';
GRANT ALL ON `mv\_%`.* TO 'mediaverse'@'localhost';
CREATE DATABASE mediaverse_central CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## 3. The app

```bash
cd /var/www
git clone git@github.com:abdelrhmn-ismail/MediaVerse.git mediaverse
cd mediaverse
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env && php artisan key:generate
```

The production `.env` settings that matter:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://admin.example.com

DB_DATABASE=mediaverse_central
DB_USERNAME=mediaverse
DB_PASSWORD=<strong password>

CENTRAL_DOMAINS=admin.example.com     # the admin panel's domain(s), comma separated
TENANT_DB_PREFIX=mv_tenant_

QUEUE_CONNECTION=database
ANALYTICS_DISPATCH=queue              # record page views in the queue worker (see section 6)
```

Then run:

```bash
php artisan migrate --force
php artisan storage:link              # only needed while site media is on this server (R2 not switched on)
php artisan mediaverse:admin          # first Super Admin
php artisan optimize                  # config, route, view and event caches
sudo chown -R www-data:www-data storage bootstrap/cache
```

Keys of outside services are **not** in `.env`: after signing in, open **Integrations** in the admin
(AI providers, Storage, Email, Content sources, Market data), enter each key, press **Save and test**,
and check **Integrations → Overview** shows them Connected. They are stored encrypted with `APP_KEY`:
keep `APP_KEY` safe and never change it on a live server (if it changes, enter the keys again).
A server that still has the old keys in `.env` can copy them once with
`php artisan integrations:import-env`, then delete those lines.

Create the sites in the admin panel (**Sites → New site**) and add each site's domain there.

## 4. Nginx: one server block for every domain

The app finds the site from the request's domain. Nginx therefore sends every domain to the same app, with the same `server` block. A new site or a new custom domain needs no Nginx change. It only needs a DNS record pointing at the server, plus a certificate (section 5).

```nginx
# /etc/nginx/sites-available/mediaverse
server {
    listen 80 default_server;
    listen [::]:80 default_server;
    server_name _;                      # every domain: admin, sub-domains and custom domains
    root /var/www/mediaverse/public;
    index index.php;
    client_max_body_size 20m;           # image uploads in the admin

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param HTTP_HOST $host;
    }

    location ~* \.(css|js|svg|png|jpe?g|webp|avif|woff2?)$ {
        expires 30d;
        access_log off;
        try_files $uri /index.php?$query_string;
    }

    location ~ /\.(?!well-known) { deny all; }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/mediaverse /etc/nginx/sites-enabled/
sudo rm /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

A request to a domain that no site uses gets a 404 from the app.

## 5. SSL

Use one or both, depending on how the domains are set up.

- **Sub-domains of one domain** (`finance.example.com`, `gaming.example.com`, ...): use one wildcard certificate, issued with a DNS challenge. Certbot has a plugin for most DNS providers, for example `python3-certbot-dns-cloudflare`.
  ```bash
  sudo certbot certonly --dns-cloudflare --dns-cloudflare-credentials ~/.secrets/cloudflare.ini \
       -d example.com -d '*.example.com'
  ```
- **Custom domains** (`financenews.com`, ...): one certificate per domain, using the HTTP challenge, once the domain's DNS points at the server.
  ```bash
  sudo certbot --nginx -d financenews.com -d www.financenews.com
  ```

Certbot adds the `listen 443 ssl` lines and a renewal timer by itself. Check renewal with `sudo certbot renew --dry-run`.

If many custom domains are expected, consider Caddy instead of Nginx. Its "on-demand TLS" issues certificates automatically on the first request.

## 6. Queue worker and scheduler

**Scheduler.** It publishes scheduled articles every minute and rolls up analytics every hour. It also prunes old visits, prunes the activity log and refreshes the GeoIP database every month. It needs one cron line:

```cron
# crontab -u www-data -e
* * * * * cd /var/www/mediaverse && php artisan schedule:run >> /dev/null 2>&1
```

The admin's **Platform health** page shows a warning when the scheduler has not run recently.

**Market prices.** The scheduler also runs `markets:refresh` every few minutes (15 by default) on each site that has markets on (site dashboard → Settings → Markets). The provider, key and refresh time are set in the admin: **Integrations → Market data**. The default (Demo) shows made-up prices labelled "Demo prices". For real prices choose Twelve Data and enter its API key, on a Twelve Data plan whose licence allows showing prices to the public (the free plan does not) and whose per-minute limit covers the number of instruments (one credit per instrument per refresh). If the provider fails, the old prices stay and the error is logged.

**AI newsroom and distribution (phases 15 and 17).** The same cron line also runs the newsroom: finding stories (`newsroom:discover`, every 15 minutes), planning and writing (`newsroom:plan`, `newsroom:write`, `newsroom:fast-lane`), updates (`newsroom:follow-up`), data articles and the event calendar (`newsroom:data-articles`, `newsroom:events`), Telegram buttons and the daily report, Search Console (`seo:search-console`, daily), internal links (weekly) and social posts (`distribution:send`, every 5 minutes). `php artisan schedule:list` shows them all. Nothing is written for a site until its newsroom is switched on (site dashboard → Settings → Newsroom), and **Integrations → AI providers → Pause the newsroom on all sites** stops every site at once. Social posts are queued, so keep the queue worker below running.

**Autopilot (phase 19).** The same cron line also runs the autopilot. Each part is off until a site turns it on in Settings → Newsroom → Autopilot:

| Command | When | What it does |
|---|---|---|
| `newsroom:headline-tests` | 03:05 | Headline tests |
| `newsroom:seo-fix` | 04:30 | SEO fixer |
| `newsroom:refresh` | 05:50 | Refreshes of old articles |
| `newsroom:opportunities` | 06:40 | Search opportunities |
| `newsroom:brief` | 07:10 | Morning brief |
| `newsroom:alerts` | each hour at :07 | Smart alerts |
| `newsroom:rules` | every 15 minutes | Rules |

The brief and the alerts reach Telegram only when "Morning brief" and "Unusual numbers" are ticked in Integrations → Telegram.

After pulling this phase, run `php artisan tenants:migrate`.

**Keys are never in `.env` or in git.** Every outside service's key is entered once in the admin (**Integrations**, stored encrypted in the central `integration_settings` table; per-site channel passwords in each site's Settings → Distribution, also encrypted). On a new server, enter them there after the first deploy:

| Service | Where in the admin | How to get it |
|---|---|---|
| AI providers (Groq, OpenRouter, Gemini) | Integrations → AI providers | Each provider's console → API keys (free tiers) |
| Unsplash (article photos) | Integrations → Content sources | unsplash.com/developers → New application → Access key |
| Telegram bot (alerts, review buttons, channel posts) | Integrations → Channels | Message @BotFather `/newbot`; add the bot as admin of each site's channel |
| Web push | Integrations → Channels → Web push | Press **Generate keys** once and set the contact address (new keys cancel existing browser subscriptions) |
| Bluesky, Facebook page | Site dashboard → Settings → Distribution | Bluesky: Settings → App passwords. Facebook: page access token with `pages_manage_posts` + Meta app review |
| FRED, Finnhub (event calendar) | Integrations → Market data | fred.stlouisfed.org → API keys; finnhub.io → free key |
| Twelve Data (live prices) | Integrations → Market data | twelvedata.com → API keys (a plan licensed for public display) |
| Search Console | Integrations → SEO | Google Cloud service account (JSON), added as a user of each site's Search Console property |
| Core Web Vitals | Integrations → SEO | Google Cloud → API key with Chrome UX Report API and PageSpeed Insights API on |

**Page cache.** Visitors get cached pages (5 minutes by default, per site in Settings → General → Speed; every content change clears it). `PAGE_CACHE=false` in `.env` switches it off for the whole platform.

**Queue worker.** With `ANALYTICS_DISPATCH=queue`, page views are recorded by a worker, so pages respond faster. Keep it running with Supervisor:

```ini
; /etc/supervisor/conf.d/mediaverse-worker.conf
[program:mediaverse-worker]
command=php /var/www/mediaverse/artisan queue:work --sleep=3 --tries=3 --max-time=3600
user=www-data
numprocs=2
autostart=true
autorestart=true
stopwaitsecs=60
redirect_stderr=true
stdout_logfile=/var/www/mediaverse/storage/logs/worker.log
```

```bash
sudo supervisorctl reread && sudo supervisorctl update
```

Without a worker, set `ANALYTICS_DISPATCH=after_response`. Page views are then recorded in the same PHP process after the page has been sent.

**Optional: queue site creation.** Creating a site creates and migrates a new database. To do that in the worker instead of during the admin request, set `shouldBeQueued(true)` in `app/Providers/TenancyServiceProvider.php`.

## 7. Site media on Cloudflare R2

Every uploaded file (logos, favicons, article images, author photos, media library) is saved by
`Modules\Core\Support\SiteMedia` on the media disk: this server (`storage/app/public`) or Cloudflare R2,
switched in the admin (**Integrations → Storage**). In the bucket each site has its own folder:

```
media-verse/
├── finance/
│   ├── articles/2026/12/btc-tops-100k-a1b2c3.webp
│   ├── branding/finance-logo-d4e5f6.webp
│   ├── authors/  pages/  categories/  seo/
│   └── library/2026/12/...
├── gaming/ ...
└── platform/            (central files; the health check writes platform/health-check/)
```

**1. API token.** Cloudflare dashboard → R2 → Manage API tokens → Create API token, permission
**Object Read & Write**, limited to the bucket. A read-only token can list files but every upload
fails with "Access Denied".

**2. Public access.** R2 → the bucket → Settings → Public access: connect a **custom domain**
(e.g. `media.example.com`: best for SEO and caching, served through Cloudflare's CDN). The `r2.dev`
development URL works for testing only (rate limited). That address is the "Public address".
CORS is not needed: the sites only show the images with `<img>` tags.

**3. Admin → Integrations → Storage** (not `.env`): access key ID, secret, bucket (`media-verse`),
S3 endpoint (`https://<account_id>.r2.cloudflarestorage.com`) and public address, then
**Save and test**: it writes, reads and deletes a small file and loads it from the public address.
Switch on "Save site media on R2" when the test passes. The keys are stored encrypted with `APP_KEY`. Files are uploaded with
`Cache-Control: public, max-age=31536000, immutable` and their content type; file names never
change, so the long cache is safe.

**4. Check.** Admin → Platform → **Platform health** → "Media storage (Cloudflare R2)": it writes,
reads and deletes a tiny file and says what is wrong (for example "the R2 API token needs Object
Read & Write").

**5. Move the files already on the server.** First see what would happen:

```bash
php artisan media:move-to-r2 --dry-run            # all sites; --site=finance for one
```

Then, right after switching R2 on (a quiet hour is best: until the command finishes, older
images point to paths R2 does not have yet):

```bash
php artisan media:move-to-r2
```

It copies every site's files to R2 in the layout above (old `sites/{id}/...` paths included) and
updates every stored path: logos and favicon, articles (featured image and images in the text),
pages, categories, authors, share images and the media library. It is safe to run again. Local
files are kept: once the sites look right, delete `storage/app/public/sites` (and the site folders
next to it) by hand. Files that are missing locally are listed and left as they are.

## 8. Visitor locations

```bash
php artisan analytics:update-geoip
```

This downloads the free DB-IP City Lite database. The scheduler then refreshes it every month.

## 9. Deploying a new version

```bash
cd /var/www/mediaverse
php artisan down --retry=30
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force           # central database
php artisan tenants:migrate --force   # every site database (same migrations on all sites)
php artisan optimize
php artisan queue:restart
# once, after the deploy that brought phase 17: responsive copies of older images
# php artisan media:sizes
php artisan up
```

## 10. Backups: every site database

Back up the central database and every site database. The site databases all start with the `TENANT_DB_PREFIX`, so a backup script can find them by name:

```bash
#!/usr/bin/env bash
# /usr/local/bin/mediaverse-backup.sh: nightly dump of the central and every site database
set -euo pipefail
DIR=/var/backups/mediaverse/$(date +%F)
mkdir -p "$DIR"

for db in $(mysql -N -e "SHOW DATABASES" | grep -E '^(mediaverse_central|mv_tenant_)'); do
    mysqldump --single-transaction --routines --triggers "$db" | gzip > "$DIR/$db.sql.gz"
done

tar -czf "$DIR/files.tar.gz" -C /var/www/mediaverse/storage/app public   # logos and images (only while media is on this server)
find /var/backups/mediaverse -maxdepth 1 -type d -mtime +14 -exec rm -rf {} +   # keep 14 days
```

Keep the MySQL credentials in `/root/.my.cnf`, run the script nightly from root's crontab (`30 2 * * * /usr/local/bin/mediaverse-backup.sh`), and copy the backups off the server (S3, another machine).

To restore one site, run `gunzip < mv_tenant_finance.sql.gz | mysql mv_tenant_finance`. The other sites are not affected.

## 11. Checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, a new `APP_KEY`
- [ ] `CENTRAL_DOMAINS` is the admin domain; every site's domain is added to its site in the admin
- [ ] DNS for every domain points at the server; certificates issued; HTTP redirects to HTTPS
- [ ] `storage/` and `bootstrap/cache` writable by `www-data`; `storage:link` done while media is local
- [ ] Media on R2 (Integrations → Storage): token with Object Read & Write, custom domain as public address, R2 switched on, Platform health shows R2 "Working", `media:move-to-r2` run
- [ ] Cron line for the scheduler; queue worker running (or `ANALYTICS_DISPATCH=after_response`)
- [ ] Markets on a live site (Integrations → Market data): Twelve Data with its key and a plan licensed for public display (or keep the demo prices off)
- [ ] GeoIP database downloaded
- [ ] Outside service keys entered in Integrations (table in section 6); newsroom switched on per site only when ready
- [ ] `php artisan media:sizes` run once (responsive copies of images uploaded before phase 17)
- [ ] Nightly backups of every database, copied off the server
- [ ] Each site: branding, SEO settings and verification codes set; robots.txt and sitemap.xml checked
