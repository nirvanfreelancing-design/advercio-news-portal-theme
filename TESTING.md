# Testing

## Test layers

| Layer | File | What it proves |
|---|---|---|
| PHP lint | `php -l` on every file | Syntax on PHP 8.3 |
| Static analysis | `phpcs.xml.dist` (WordPress-Extra + PHPCompatibilityWP 7.4+) | Escaping, sanitisation, nonces, i18n, prefixing, PHP compat |
| JS syntax | `node --check assets/js/*.js` | Syntax |
| **WordPress integration** | `tests/integration/run.php` | Real WP: mutates content via core APIs, fetches rendered pages over HTTP, asserts |
| Browser | `tests/e2e/browser.test.js` | Slider, ticker, drawer focus trap, search, submenu keyboard, video play, overflow at 7 viewports, bottom-nav overlap, reduced motion |
| Admin E2E | `tests/e2e/admin.test.js` | Log in, edit settings through the UI, save, verify front end; forged nonce rejected; meta box |
| **Visual reference** | `tests/e2e/visual.test.js` + `tests/visual/compare.py` | Homepage geometry at 1199px and 390px within tolerance of the measurements taken from `design-references/`; full-page screenshots and side-by-side sheets in `dist/visual/` |
| Package | `bin/package.sh` + install on a fresh site | ZIP installs/activates; first-run rendering |

## Staging WordPress used in development

The cloud dev container cannot reach wordpress.org, so staging was assembled from package registries:

```bash
composer create-project johnpbloch/wordpress-core core          # WordPress 7.2
composer require wp-cli/wp-cli-bundle                            # WP-CLI
composer require aaemnnosttv/wp-sqlite-db                        # SQLite drop-in → core/wp-content/db.php
```

`wp-config.php` sets `DB_DIR`, `WP_DEBUG_LOG`, and `WP_HTTP_BLOCK_EXTERNAL` (update checks off). Served with `php -S localhost:8890 router.php` (a 10-line router that maps pretty permalinks to `index.php`). The theme directory is symlinked into `wp-content/themes/`.

**Caveat:** SQLite (via a third-party drop-in) is not MySQL. The full suite was therefore re-run on MariaDB, under `php -S` and under Nginx with PHP-FPM (see below). Real hosting is still untested. On Windows, LocalWP or XAMPP is the simplest equivalent.

### MariaDB run (2026-12-09)

A second copy of WordPress 7.2 with no SQLite drop-in, connected to MariaDB 10.11.14 (Ubuntu package), served by `php -S localhost:8892`. Fresh `wp core install`, theme activated, `tests/seed/seed.php` run, rewrite rules flushed.

| Suite | Result |
|---|---|
| Integration (`ANP_BASE_URL=http://localhost:8892`) | 89 / 89 (94 / 94 after the i18n tests were added) |
| Browser | 32 / 32 |
| Admin | 6 / 6 |
| Visual geometry | 2 / 2 |
| `debug.log` (WP_DEBUG on) | empty |

### Nginx + PHP-FPM run (2026-12-09)

The same MariaDB site served by Nginx 1.24 and PHP-FPM 8.3 (Ubuntu packages) with the standard WordPress `try_files $uri $uri/ /index.php?$args` rule and pretty permalinks. Re-seeded, then: integration 94 / 94, browser 32 / 32, admin 6 / 6, visual 2 / 2. `debug.log` and the Nginx error log stayed empty. Apache was not tested.

### Apache run (2026-12-09)

Apache 2.4.58 with mod_php 8.3 (prefork) and the standard WordPress `.htaccess` rewrite rules, against the same MariaDB database. Results: integration 94 / 94, browser 33 / 33, admin 6 / 6, visual 2 / 2, devices 7 / 7. Neither the Apache error log nor `debug.log` had any theme entries. The only `debug.log` line was WordPress core failing to reach wordpress.org for its language list, because this environment has no access to that host.

### Full-page cache run (2026-12-09)

No cache plugin could be downloaded here. Instead, an Nginx `proxy_cache` was put in front of Apache. It behaves like a page-cache plugin or CDN: it caches anonymous GET responses for 60 minutes, ignores `Cache-Control` and `Set-Cookie`, and bypasses POST requests, logged-in/comment cookies, `/wp-admin/`, `/wp-login.php` and the REST API. `X-Cache: HIT` was confirmed. The browser, admin and visual suites were run twice, and the second run came from the cache: browser 33 / 33, admin 6 / 6, visual 2 / 2 both times. The public HTML contains no nonces or per-user data.

