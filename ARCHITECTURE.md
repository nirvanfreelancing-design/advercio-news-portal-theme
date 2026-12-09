# Architecture

Classic PHP theme (template hierarchy), vanilla JS, no build step, no runtime dependencies.

## File map

```
functions.php              Bootstrap: constants + loads inc/ modules
inc/
  icons.php                Inline SVG icon library (advercio_np_icon*)
  settings-schema.php      Settings schema → defaults, getters, sanitisation (single source of truth)
  setup.php                Theme supports, menus, image sizes, widget areas, body classes
  enqueue.php              Assets (home/single CSS+JS only where needed), design tokens → CSS vars
  template-functions.php   Dates (Hindi), view counts, images, cards, breadcrumbs, social, pagination
  content-queries.php      Query engine, caching, invalidation, de-duplication, module data providers, video data
  post-meta.php            Per-post editorial fields (featured/breaking/subtitle/video) + meta box
  navigation.php           Submenu toggle buttons, active states, category fallback menu
  ads.php                  Ad slots + article-middle injection
  integrations.php         Advercio Visual Builder / Story Studio / SEO contracts, layout hooks, Panchang filter
  performance.php          Emoji removal, preconnect, per-block CSS
  theme-settings.php       Admin page (admin only), schema-driven renderer
header.php / footer.php    Chrome; fire layout hooks
front-page.php             Homepage composer: iterates Homepage Layout rows → template-parts/homepage/section-{type}.php
single.php, page.php, archive.php, search.php, 404.php, index.php, sidebar.php, comments.php, searchform.php
template-parts/
  header/                  topbar, masthead
  navigation/              primary (desktop), catbar (mobile), drawer, bottom-nav
  homepage/                ticker, section-{featured,shortcuts,category,latest,video,special,gallery,banner,ad}
  cards/                   card-{slide,row,lead,grid,overlay,video,archive}
  article/                 header, share, footer, author, post-nav, related
  archive/                 loop, none
  footer/                  site-footer, newsletter
assets/css/                main.css (global), home.css (front page), single.css (singular), admin.css, editor.css
assets/js/                 theme.js (global), home.js (front page), admin.js (settings page)
```

## Data flow

```
Admin (Appearance → News Portal) ──options.php (nonce + edit_theme_options)──▶ advercio_np_sanitize_settings()
                                                                                 │
                                                       option: advercio_np_settings
                                                                                 │
front-page.php ─ reads sections.items ─▶ section-{type}.php ─▶ data provider (content-queries.php)
                                                                 │
                                    advercio_np_query_posts( spec ) ─▶ transient (IDs) keyed by cache version
                                                                 │                   ▲
                                                    WP_Query (publish, no password)  │ bumped on publish/unpublish/edit/
                                                                                      │ term/meta/thumbnail/settings change
                                                       card template parts ◀─ WP_Post
```

- Only post **IDs** are cached; posts are primed via `_prime_post_caches()` so titles/images are always current.
- Every relevant change bumps `advercio_np_cache_version` (always — caches may be written by concurrent processes). Fires `advercio_np_cache_flushed` for page-cache plugins.
- `advercio_np_seen()` tracks IDs rendered on the homepage so later sections skip them (setting: *avoid duplicates*). The ticker and video module do not de-duplicate.

## Settings model

`advercio_np_settings_schema()` defines sections → fields (`text, textarea, url, email, number, checkbox, select, icon, category, posts, image, color, code, group, repeater`). The same schema produces defaults, sanitisation and the admin UI. First-run repeater defaults (shortcuts, homepage sections) derive from the site's most-used categories at runtime — no hardcoded IDs. Read with `advercio_np_get_setting( 'ticker.count' )`.

## Hooks and filters

### Actions
| Hook | When |
|---|---|
| `advercio_np_before_header` / `advercio_np_after_header` | Around the site header |
| `advercio_np_before_main` / `advercio_np_after_main` | Inside `<main>` |
| `advercio_np_before_footer` / `advercio_np_after_footer` | Around the footer |
| `advercio_np_before_home_section` / `advercio_np_after_home_section` ($section, $index) | Around each homepage section |
| `advercio_np_article_before_content` / `advercio_np_article_after_content` ($post_id) | Around article content |
| `advercio_np_cache_flushed` | After content cache invalidation |

