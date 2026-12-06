# Phase 0 — Environment

**Goal:** the machine can run Laravel 13, Filament and the front-end build.

## Steps
- [x] 1. Install Composer locally (`~/.local/bin/composer`, runs with PHP 8.4)
- [x] 2. Create the Laravel 13 project in `/mnt/data/Work Area/Projects/MediaVerse`
- [x] 3. Write the plan (`docs/PLAN.md`)
- [x] 4. Create the git repo and push to GitHub (`main`)
- [x] 5. Install Node 22 with nvm
- [x] 6. `sudo apt install php8.4-intl php8.4-sqlite3`
- [x] 7. `sudo update-alternatives --set php /usr/bin/php8.4`
- [ ] 8. **(you)** Add nvm to `~/.bashrc` so `node` is v22 in your terminal (optional; scripts load nvm themselves)
- [x] 9. MySQL user `mediaverse` (rights on `mediaverse_*` and `mv_*` only), databases `mediaverse_central` and `mediaverse_testing`, credentials in `.env`

## Done when
- `php -v` shows 8.4 and `php -m` lists `intl`
- `node -v` shows v22
- `php8.4 artisan migrate` connects to MySQL