Fixed as a result: the top-bar date was rendered on the server, so a cached page would show yesterday's date after midnight. The `<time>` element now carries the site's UTC offset and the next seven days' dates, formatted on the server. `theme.js` switches to today's entry when it differs from the cached one. A browser test serves a saved page with the clock moved to the next day and checks the date updates.

Not covered: a specific plugin's purge behaviour (WP Rocket, LiteSpeed Cache, W3 Total Cache). The theme's own query cache is cleared on content changes (integration test 16), but clearing the full-page cache is the cache plugin's job.

### Device emulation (`devices.test.js`)

Seven Playwright device profiles: iPhone SE, iPhone 13, iPhone 15 Pro Max, Pixel 7, Galaxy S9+, iPad Mini portrait and landscape. Each profile sets the real viewport, pixel ratio, touch input and mobile user agent. The tests check for no horizontal overflow on the homepage and a category page, that the bottom navigation is visible on phones, that the drawer opens and closes by tap, that every header link and button is at least 24px, and that there are no JavaScript errors. Result: 7 / 7. This found the top-bar links at 19px tall; they are now 24px.

These runs use Chromium's engine. Real Safari (WebKit), Firefox and physical devices were not available in this environment.

### Hindi translation (hi_IN)

`languages/hi_IN.po` and `hi_IN.mo` are compiled with `msgfmt --check` (365 entries, 327 translated). The untranslated entries are strings that are already Hindi in the source, plus brand names and URLs. Integration tests `I18N …` check that the `.mo` loads and that plain, plural and context strings translate. The admin screen was also checked in a browser with the site language set to हिन्दी: tabs, labels, help text and the save button all showed in Hindi. A WordPress core Hindi language pack must be installed (Settings → General → Site Language). Without it WordPress will not accept `hi_IN` as the site language.
### Lighthouse 12 (headless Chromium, local server, MariaDB site), after all fixes

| Page | Form factor | Performance | Accessibility | Best practices | SEO |
|---|---|---|---|---|---|
| Homepage | mobile | 90–95 | 100 | 100 | 92 |
| Homepage | desktop | 99–100 | 100 | 100 | 92 |
| Single post | mobile | 94–98 | 100 | 96 | 92 |
| Single post | desktop | 100 | 100 | 96 | 92 |

The audits that still fail:
- **SEO, meta description:** the theme deliberately emits none and leaves it to an SEO plugin (see ARCHITECTURE.md).
- **Best practices, console errors:** Gravatar avatars cannot load because the sandbox has no outbound network. This is not a theme fault.

The local server has no compression or HTTP caching, so the performance figures are indicative only.

Fixed after the first Lighthouse run:
- Small saffron text on light backgrounds (campaign tagline, previous/next post label, active mobile tab label) now uses `--anp-saffron-text`, the accent darkened 28% (5.4:1 on white).
- Slider dots and sub-menu toggles are now at least 24×24px (WCAG 2.5.8), so Lighthouse no longer flags target size. The visible dot size is unchanged.
- White text on saffron (the highlighted “वीडियो” menu item and mobile category item, the campaign button, the newsletter button, `.anp-button`, the tag hover state) now sits on `--anp-saffron-strong`. This is the accent darkened 22% (`#B95710` with the default colour), giving 4.7:1, which passes WCAG AA. Saffron icon-only boxes (the home button) keep the reference colour, because icons need only 3:1. The small mobile “Awadh” wordmark uses `--anp-saffron-text`. All of these are derived from the accent colour setting, so they follow any custom accent.

## Commands

