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
  social-feeds.php         v1.1.0 shared feed engine: settings, secrets, state, HTTP, locks, cron, logging, advercio_np_social_latest()
  social-youtube.php       YouTube channel URL parsing, channel ID resolution, Atom feed parsing
  social-facebook.php      Graph API requests, error mapping, post normalisation
  social-admin.php         Appearance → Social Media Feeds screen (admin only)
  appearance-schema.php    v1.2.0 appearance panels, settings (CSS templates, devices), presets, contrast pairs
  appearance.php           Appearance values, sanitising, CSS generation + cache, markup hooks, warnings
  appearance-customizer.php  Customizer panels/sections/controls, live preview, selective refresh
  appearance-admin.php     Advercio Theme menu: dashboard, resets, presets, backups, import/export (admin only)
  class-advercio-np-customize-*.php  Bound setting, size control, action control
  sidebar.php              Article sidebar: sidebar.css loading, search placeholder, YouTube embed → video card, “Show on” field, theme widgets
  class-advercio-np-widget-*.php     Widgets: Video, News list (posts), Social links
header.php / footer.php    Chrome; fire layout hooks
front-page.php             Homepage composer: iterates Homepage Layout rows → template-parts/homepage/section-{type}.php
single.php, page.php, archive.php, search.php, 404.php, index.php, sidebar.php, comments.php, searchform.php
template-parts/
  header/                  topbar, masthead
  navigation/              primary (desktop), catbar (mobile), drawer, bottom-nav
  homepage/                ticker, section-{featured,shortcuts,category,latest,video,special,gallery,banner,ad}
  cards/                   card-{slide,row,lead,grid,overlay,video,archive}, card-social-{video,post}
  article/                 header, share, footer, author, post-nav, related
  archive/                 loop, none
  footer/                  site-footer, newsletter
assets/css/                main.css (global), home.css (front page), single.css (singular), admin.css, editor.css, customizer.css, sidebar.css (only where the sidebar is shown)
assets/js/                 theme.js (global), home.js (front page), admin.js (settings page), customizer-controls.js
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
| `advercio_np_social_updated` ($source, $item) | A feed's newest item changed (purge page caches here) |
| `advercio_np_social_sync_event` ($source, $context) | Cron hook that runs a sync; context `cron`, `retry` or `initial` |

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
| `advercio_np_social_latest` ($item, $source) | Adjust or hide (return null) the item shown on the homepage |
| `advercio_np_social_items` ($items, $source) | All stored items of a source (used by the sidebar Video widget) |
| `advercio_np_social_http_attempts` | Attempts per feed request (default 2) |
| `advercio_np_appearance_schema` | Add or change appearance settings |
| `advercio_np_appearance_values` | Adjust appearance values before use |
| `advercio_np_appearance_css` ($css, $values) | Adjust the generated appearance CSS |
| `advercio_np_custom_css` | Adjust custom CSS before output |
| `advercio_np_appearance_backups_max` | Number of backups kept (default 10) |
| `advercio_np_section_heading_icon` ($icon, $title, $id) | Icon before a section heading |
| `advercio_np_sidebar_enhanced` | Turn the v1.2.0 sidebar design off (or on) regardless of the Customizer |
| `advercio_np_popular_post_ids` ($ids, $count) | Supply popular post IDs from a real analytics source (null = not available) |
| `advercio_np_youtube_thumbnail` ($src, $id) | YouTube thumbnail URL |
| `advercio_np_related_layout` ($layout, $found) | Related-news grid: `columns` and `count` |
| `advercio_np_video_special_pairs` ($pairs, $sections) | Homepage Video/Vishesh sections treated as a balanced pair (section index => type; empty array = none) |
| `advercio_np_shortcut_items`, `advercio_np_bottom_nav_items`, `advercio_np_related_count`, `advercio_np_content_width` | Misc |

## Social feeds (v1.1.0)

| Option | Contents | Autoload |
|---|---|---|
| `advercio_np_social_settings` | Per source: enabled, URL/ID, interval, max_age_days, (YouTube) exclude_shorts, (Facebook) api_version | yes |
| `advercio_np_social_secrets` | `fb_token`, `fb_app_secret`; overridden by `ADVERCIO_NP_FB_PAGE_TOKEN` / `ADVERCIO_NP_FB_APP_SECRET` | **no** |
| `advercio_np_social_state_{youtube,facebook}` | Normalised items (newest first), status, last_success, last_attempt, last_error (redacted), error_code, failures, meta (resolved channel ID, Page name) | yes |
| `advercio_np_social_log` | Last 50 events (redacted) | no |
| `advercio_np_social_lock_{source}` | Sync lock; created with `add_option()` so only one process wins; stale after 5 minutes | no |

