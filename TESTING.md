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

### Hindi translation (hi_IN)

`languages/hi_IN.po` and `hi_IN.mo` are compiled with `msgfmt --check` (365 entries, 327 translated). The untranslated entries are strings that are already Hindi in the source, plus brand names and URLs. Integration tests `I18N …` check that the `.mo` loads and that plain, plural and context strings translate. The admin screen was also checked in a browser with the site language set to हिन्दी: tabs, labels, help text and the save button all showed in Hindi. A WordPress core Hindi language pack must be installed (Settings → General → Site Language). Without it WordPress will not accept `hi_IN` as the site language.
### Lighthouse 12 (headless Chromium, local `php -S`, MariaDB site)

| Page | Form factor | Performance | Accessibility | Best practices | SEO |
|---|---|---|---|---|---|
| Homepage | mobile | 95 | 96 | 100 | 92 |
| Homepage | desktop | 100 | 96 | 100 | 92 |
| Single post | mobile | 91 | 97 | 96 | 92 |
| Single post | desktop | 100 | 93 | 96 | 92 |

The audits that still fail:
- **SEO, meta description:** the theme deliberately emits none and leaves it to an SEO plugin (see ARCHITECTURE.md).
- **Best practices, console errors:** Gravatar avatars cannot load because the sandbox has no outbound network. This is not a theme fault.
- **Accessibility, contrast:** white text on the reference saffron `#ED7015` (the highlighted “वीडियो” menu item, the campaign button, the newsletter button) is 3.03:1. The logo wordmark “Awadh” is also flagged; logos are exempt from WCAG. These are kept to match the reference. A darker accent colour can be set under Appearance → News Portal → Design Tokens.

The local server has no compression or HTTP caching, so the performance figures are indicative only.

Fixed after the first Lighthouse run:
- Small saffron text on light backgrounds (campaign tagline, previous/next post label, active mobile tab label) now uses `--anp-saffron-text`, the accent darkened 28% (5.4:1 on white).
- Slider dots and sub-menu toggles are now at least 24×24px (WCAG 2.5.8), so Lighthouse no longer flags target size. The visible dot size is unchanged.

The homepage figures above are from after these fixes. The single-post figures are from the first run.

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

# Static analysis
phpcs            # uses phpcs.xml.dist

# Package
bin/package.sh
```

Admin tests use `admin` / `admin` (override with `ANP_ADMIN_USER` / `ANP_ADMIN_PASS`). **Never run the seeder or tests against production** — they create and delete content.

## Results — 2026-12-09 (v1.0.0)

| Suite | Result |
|---|---|
| PHP lint (all files) | pass |
| PHPCS WordPress-Extra + PHPCompatibilityWP | **0 errors, 0 warnings** |
| JS syntax | pass |
| Integration (`run.php`) | **94 / 94 pass** |
| Browser (`browser.test.js`) | **32 / 32 pass** |
| Admin E2E (`admin.test.js`) | **6 / 6 pass** |
| Visual reference (`visual.test.js`) | **2 / 2 pass** (desktop 21 geometry checks, mobile 12) |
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

- Pixel-level image diffing against the references: not meaningful because all photos and text are dynamic. Geometry is tested automatically and the appearance was reviewed side by side (see DEVELOPMENT_STATUS.md for measurements and deliberate differences). No pixel-perfect claim is made.
- Apache/Nginx and real hosting with page caching (WP Rocket, LiteSpeed etc.). MariaDB itself is covered; see above.
- Real browsers other than headless Chromium (Firefox, Safari/iOS, Samsung Internet); real Android/Windows font rendering.
- With Yoast / Rank Math / Post Views Counter / Advercio plugins installed (integration code paths are guarded but unexercised).
- Classic editor plugin; multisite; RTL.
- Core Web Vitals from real users on production hosting. Local Lighthouse figures are above.