```bash
# Staging-only view-counter stand-in (so view counts can be tested)
cp tests/seed/mu-anp-test-views.php wp-content/mu-plugins/

# Seed fixture content (posts tagged anp-test-fixture, “[TEST]” bodies).
# Run on a fresh install: it creates posts every time it runs.
wp eval-file tests/seed/seed.php

# Integration tests (site must be served)
ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/run.php

# Browser + admin + visual tests (Playwright library must be resolvable by Node)
ANP_BASE_URL=http://localhost:8890 node --test --test-concurrency=1 tests/e2e/browser.test.js tests/e2e/admin.test.js tests/e2e/visual.test.js

# Side-by-side reference comparison sheets (Pillow)
python3 tests/visual/compare.py

# Social feeds (v1.1.0). Fixtures only: no live YouTube/Facebook request.
cp tests/seed/mu-anp-test-social-images.php wp-content/mu-plugins/   # staging only
ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/social.php   # resets its own settings
wp eval-file tests/seed/seed-social.php        # feeds on, filled from fixtures
ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/social.test.js tests/e2e/media.test.js
wp eval-file tests/seed/seed-social.php off    # back to 1.0.0 behaviour

# Appearance customizer (v1.2.0). Both restore the appearance options they change.
ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/appearance.php
ANP_BASE_URL=http://localhost:8890 npm run test:appearance   # ANP_SHOTS=1 saves screenshots

# Article sidebar (v1.2.0). Needs the offline YouTube oEmbed stand-in.
cp tests/seed/mu-anp-test-oembed.php wp-content/mu-plugins/   # staging only
ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/sidebar.php   # sets and restores its own widgets
wp eval-file tests/seed/seed-sidebar.php full   # every widget type (or no argument: search, YouTube, links)
ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/sidebar.test.js
wp eval-file tests/seed/seed-sidebar.php off    # restore the previous widgets

# Article page: sticky sidebar and related news (v1.2.2).
wp eval-file tests/seed/seed-article.php          # long [TEST] article; prints its URL ("off" deletes it)
ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/article.php
wp eval-file tests/seed/seed-sidebar.php           # or "full" for a very tall sidebar
ANP_ARTICLE_URL=<url> ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/article.test.js
wp eval-file tests/seed/seed-sidebar.php off

# White page background, light-only colour scheme (v1.2.3).
ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/background.php
ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/background.test.js

# Boxed site layout (v1.2.6). The browser test sets and restores the layout through
# tests/seed/seed-appearance.php; its article check expects the full sidebar fixture.
wp eval-file tests/seed/seed-sidebar.php full
ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/boxed-layout.php
ANP_WP="wp --path=/path/to/site" ANP_ARTICLE_URL=<url from seed-article.php> ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/boxed.test.js

# Bullet headline colours and Facebook image surround (v1.2.5). Needs the social fixtures.
wp eval-file tests/seed/seed-social.php
ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/news-colours.php
ANP_WP="wp --path=/path/to/site" ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/news-colours.test.js

# Breaking-ticker animations (v1.2.4). ANP_WP is the WP-CLI command for the staging site;
# the browser test switches animations through tests/seed/seed-ticker.php and restores them.
ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/ticker.php
ANP_WP="wp --path=/path/to/site" ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/ticker.test.js

# Homepage Video & Vishesh row (v1.2.1). Needs the social fixtures.
wp eval-file tests/seed/seed-social.php
ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/homepage-pair.php   # sets and restores its own layout
wp eval-file tests/seed/seed-pair.php            # Video and Vishesh alone in one row
ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/homepage-pair.test.js
wp eval-file tests/seed/seed-pair.php off        # restore the homepage settings

# Static analysis
phpcs            # uses phpcs.xml.dist

# Package
bin/package.sh
```

Admin tests use `admin` / `admin` (override with `ANP_ADMIN_USER` / `ANP_ADMIN_PASS`). **Never run the seeder or tests against production** — they create and delete content.

## Results — 2026-12-12 (1.2.6: boxed site layout)

Run on staging (Apache, MariaDB, WordPress, headless Chromium).

| Suite | Result |
|---|---|
| `tests/integration/boxed-layout.php` (new) | 18/18 |
| `tests/e2e/boxed.test.js` (new) | 5/5 |
| Integration: run / appearance / sidebar / social / background / ticker / news-colours / article / homepage-pair | 94/94, 94/94, 47/47, 118/118, 13/13, 30/30, 13/13, 10/10, 30/30 |
| Browser: browser / visual / devices / admin / appearance / background / ticker | 33/33, 2/2, 7/7, 6/6, 11/11, 2/2, 15/15 |
| Browser: social / media / news-colours / homepage-pair / article / sidebar (full fixture) | 5/5, 23/23, 4/4, 10/10, 11/11, 9/9 |
| PHPCS, JS lint | clean |

The browser test measures `body` (the box) and reads the computed `html` and `body` colours and shadow. Default: full width, white. Boxed: 1220px wide and centred at 1440 and 1920px, 24px from the top, outside #EEF0F3, white box, shadow, header and footer inside, no sideways scroll. At 820 and 390px: full width, no gap, white. Settings: width 1300, outside #E2E6EA, gap 40, thin border; edge none with gap 0; box settings without Boxed change nothing. Article page: article, sidebar and related news inside the box, and the sidebar holds still on screen at two scroll positions. homepage-pair needs both the social fixtures and the pair seed.

## Results — 2026-12-12 (1.2.5: bullet headline colours, Facebook image surround)