Flow: the cron event `advercio_np_social_sync_event` runs `advercio_np_social_sync()`:

1. Take the lock.
2. Fetch with `advercio_np_social_http_get()`: one retry on network error, 429 or 5xx; 2 MB cap.
3. Parse and normalise.
4. On success, replace the items. On failure, keep them and record the error.

After a failure, a one-off retry is scheduled after 5, 10, 20… minutes (capped at the interval). Configuration and authorisation errors are not retried early.

Recurring events use custom schedules `advercio_np_{N}min`. They are re-created on settings change, healed on `init`, and removed on `switch_theme`.

The homepage calls only `advercio_np_social_latest()`, which reads the stored option. `section-video.php` uses the YouTube item as the first card and removes any post with the same YouTube ID. `section-special.php` puts the Facebook item first. Both keep the configured item count.

Item shape: common `id, title, url, published` (timestamp); YouTube adds `channel_title, thumbnail, description, is_short`; Facebook adds `message, type` (image, video, link, text, other), `image, link_url`. Only http(s) URLs on the platform's own hosts are kept for permalinks and images.

## Appearance customizer (v1.2.0)

| Option | Contents | Autoload |
|---|---|---|
| `advercio_np_appearance` | Flat map of schema keys. An empty or missing value means the original design. Responsive keys add `_tablet` / `_mobile`. | yes |
| `advercio_np_custom_css` | Sanitised custom CSS | yes |
| `advercio_np_appearance_css` | Cache: `{hash, css}`; the hash covers the version, values and homepage sections | yes |
| `advercio_np_appearance_backups` | Up to 10 snapshots (filterable) (manual and automatic) | no |
| `advercio_np_appearance_presets` | Up to 20 saved presets | no |

Flow:

1. Each schema entry has a type (color, size, number, select, toggle, url, font_file, text), a CSS template and optional devices.
2. `advercio_np_ap_generate_css()` turns stored values into CSS in four buckets: all, desktop (≥1024px), tablet (768–1023px) and mobile (≤767px).
3. Homepage section fields (`sections.items`) add per-section rules on the stable class `anp-hs-{key}`.
4. The result is printed at `wp_head` priority 101 as `#advercio-np-appearance-css`, after the theme CSS. Custom CSS follows in `#advercio-np-custom-css`. With nothing customized, nothing is printed.
5. The cache is cleared when the appearance or settings options change, on Customizer save and on theme switch. The Customizer preview always regenerates.

In the Customizer, appearance settings are option settings `advercio_np_appearance[key]` with postMessage transport. A selective-refresh partial replaces the style element. Existing News Portal settings appear through `Advercio_NP_Customize_Bound_Setting`, previewed through the `advercio_np_setting` filter.

Snapshots (export, backup, preset) contain generator, type, version, created, appearance, design and custom_css. Imports keep only known keys with valid values.

## Article sidebar (v1.2.0)

`sidebar.php` prints the sidebar ad slot, then `dynamic_sidebar( 'sidebar-1' )`. `single.php`, `archive.php` and `index.php` include it only when the area has widgets; Story Studio posts never show it. The theme does not replace widget output with static HTML:

- `assets/css/sidebar.css` styles core widgets and blocks, the theme widgets and the ad slot. Every rule is scoped to `.anp-sidebar`, so the footer widget area is not affected. Customizer settings set the `--anp-sb-*` variables on `.anp-sidebar`.
- `dynamic_sidebar_before` / `_after` mark when `sidebar-1` is being rendered (`advercio_np_in_sidebar()`). Only then:
  - `render_block_core/search` adds a placeholder when none is set;
  - `widget_block_content` (priority 20, after WordPress's autoembed at 8) replaces each YouTube embed `<figure>` that holds an iframe with `card-social-video.php`. The title comes from the iframe or the caption. The date is the feed's date when the channel feed has the same video, otherwise none.
- `in_widget_form`, `widget_update_callback` and `dynamic_sidebar_params` add the “Show on” field and the `anp-only-desktop` / `anp-only-mobile` wrapper class.
- `theme.js` binds the inline players (`[data-anp-player]`) on every page.
- **Sticky sidebar (v1.2.2):** `theme.js` sets `--anp-sb-top` on the sidebar. The value is the height of what stays pinned plus `--anp-sb-sticky-gap` (16px):
  - what stays pinned is the WordPress toolbar, and a sticky `.anp-header`, `.anp-primary-nav` or `.anp-catbar`, but only if its sticky area reaches the article;
  - for a sidebar taller than the screen, the value is `innerHeight − height − gap`, a negative top, so the sidebar sticks by its bottom.

  A ResizeObserver on the sidebar, header and layout row keeps the value current, and `anp-sidebar--tall` marks the tall case. Sticky positioning is contained by `.anp-layout--sidebar`, which holds the article (with post navigation, related news and comments) and the sidebar; the footer is outside it. No ancestor sets overflow (only `body`, which does not create a scroll container), so sticky works.
- **Related news (v1.2.2):** `advercio_np_related_layout()` picks the desktop columns and the count. `related.php` prints `anp-related--c{1–4}` (and `--odd`), and `.anp-related` is a size container: `@container` rules switch 4 → 2 columns below 720px and 3 → 2 below 560px, where an odd first card spans the row.
- With Customizer → Sidebar → Sidebar design → Classic (`advercio_np_ap( 'sidebar_style' )`), none of the above runs and the v1.1.1 output is unchanged.

## Page background and colour scheme (v1.2.3)

- The site is light-only. `header.php` prints `<meta name="color-scheme" content="only light">` and `main.css` sets `color-scheme: only light` on `:root`. "only light" is what makes browsers' automatic dark modes for websites (Chromium Auto Dark Theme and others) leave the page alone; `light` alone does not. There is no dark theme and no `prefers-color-scheme` rule; `tests/integration/background.php` checks that none is added.
- `--anp-page-bg` (default `#FFFFFF`) is the page canvas, painted by `html` and `body`. The Customizer settings `bg_color`, `color_desktop_page_bg` and `color_mobile_page_bg` write this variable on `:root`. `.anp-main` stays transparent, so a Customizer background image or gradient on `body` still shows through; `bg_content` colours it when wanted.
- Intentional tints stay as they are: navy menu bar and footer, saffron accents, peach shortcut tiles, the ticker's light grey, card image placeholders, and the optional "light grey band" homepage section background.

## Boxed site layout (v1.2.6)

- `site_layout` = `boxed` is CSS only, inside `@media (min-width: 1024px)`: `html` paints the outside (`--anp-outer-bg`, default `#EEF0F3`) and `body` becomes the box (`max-width: var(--anp-box-width, 1220px)`, `margin: var(--anp-box-gap, 24px) auto`, `box-shadow: var(--anp-box-edge, …)`). `body` keeps `--anp-page-bg`, so the Customizer page background still colours the box. No template change: every visible part of the page is inside `body`.
- `box_width`, `box_gap` (desktop-only sizes), `box_outer_bg` and `box_edge` (`border` = 1px ring in `--anp-border`, `none`) only set variables; they do nothing unless the layout is boxed.
- In boxed mode `.entry-content .alignfull` (normally `100vw` wide) is held to the box width. The other fixed elements are the menu drawer (fixed, covers the window by design) and the phone bottom bar (below 1024px, unaffected). Sticky elements (primary menu, article sidebar) keep working because `body` gets no `overflow`.

## Headline and bullet colours, Facebook image surround (v1.2.5)

- `color_heading` colours `.anp-card__title` and `.anp-article__title`, and also emits `.anp-card--bullet .anp-card__title { color: var(--anp-bullet-title, var(--anp-text)) }`, so bullet headlines never take the headline colour. `color_bullet_title` sets `--anp-bullet-title` on `:root` and the same rule, so it works with or without a headline colour and regardless of the order the values are saved in. `color_bullet_marker` colours `.anp-card--bullet::before`.
- `special_backdrop` (`white`, `dark`) hides `.anp-img--backdrop`, the blurred copy behind complete-media Facebook images, and sets the box background (`#FFFFFF` with a 1px inset border, or the existing `#26313D`). The image keeps `object-fit: contain`.
- `tests/seed/seed-appearance.php key=value …` / `off` sets and restores appearance values for browser tests.

## Breaking-ticker animations (v1.2.4)

- **Switching animations** (`ticker_direction`): each choice is CSS only. `home.js` toggles `is-active` on the incoming headline and `is-leaving` on the outgoing one; the choice sets the start state on `.anp-ticker__item` and the exit state on `.is-leaving` (transforms, `filter`, `clip-path`), and `.is-active` is the settled state. `is-leaving` is removed after the element's own `transition-duration`.
- **Continuous scroll** (`marquee`): the choice only sets `--anp-ticker-mode: marquee` on `.anp-ticker`. On load, `home.js` reads it (never with reduced motion), shows every headline, appends a copy of the list with `aria-hidden="true"` and `tabindex="-1"`, adds `.anp-ticker--marquee`, and sets `--anp-marquee-duration` from half the list width and `--anp-ticker-speed` (px per second). A keyframe moves the list by −50%, so the loop has no gap. Paused by `:hover`, `:has(:focus-visible)` and `.is-paused` (pause button). Because the mode is read on load, the setting reloads the Customizer preview.
- **Label effect** (`ticker_label_fx`): `dot` shows `.anp-ticker__label::before` (defined in `main.css`, hidden by default); `pulse` animates the label's brightness.
- The global reduced-motion rule stops all of these.

## Media display modes

| Mode | Where | Rule |
|---|---|---|
| Editorial thumbnail | Featured slider and supporting stories, category blocks, Vishesh post thumbnails, gallery | Fixed card ratio, `.anp-img { object-fit: cover }`: a deliberate crop |
| Complete media | Video player (`.anp-player`, 16:9, black), Facebook card (`.anp-card__media--contain`), image campaign banner in the grid | `object-fit: contain`: the whole image or video frame is visible |

`.anp-img--yt-frame` is used for YouTube `hqdefault.jpg` thumbnails. The file is 4:3, with the 16:9 frame between black bars. Inside the exact 16:9 player, `cover` removes only those bars.

Gallery rows are sized from the column width (`container-type: inline-size` on `.anp-gallery`, `cqi` units), so tiles stay 16:9.

## Homepage grid and menu conventions

- Consecutive `category`, `latest`, `video`, `special` and `banner` sections whose width is not `full` share one `.anp-home-grid` (24 columns on desktop; spans: quarter 6, narrow-third 7, third 8, wide-third 9, half 12, two-thirds 16). `front-page.php` tracks the running column count and passes `divider` to every block after the first in a row (`.anp-has-divider` draws the thin column rule). Tablet: two columns; mobile: one.
- Partial-width video renders one overlay card; partial special renders thumbnail rows (section *limit*); partial banner renders the campaign box. Full width keeps the band layouts.
- **Video & Vishesh pair (v1.2.1):** `advercio_np_video_special_pairs()` finds rows whose only members are one `video` and one `special` section and that use fewer than 24 columns. `front-page.php` passes `pair` to both templates. Their sections get `.anp-pair` and span `var(--anp-pair-video, 12)` / `var(--anp-pair-special, 12)` columns (Customizer → Video & Vishesh row sets the variables; “Use the widths set in Homepage Sections” returns no pairs).
  - The paired video card shows its title below the frame (`advercio_np_ap_video_overlay( true )`, unless Video card layout says otherwise).
  - In a pair (or always, with *Latest Facebook post* = featured), the Facebook post renders with `card-social-post.php` variant `feature`: a complete 16:9 image box, then the title, excerpt and a `.anp-card__foot` holding the meta and the “Facebook पर देखें” link. Text-only posts get `.anp-card--fb-textonly`. Without a Facebook post, the first Vishesh article renders as `card-grid.php` with `anp-card--feature anp-card--post-feature`.
  - Rows with a third section keep the 1.1.1 layout.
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
- Social feeds:
  - Separate settings page (`manage_options`, Settings API nonce, `show_in_rest` false).
  - Refresh and Test go through `admin-post.php` with `check_admin_referer` and a capability check.
  - Tokens are write-only and stored non-autoloaded (or set as constants), then redacted by `advercio_np_social_redact()` from everything stored or shown.
  - Feeds are fetched only server-side in cron or on an admin action.
  - YouTube XML is parsed with `LIBXML_NONET`; DOCTYPE and ENTITY declarations are rejected.
- Appearance:
  - Customizer and admin screens require `edit_theme_options`; Custom CSS requires `edit_css`.
  - Every value is sanitised against its schema type. Images must be local attachments; fonts must be .woff or .woff2.
  - Backup actions go through `admin-post.php` with a nonce and a capability check. Imports are limited to 512 KB of JSON and need a confirm step.
  - Custom CSS has tags and script vectors removed. There is no JavaScript field.
- Sidebar widgets: settings are sanitised in `update()` (choices whitelisted, counts clamped, only YouTube URLs kept, categories verified). Output is escaped, and nothing is shown without real content.
- No direct SQL. Queries exclude non-published and password-protected posts.