### Filters
| Filter | Purpose |
|---|---|
| `advercio_np_settings_schema`, `advercio_np_default_settings`, `advercio_np_setting` | Extend/override settings |
| `advercio_np_section_types` | Register homepage section types (add `template-parts/homepage/section-{type}.php`) |
| `advercio_np_query_spec`, `advercio_np_query_args`, `advercio_np_query_posts` | Adjust content queries |
| `advercio_np_use_homepage_manager` | Let page content/a builder render the front page |
| `advercio_np_show_ticker` | Show ticker beyond the homepage |
| `advercio_np_post_views` | Supply genuine view counts (return int or null) |
| `advercio_np_primary_category_id` | Primary category resolution |
| `advercio_np_fallback_image_id` | Image for posts without a featured image |
| `advercio_np_format_date` | Date output |
| `advercio_np_panchang_text` | Verified Panchang provider |
| `advercio_np_breadcrumbs_html` | Replace breadcrumbs |
| `advercio_np_show_ad`, `advercio_np_ad_allow_repeat` | Ad control |
| `advercio_np_design_tokens`, `advercio_np_icons` | Tokens and icons |
| `advercio_np_category_icon` | Icon suggested for a category on first run |
| `advercio_np_shortcut_items`, `advercio_np_bottom_nav_items`, `advercio_np_related_count`, `advercio_np_content_width` | Misc |

## Homepage grid and menu conventions

- Consecutive `category`, `latest`, `video`, `special` and `banner` sections whose width is not `full` share one `.anp-home-grid` (24 columns on desktop; spans: quarter 6, narrow-third 7, third 8, wide-third 9, half 12, two-thirds 16). `front-page.php` tracks the running column count and passes `divider` to every block after the first in a row (`.anp-has-divider` draws the thin column rule). Tablet: two columns; mobile: one.
- Partial-width video renders one overlay card; partial special renders thumbnail rows (section *limit*); partial banner renders the campaign box. Full width keeps the band layouts.
- Header menus (`primary`, `mobile`): an item linking to the home URL (or with class `anp-menu-home`) renders as the home icon box; `anp-icon-{name}` prepends a library icon; `anp-highlight` gives a saffron background; `anp-menu-end` pushes the item (and those after it) to the right.
- Text wordmark (`advercio_np_wordmark()`) is used in header and footer only when no custom logo image is set.

## Integration contracts

**Advercio Visual Builder** — Theme declares `add_theme_support( 'advercio-visual-builder' )` and `'advercio-design-tokens'`. A builder takes over a template by returning an absolute `.php` path from `advercio_np_builder_template( '', $context, $template )`; `$context` comes from `advercio_np_template_context()` (`front-page`, `single`, `page`, `category`, `tag`, `author`, `date`, `search`, `404`, `home`, `archive`). The filter runs on `template_include` at priority 5, so plugins hooking at default priority still win. Tokens: `advercio_np_get_design_tokens()` (also emitted as `--anp-*` CSS custom properties). Not required.

**Advercio Story Studio** — Declares `'advercio-story-studio'`. A post is treated as immersive when meta `_advercio_story_layout` is non-empty or `advercio_np_is_story_studio` returns true; the theme then injects no ads, sidebar, related posts or article header. Story Studio's own `template_include` (default priority) is never overridden. Not required.

**Advercio SEO / other SEO plugins** — The theme emits no meta description, Open Graph, Twitter cards or JSON-LD (`advercio_np_outputs_seo_meta()` returns false). `<title>` via `title-tag`. Breadcrumbs defer to Yoast/Rank Math when enabled; Yoast/Rank Math primary category is honoured. Not required.

No undocumented plugin internals are called; the only third-party function used is `pvc_get_post_views()` (Post Views Counter's public API), guarded by `function_exists`.

## Security

- Settings: Settings API (`options.php` nonce), `edit_theme_options` capability, schema-typed sanitisation (numbers clamped, selects whitelisted, colours via `sanitize_hex_color`, URLs via `esc_url_raw`, category/image IDs verified to exist).
- Ad code: raw scripts kept only when the saving user has `unfiltered_html`; otherwise `wp_kses_post`.
- Post meta: `register_post_meta` with `auth_callback` (edit_post) + meta box nonce.
- All output escaped late; SVG icons pass `wp_kses` with an explicit allow-list.
- No direct SQL. Queries exclude non-published and password-protected posts.
