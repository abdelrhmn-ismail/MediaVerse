# Themes: data contract

Every site renders one theme (`resources/themes/{theme}`), falling back to `base` for any view or component the theme does not have. All sites share the same controllers, so **every theme receives exactly the same data**. A theme only decides how to show it. Rules: [AGENTS.md §4](../../AGENTS.md).

## Resolving
- Views: `view('theme::pages.article')` → `resources/themes/{theme}/views/pages/article.blade.php`, else `resources/themes/base/views/...`.
- Components: `<x-theme::article-card />` → `.../views/components/article-card.blade.php` (theme first, then base). Resolved at runtime, so a page in `base` uses the active theme's component when one exists.
- Errors: `theme::errors.404`, `theme::errors.500`, `theme::errors.503` (maintenance).
- Assets: each theme has `css/app.css` + `js/app.js` (Vite entries). `partials/head` loads them with `@vite(["resources/themes/{$theme}/css/app.css", "resources/themes/{$theme}/js/app.js"])`. Each theme's `js/app.js` imports `../../base/js/analytics.js`.

## Shared with every theme view
| Variable | Type | Notes |
|---|---|---|
| `$site` | `App\Models\Tenant` | `->name`, `->id`, `->url($path)` |
| `$theme` | `string` | active theme folder name |
| `$settings` | `array` | site settings: `branding.logo`, `branding.logo_dark`, `branding.favicon`, `branding.tagline`, `branding.primary_color`, `branding.accent_color`, `contact.*`, `social.{x,facebook,instagram,youtube,linkedin,tiktok,telegram,whatsapp}`, `seo.*`. File paths are on the public disk: use `$media($path)` |
| `$media` | `Closure(?string): ?string` | public URL of a stored file (logo, image), null for empty |
| `$menu` | `Collection<Category>` | main categories shown in the menu, each with `->children` |
| `$pageViewId` | `?string` | for `<x-theme::analytics-beacon />` |
| `$copyright` | `string` | footer copyright line (placeholders `{year}` / `{site}` already replaced) |
| `$markets` | `?array` | market prices (Markets module); `null` when the site has markets off. Keys: `ticker` (list of items, empty when the ticker is off), `groups` (list of `['key', 'label', 'items']`, MarketGroup order), `isDemo` (show a "Demo prices" label), `updatedAt` (`?CarbonImmutable`, newest quote), `page` (bool, `/markets` page on), `url` (`/markets`). Each item: `symbol`, `name`, `group`, `price`, `change`, `changePercent` (formatted strings, null without a quote), `direction` (`up` / `down` / `flat`), `quotedAt`. Base components: `<x-theme::market-ticker :markets="$markets ?? null" />`, `<x-theme::market-table :items="$group['items']" :caption="$group['label']" compact />`, `<x-theme::market-change :item="$item" tone="light|dark" />`, `<x-theme::market-status :markets="$markets" />` |
| `$headerMenu` / `$footerMenu` | `list<Modules\Pages\Support\MenuLink>` | menus set in the site dashboard (Navigation); each link has `->label`, `->url`, `->newTab`, `->children`, `->hasChildren()`. With no menu saved, the header falls back to the main categories |

Site settings also carry `layout.footer_about` and `code.{head,body_start,body_end}`; every layout includes `partials.custom-code` for the three regions.

## Per page (`pages/*`)
| View | Variables |
|---|---|
| `pages.home` | `$featured` (Collection<Article>, first one is the lead story), `$latest` (Collection<Article>), `$breaking` (Collection<Article>), `$sections` (Collection of `['category' => Category, 'articles' => Collection<Article>]`), `$mostRead` (Collection<Article>), `$meta` |
| `pages.article` | `$article`, `$related` (Collection<Article>), `$mostRead`, `$meta`, `$comments` (array: `show`, `open`, `items` (approved comments with replies), `count`, `articleId`, `requireEmail`, `moderated`, `maxLength`); render with `<x-theme::comments :comments="$comments" tone="light|dark" />` (posts to `POST /comments`, honeypot included) |
| `pages.page` | `$page` (static page: `title`, `body` → `bodyHtml()`, `template`, `updated_at`), `$meta`. URL `/{slug}` |
| `pages.category` | `$category` (with `->parent`, `->children`), `$articles` (LengthAwarePaginator<Article>), `$meta` |
| `pages.tag` | `$tag`, `$articles` (paginator), `$meta` |
| `pages.author` | `$author`, `$articles` (paginator), `$meta` |
| `pages.search` | `$query` (string, may be empty), `$articles` (paginator or null when no query), `$meta` |
| `pages.markets` | `$meta`; the prices are in `$markets` (never null here: `/markets` is a 404 when markets or the page are off). The base page works in every theme; finance has its own. |
| `pages.newsletter` | `$state` (`form` / `subscribed` / `unsubscribed` / `confirm` / `invalid`), `$token` (set when `confirm`: post to `route('newsletter.unsubscribe.confirm', ['token' => $token])`), `$meta`; validation errors in `$errors` (`email`). The base page works in every theme. |

**Newsletter box:** `<x-theme::newsletter-box tone="dark|light" id="..." title="..." text="..." />` (base component) posts to `route('newsletter.subscribe')`. It includes the honeypot field; keep the field named `website` if a theme overrides the component. Every theme shows it in its footer.

**Breaking news alerts:** `<x-theme::push-button tone="dark|light" />` (base component) prints nothing unless the site has web push on (`$pushKey`, from the Distribution module). The button stays hidden until `base/js/push.js` (imported by every theme's `js/app.js`) finds that the browser supports push; it registers `/sw.js` and calls `POST /_mv/push/subscribe` / `unsubscribe`. Every theme shows it in its footer, under the newsletter box.

`$meta` (array) for `<x-theme::seo-meta :meta="$meta" />`: `title` (full, template applied), `description`, `canonical`, `image` (absolute URL or null), `type` (`website` / `article`), `robots`, `og_title`, `og_description`, `twitter_card`, `twitter_title`, `twitter_description`, `twitter_image`, `twitter_site`, `feed` (RSS URL for `<link rel="alternate">`), `schema` (JSON-LD nodes, printed as one `@graph`), and for articles `published_time`, `modified_time`, `author`, `section`, `tags`. The base `seo-meta` component prints all of it (plus the site's verification codes); themes should keep using it.

## Site endpoints (not theme views)
`/robots.txt`, `/sitemap.xml` (index → `/sitemap-main.xml`, `/sitemap-articles-{n}.xml`), `/news-sitemap.xml`, `/feed`, `/feed/{category path}` — built by the Seo module, the same for every theme. Newsletter: `GET|POST /newsletter`, `GET|POST /newsletter/unsubscribe/{token}` (Newsletter module, renders `pages.newsletter`). Markets: `GET /markets` (Markets module, renders `pages.markets`).

## Models (read only in views, all relations already loaded)
- **Article**: `title`, `subtitle`, `excerpt`, `published_at` (Carbon), `updated_at`, `reading_time` (minutes), `views_count`, `is_featured`, `is_breaking`, `is_sponsored`, `featured_image_alt`, `featured_image_caption`, `featured_image_credit`; `url()`, `imageUrl()` (null when no image), `bodyHtml()` (safe to print with `{!! !!}`); `category`, `author` (nullable), `tags` (article page only).
- **Category**: `name`, `description`, `color` (hex or null), `url()`, `imageUrl()`, `parent`, `children`.
- **Tag**: `name`, `description`, `url()`.
- **Author**: `name`, `job_title`, `bio`, `social` (array), `url()`, `avatarUrl()`.

Never query in a view, never call a relation that is not listed above.