Run on staging (Apache, MariaDB, WordPress, headless Chromium).

| Suite | Result |
|---|---|
| `tests/integration/news-colours.php` (new) | 13/13 |
| `tests/e2e/news-colours.test.js` (new) | 4/4 (the "points stay dark" test fails on the 1.2.4 code) |
| Integration: run / appearance / sidebar / social / background / ticker / article / homepage-pair | 94/94, 94/94, 47/47, 118/118, 13/13, 30/30, 10/10, 30/30 |
| Browser: browser / visual / devices / admin / appearance / background / ticker | 33/33, 2/2, 7/7, 6/6, 11/11, 2/2, 15/15 |
| Browser: social / media / homepage-pair / article / sidebar (full fixture) | 5/5, 23/23, 10/10, 11/11, 9/9 |
| PHPCS, JS lint | clean |

The browser test reads the computed colours of lead, row and grid headlines, bullet headlines and bullet markers on the homepage: theme default; headline colour #1E4FA3 (headlines blue, points stay #17212B, at 1440 and 390px); points #A51D16 and markers #138808 with and without a headline colour. It also reads the Facebook complete-media box for each surround: blurred copy shown on #26313D (default), white with the copy hidden, plain dark with the copy hidden; the image stays `object-fit: contain`.

## Results — 2026-12-11 (1.2.4: breaking-ticker animations)

Run on staging (Apache, MariaDB, WordPress, headless Chromium).

| Suite | Result |
|---|---|
| `tests/integration/ticker.php` (new) | 30/30 |
| `tests/e2e/ticker.test.js` (new) | 15/15, three runs in a row |
| Integration: run / appearance / sidebar / social / background / article / homepage-pair | 94/94, 94/94, 47/47, 118/118, 13/13, 10/10, 30/30 |
| Browser: browser / visual / devices / admin / appearance / background | 33/33, 2/2, 7/7, 6/6, 11/11, 2/2 |
| Browser: social / media / homepage-pair / article / sidebar (full fixture) | 5/5, 23/23, 10/10, 11/11, 9/9 |
| PHPCS, JS lint | clean |

The ticker test clicks "next" and reads the incoming headline two frames in: from below (default), from above, from either side, half-faded, scaled below 1 (zoom), a 3D matrix (flip), blurred, moving down from above (bounce) or clipped from the right (reveal). After 1.2 s it must be fully visible with no transform, filter or clip left, and the previous headline hidden. Continuous scroll, at 1440 and 390px: one hidden copy per headline (not focusable), duration matching the speed, moves right to left, stays still (within 3px) while hovered, paused by the button or with a headline keyboard-focused, and moves again after resume; no horizontal page scroll. Reduced motion: zoom, reveal and continuous scroll all switch instantly.

Found and fixed while testing: after clicking pause and then resume, the continuous scroll stayed paused because the button kept focus (`:focus-within`). Keyboard focus now pauses it through `:has(:focus-visible)` instead. The sidebar browser test needs the full fixture (`seed-sidebar.php full`, as its header says); with the reported fixture 4 of its 9 tests fail as before.

## Results — 2026-12-11 (1.2.3: white page in browser dark mode)

Run on staging (Apache, MariaDB, WordPress, headless Chromium).

| Suite | Result |
|---|---|
| `tests/integration/background.php` (new) | 13/13 |
| `tests/e2e/background.test.js` (new) | 2/2 (fails 0/2 on the 1.2.2 code) |
| Integration: run / appearance / sidebar / social / article / homepage-pair | 94/94, 94/94, 47/47, 118/118, 10/10, 30/30 |
| Browser: browser / visual / devices / admin / appearance | 33/33, 2/2, 7/7, 6/6, 11/11 |
| Browser: social / media (social seed) / homepage-pair (pair seed) | 5/5, 23/23, 10/10 |
| Browser: article (article seed) | 11/11 |
| PHPCS, JS lint | clean |

The background tests open home, category, article, search and 404 pages at 1440×900 and 390×844 in three modes: browser light mode, browser dark mode, and dark mode with Chromium's Auto Dark Theme forced on (`--blink-settings=forceDarkModeEnabled=true`). In each: `html` and `body` are `rgb(255, 255, 255)`, the computed `color-scheme` is `only light` (also on form fields), the meta tag is present, and the share of white and near-black pixels in a full-page screenshot matches light mode within 2 points.

Measured before the fix (1.2.2) with forced auto-dark: 0–1% white pixels and 52–76% near-black on every page. After: the same as light mode (for example homepage 54% white on desktop, 43% on a phone).

