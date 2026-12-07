# Phase 12 — Site media on Cloudflare R2

Branch `phase-12-r2-media`. Asked by the owner (Dec 7, 2026), to start after phase 11 and the Markets work (phase 10) are done.

The owner created the R2 bucket `media-verse` (location Western Europe). Every file uploaded anywhere (article images, logos, favicons, author photos, media library, future videos) goes to R2 through the one upload place, `Modules\Core\Support\SiteMedia`. Nothing is uploaded around it.

## Owner actions needed first
- [ ] A new R2 API token with **Object Read & Write** on the `media-verse` bucket. The first token can only read and list: a test upload got "Access Denied".
- [ ] Public access for the bucket, so site visitors can load the images: a custom domain (e.g. `media.{domain}`, best for SEO and caching) or, for testing only, the public development URL (`*.r2.dev`). Its address goes in `R2_PUBLIC_URL`.

## Folder layout in the bucket
One folder per site, and inside it one folder per kind of media:
```
media-verse/
├── finance/
│   ├── articles/2026/12/btc-tops-100k-a1b2c3.webp
│   ├── branding/finance-logo-d4e5f6.webp
│   ├── authors/jane-doe-g7h8i9.webp
│   ├── pages/...
│   └── library/2026/12/...
├── gaming/
│   └── ...
├── news/
│   └── ...
└── platform/            (central files that belong to no site)
```
Articles and the library are split by year/month so no folder grows huge.

## Steps
- [ ] 1. Credentials: R2 values in `.env` (never committed); `.env.example` lists the keys with placeholders. Done for the first (read-only) token.
- [ ] 2. Folder layout above in `SiteMedia::directory()`: `{site}/{folder}` (no `sites/` prefix), year/month for articles and the library; one list of allowed folder names (articles, branding, authors, pages, library, platform) so no upload lands in a random folder.
- [ ] 3. Check that every upload in the code goes through `SiteMedia` / `MediaUpload` (admin fields, article editor attachments, media library, demo data, commands); fix any that writes to a disk directly.
- [ ] 4. Switch with `MEDIA_DISK=r2`: public URLs from `R2_PUBLIC_URL`, long cache headers (`Cache-Control: public, max-age=31536000, immutable`) and the right content type on upload.
- [ ] 5. Command `media:move-to-r2`: copy the files already on the local `public` disk to the new layout on R2 and update the stored paths in every site database (dry run first).
- [ ] 6. Delete from R2 when a file is replaced or removed (logo changed, article deleted), as today on the local disk.
- [ ] 7. Platform health: an R2 check (can write, read and delete a small test file).
- [ ] 8. Tests (fake disk for the layout, folders and deletes), docs (README, DEPLOYMENT.md), merge into `main`.

## Done when
Uploading a logo or an article image in any site dashboard puts a WebP file in `media-verse/{site}/...`, and the site shows it from the public R2 address.