`social` and `media` must run without the pair seed (`seed-pair.php off`); with it the homepage layout they expect changes, and in this run social failed 2 of 5 and media stalled. Both passed once the seed was switched off; the cause is the test setup, not the theme.

## Results — 2026-12-09 (1.2.2: sticky sidebar, related news, Video widget)

| Suite | Result |
|---|---|
| `tests/integration/article.php` | 10/10 |
| `tests/e2e/article.test.js` (with the reported sidebar and with the full fixture) | 11/11, 11/11 |
| `tests/integration/run.php` / `appearance.php` / `social.php` / `sidebar.php` / `homepage-pair.php` | 94/94, 94/94, 118/118, 47/47, 30/30 |
| browser + admin + visual + devices + appearance | 59/59 |
| sidebar + social + media + homepage-pair e2e | 9/9, 5/5, 23/23, 10/10 |
| PHPCS, JS lint | clean |

The article tests cover:

- **Sticky sidebar** for a visitor and a logged-in admin at 1440×700, 900 and 1200. At the post navigation, related news, comments and the end of the article area:
  - a sidebar that fits sits 16px below the toolbar or the top;
  - a taller one leaves no blank column (it covers the screen down to 16px above the bottom, or to the end of the article area);
  - it never covers the footer.
- **Tablet and phone:** the sidebar follows the article and is not sticky.
- **Related news** at 1440, 1199, 820 and 390px: rows evenly filled, full width used, consistent image proportions, no overflow. Layout rule for 0–12 posts; 3, 6 and “two per row” settings; template order (article → related → comments → sidebar → footer).
- Also measured on staging with the sticky-header option:
  - with header and sidebar fitting (1200px), the sidebar sits just below the 171px header;
  - with a 900px screen, it sticks by its bottom.

## Results — 2026-12-09 (1.2.1: homepage Video & Vishesh row)

Runs in this session on the staging site (Apache 2.4 + mod_php, MariaDB, headless Chromium).

| Suite | Result |
|---|---|
| `tests/integration/homepage-pair.php` | 30/30 |
| `tests/e2e/homepage-pair.test.js` | 10/10 |
| `tests/integration/run.php` / `appearance.php` / `social.php` / `sidebar.php` | 94/94, 94/94, 118/118, 47/47 |
| `tests/e2e/sidebar.test.js` (full fixture) | 9/9 |
| browser + admin + visual + devices | 48/48 |
| appearance e2e | 11/11 |
| social + media | 28/28 |
| PHPCS | 0 errors, 0 warnings |

`run.php` is run with the social feeds off: with the seeded YouTube item, its test 09 (WordPress video duration) finds the YouTube card in the Video section instead. 1.2.2: the sidebar Video widget's shuffle was also checked in Chromium on staging: over 12 visits the shuffle widget showed both remaining videos, never the first widget's video, and its play button loaded the player.

The Video & Vishesh tests cover:

- **Pair detection:** only rows holding just Video and Vishesh, in either order, and not rows that are already full or have a full-width video.
- **Layout:** at 1440, 1199 and 820px:
  - headings aligned;
  - equal columns filling the row;
  - content heights within 20% of each other;
  - a 16:9 video frame and a 16:9 Facebook image box across the column.
  At 390px the sections are stacked at full width. No horizontal overflow at any width.
- **Facebook card:**
  - landscape, square, portrait and tall images are shown complete and undistorted;
  - one post only;
  - date and source shown;
  - the “Facebook पर देखें” link points at the post and opens in a new tab;
  - the text-only card has no image and fills the column;
  - without Facebook, the first article is featured.
- **Customizer:** small row, title over the video, configured widths, column proportions, spacing and headline-size variables, the featured card forced outside a pair, and an unchanged three-section row.

## Results — 2026-12-09 (1.2.0: article sidebar)

Runs in this session on the staging site (Apache 2.4 + mod_php, MariaDB, headless Chromium).

| Suite | Result |
|---|---|
| `tests/integration/sidebar.php` | 43/43 |
| `tests/e2e/sidebar.test.js` (full fixture) | 9/9 |
| `tests/integration/run.php` / `appearance.php` / `social.php` | 94/94, 94/94, 118/118 |
| browser + admin + visual + devices | 48/48 |
| appearance e2e | 11/11 |
| social + media | 28/28 |
| PHPCS | 0 errors, 0 warnings |

The sidebar tests cover:

- **Search:** a real WordPress search form (action, `s`), 44px field and button on one line, a focus ring, the Hindi placeholder only when none is set, and submitting to the search results.
- **YouTube:** an embed becomes a 16:9 card with a centred play button and the video's title. There is no iframe before the click, exactly one after, no invented date, and the footer is untouched.
- **Links:** the configured menu URLs, with arrows, and they open.
- **Theme widgets:**
  - Video sources and sanitising.
  - News list: latest without the current article, related in the same category, popular hidden without a counter, related hidden on archives.
  - Social links hidden without profiles.
- **Layout and responsiveness:**
  - The “Show on” field and its class; ads inside the column, undistorted and capped.
  - Desktop: width 320, aligned top, equal spacing and identical heading styles across widget types.
  - Tablet: two columns after the article. Phone: full-width single column with a 16px input.
  - No horizontal overflow.
  - Sticky only while the sidebar fits on screen.
- **Customizer:**
  - All sidebar controls are registered.
  - The accent previews live and is not visible to visitors before Publish.
  - Classic mode and the standard-player option leave WordPress's output untouched.

Comparison image (local build output, not committed): `dist/visual/sidebar-before-after-1440.png` (staging copy of the reported widgets, before and after). It was not compared with the original VSK Awadh screenshot, which was not available in this session.

## Results — 2026-12-09 (1.2.0: appearance & layout customizer)

Runs in this session on the staging site (Apache 2.4 + mod_php, MariaDB, headless Chromium).

| Suite | Result |
|---|---|
| `tests/integration/appearance.php` | 94/94 |
| `tests/e2e/appearance.test.js` | 11/11 |
| `tests/integration/run.php` | 94/94 |
| `tests/integration/social.php` | 118/118 |
| browser + admin + visual + devices | 48/48 |
| social + media | 28/28 |
| PHPCS | 0 errors, 0 warnings |

### What the appearance tests cover

- Integration (AP01–AP14):
  - Nothing printed by default; no admin assets on the front end.
  - 17 panels; every one of the stored keys generates balanced, tag-free CSS.
  - Sanitising: unknown keys, CSS injection, clamped sizes, unknown choices, external images, non-font files.
  - Device buckets (desktop, tablet, phone); output order and cache.
  - Custom CSS sanitising; card author, lazy loading, hide-on-scroll; homepage section fields.
  - Warnings (contrast, tiny text) and contrast maths.
  - Import validation, backup limit and restore, presets, video frame modes.
- Browser:
  - The 17 panels in the Customizer without JavaScript errors.
  - A colour previews live and reaches visitors only after Publish.
  - A phone size previews on the phone device only.
  - Low contrast warns but keeps the chosen colour.
  - A preset asks before replacing custom values; a section reset returns to the original design.
  - An existing News Portal setting edited in the Customizer keeps the other settings.
  - The dashboard; export, import with cancel and confirm, and restoring a backup; requests without a valid nonce are refused.
  - No horizontal overflow with every size at its maximum and every option changed, at 390, 820 and 1440 px.

### Backward compatibility and performance

- Before the sidebar redesign (session 5): with nothing customized, the HTML of the home, article, category and search pages is identical to 1.1.1 after normalising `ver=` query strings and the new `anp-hs-*` section classes. 1.1.1 was served from a worktree of the `v1.1.1` tag.
- Fresh site upgraded from the 1.1.1 ZIP to the 1.2.0 ZIP: the theme is active at 1.2.0, the HTML is unchanged, there are no PHP errors, the 17 panels are present and saved values produce CSS.
- Median page generation (home): 127 ms (1.1.1), 121 ms (1.2.0 default), 130 ms (1.2.0 with 9 settings; 1.2 KB of CSS).

## Results — 2026-12-09 (1.1.1: media cropping fix)

Runs in this session on the same staging site (Apache 2.4 + mod_php, MariaDB, headless Chromium).

| Suite | Feeds off | Feeds on |
|---|---|---|
| Media (`media.test.js`, new) | — | **23 / 23** |
| Same media test against the previous CSS and templates | — | 0 / 23 (it detects the cropping) |
| Integration `run.php` / `social.php` | **94 / 94**, **118 / 118** | — |
| Browser / admin / visual / devices | **33 / 6 / 2 / 7** | **33 / — / 2 / 7** |
| Social E2E | — | **5 / 5** |
| PHPCS, JS syntax | 0 errors, 0 warnings / pass | — |

`media.test.js` runs at desktop (1199px), tablet (820px) and mobile (390px). For each viewport it checks:

- **YouTube player:**
  - The player is 16:9 and nothing is hidden at the sides.
  - Only the 45px letterbox bars of the 480×360 thumbnail are hidden.
  - All four green corners of the frame are visible in a real screenshot.
  - The inline iframe fills the 16:9 player.
- **YouTube Shorts:** the whole vertical frame is visible.
- **Facebook images:** landscape, square and portrait (plus 9:16 and 10:3 on desktop):
  - `contain`, original proportions, nothing hidden;
  - all four corners visible in the screenshot;
  - aligned with the post thumbnails, with no overlap with the text.
- **Text-only Facebook post:** a branded tile is shown.
- **Editorial thumbnails:** they keep `cover`, and gallery tiles are about 16:9.
- **Overflow:** no horizontal overflow.

Crop measured before → after (share of the image hidden):

| Component | Desktop | Mobile |
|---|---|---|
| YouTube thumbnail | 50% (frame top and bottom cut) → 25% (only the black bars) | 33% → 25% (bars only) |
| Facebook landscape / square / 4:5 / 9:16 | 15 / 56 / 64 / 75% → 0% | 24% / – / – / – → 0% |
| Facebook 10:3 | 32% at the sides → 0% | — |
| Gallery tile | 10–12% at the sides → 0–2% (tablet: 38% → 0–2%) | 20% → 0–2% |
| Image banner in the grid (6:1 test image) | 74% at the sides → 0% | 1% → 0% |

## Results — 2026-12-09 (v1.1.0 release candidate)

All results below come from runs in this session, on the staging site (WordPress 7.2, MariaDB, Apache 2.4 + mod_php, PHP 8.3, headless Chromium).

| Suite | Feeds off (1.0.0 behaviour) | Feeds on (seeded from fixtures) |
|---|---|---|
| PHP lint, JS syntax | pass | — |
| PHPCS WordPress-Extra + PHPCompatibilityWP | **0 errors, 0 warnings** | — |
| Integration 1.0.0 (`run.php`) | **94 / 94** | — |
| Social integration (`social.php`) | **118 / 118** (sets up and resets its own state) | — |
| Browser (`browser.test.js`) | **33 / 33** | **33 / 33** |
| Admin E2E (`admin.test.js`) | **6 / 6** | — |
| Visual reference (`visual.test.js`) | **2 / 2** | **2 / 2** |
| Device emulation (`devices.test.js`) | **7 / 7** | **7 / 7** |
| Social E2E (`social.test.js`) | — | **5 / 5** |
| Upgrade 1.0.0 → 1.1.0 from the ZIP on a separate fresh site | pass (homepage 200, no PHP warnings, no cron while feeds are off) | — |
| Credentials in `debug.log` after all runs | none | — |

### What the social tests cover

YouTube and Facebook responses are **recorded fixtures** (`tests/fixtures/social/`) served through `pre_http_request`. They are mocks, not live calls.

**YouTube**
- 14 channel URL forms.
- Handle resolution through the channel page.
- Newest-video selection with out-of-order entries, the Shorts option, future-dated entries, and an invalid ID.
- Homepage card in the grid and in full-width mode; inline playback (desktop and mobile).
- A new upload replaces the card, and `advercio_np_social_updated` fires.
- Failures: malformed XML, an XXE attempt, an HTML page instead of the feed, 404, network error and 503. In each case the previous video is kept and a retry is scheduled.
- Explicit Channel ID overrides the URL.
- Fallback age.
- No HTTP request during page views.
- Cron schedule, lock, and switching off.

**Facebook**
- Missing token.
- Valid sync: endpoint, requested fields and `appsecret_proof`.
- Unpublished, pinned-older and unsafe-permalink posts are skipped.
- Image, text, link and video types.
- Card comes first with the configured item count kept; same card geometry as post cards; no overflow on mobile.
- A new post replaces the card.
- Errors: expired token, invalid token, permission, rate limit, not found, 500 and non-JSON. Each maps to a clear message, with no early retry for token and permission errors.
- Test connection.

**Security**
- No token in:
  - the settings option or the autoload column;
  - state, log or admin HTML;
  - the homepage or REST responses;
  - `debug.log`.
- Sanitising rejects bad URLs, IDs and tokens.
- `show_in_rest` is false.
- A POST without a nonce or capability is refused (403).
- `wp-config.php` constants take precedence over stored secrets.
- Switching theme removes the cron events.
- No WordPress posts are created.

### Live checks (real network, this session)

| Check | Result |
|---|---|
| YouTube `@GoogleDevelopers` → channel ID through the channel page | ✅ resolved to `UC_x5XG1OV2P6uZZ5FSM9Ttw` |
| YouTube feed `feeds/videos.xml` from this cloud environment | ❌ HTTP 503 (Google's error page), so the parser has **not** been exercised against a live feed. The theme reports it as "YouTube returned a web page instead of the channel feed" and keeps the previous video. On a normal web host the feed is usually reachable; confirm with **Test connection**. |
| Facebook Graph API with a deliberately invalid token | ✅ real error 190 mapped to *Token not valid* and shown redacted |
| Facebook with a real Page token | ⚠️ **not tested**: no Page or token was available |

## Results — 2026-12-09 (v1.0.0)

| Suite | Result |
|---|---|
| PHP lint (all files) | pass |
| PHPCS WordPress-Extra + PHPCompatibilityWP | **0 errors, 0 warnings** |
| JS syntax | pass |
| Integration (`run.php`) | **94 / 94 pass** |
| Browser (`browser.test.js`) | **33 / 33 pass** |
| Admin E2E (`admin.test.js`) | **6 / 6 pass** |
| Visual reference (`visual.test.js`) | **2 / 2 pass** (desktop 21 geometry checks, mobile 12) |
| Device emulation (`devices.test.js`) | **7 / 7 pass** |
| Same suites on Apache + mod_php, Nginx + PHP-FPM, and behind a full-page cache | pass |
| ZIP install + activate on a fresh WordPress 7.2 site | pass |
| PHP notices/warnings in `debug.log` during all suites | none from the theme |

(v0.1.0: integration 76/76, browser 32/32, admin 6/6.)

### Staging verification checklist (spec §17)

| # | Check | Status | Evidence |
|---|---|---|---|
| 1 | Theme installs and activates | ✅ | ZIP install on fresh site; integration 01 |
| 2 | Homepage renders | ✅ | integration 02 (13 regions); integration REF (wordmark, menu icons, grid widths, dividers, campaign box, Panchang only when entered, logo replaces wordmark) |
| 3 | New posts appear in correct sections | ✅ | integration 03 |
| 4 | Featured selection updates slider | ✅ | integration 04 (flag+priority, manual order); admin E2E |
| 5 | Featured image change updates card | ✅ | integration 05 |
| 6 | Headline edits update homepage | ✅ | integration 06 |
| 7 | Category changes update sections | ✅ | integration 07 |
| 8 | Unpublished posts disappear | ✅ | integration 08 (draft, private, password-protected) |
| 9 | Video content works | ✅ | integration 09; browser (iframe injected) — YouTube playback itself not verifiable offline |
| 10 | Section ordering updates | ✅ | integration 10; admin E2E |
| 11 | Empty categories don't break layout | ✅ | integration 11 |
| 12 | Mobile navigation works | ✅ | integration 12; browser (drawer, catbar, bottom nav) |
| 13 | Article templates work | ✅ | integration 13 |
| 14 | Archive pages work | ✅ | integration 14 (category/tag/author/date/search/page/404/pagination) |
| 15 | Advertisement settings work | ✅ | integration 15 |
| 16 | Cache invalidation works | ✅ | integration 16 |

### Content variations covered by fixtures
Long Hindi headlines, long English headlines, mixed Hindi–English, posts with no featured image (every 11th), image ratios 16:9 / 3:2 / 2:3 portrait / 1:1 / 10:3 panorama, an empty category, 63 posts, missing optional plugins (none installed), multiple ad placements.

## Not yet tested

- **v1.1.0:**
  - A real Facebook Page token and Page.
  - A live YouTube feed fetch: blocked from the test environment; handle resolution was verified live.
  - Meta App Review and Live-mode behaviour.
  - The token-expiry path with a genuinely expired token: only a recorded error fixture was used.

- Pixel-level image diffing against the references: not meaningful because all photos and text are dynamic. Geometry is tested automatically and the appearance was reviewed side by side (see DEVELOPMENT_STATUS.md for measurements and deliberate differences). No pixel-perfect claim is made.
- Real production hosting and specific page-cache plugins (WP Rocket, LiteSpeed Cache). Apache, Nginx, MariaDB and a generic full-page cache are covered above.
- Real browsers other than headless Chromium (Firefox, Safari/iOS, Samsung Internet), physical phones, and real Android/Windows font rendering. Device profiles are emulated in Chromium; see above.
- With Yoast / Rank Math / Post Views Counter / Advercio plugins installed (integration code paths are guarded but unexercised).
- Classic editor plugin; multisite; RTL.
- Core Web Vitals from real users on production hosting. Local Lighthouse figures are above.
