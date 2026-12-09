# Development Status

_Last updated: 2026-12-09 — session 2 (release 1.0.0)_

## Current phase

**All 12 phases complete for release 1.0.0.** The visual implementation was built against the two design references (now committed in `design-references/`) and checked with automated geometry tests plus side-by-side screenshot review. Remaining open items are verification on the production stack, listed under *Not yet verified*.

## Reference measurements

Measured from `design-references/desktop-homepage.webp` (1199 × 1312, treated as a 1199px-wide viewport) and `design-references/mobile-homepage.webp` (phone mock-up; screen area x 131–894 = 763px ≈ 390 CSS px, scale ≈ 1.96). “Staging” is the seeded site at the same width, measured by `tests/e2e/visual.test.js`.

### Desktop (1199px)

| Region | Reference | Staging | Test tolerance |
|---|---|---|---|
| Top bar height | 32 | 33 | ±3 |
| Masthead height | 96 | 96 | ±4 |
| Nav top / height | 128 / 42 | 129 / 42 | ±4 / ±3 |
| Ticker top / height | 184 / 38 | 185 / 38 | ±6 / ±3 |
| Content left edge | 38 | 40 | ±4 |
| Featured slider | 695 × 370 | 693 × 369 | ±8 |
| Supporting column width | 410 | 409 | ±8 |
| Shortcut tile | 135 × 80 | 133 × 80 | ±6 |
| Category block width / row top | 258 / 720 | 259 / 720 | ±6 / ±12 |
| Category lead image ratio | 2.48 : 1 | 2.49 : 1 | ±0.03 |
| Video / special / campaign widths | 400 / 350 / 308 | 403 / 355 / 307 | ±10 |
| Search button | 40 circle | 40 circle | ±2 |

Other measured details implemented: white top bar with “|” separators and brand-coloured social icons; wordmark 46/27px with 2px divider; title 34px deep red; tagline 17px navy; home icon box 64px saffron; nav items 17px bold, spread across the bar; ticker label 18px on a red arrow; slide title ≈31px over two lines, excerpt three lines; side titles 18px; shortcut icons 32px solid saffron on #FCEFE4; section titles 21px red with saffron icon; 7px saffron bullet squares; video card ≈ 8 : 3 with centred ringed play button and duration; peach campaign box with light saffron border; compact navy footer row.

### Mobile (≈390px)

| Region | Reference | Staging | Test tolerance |
|---|---|---|---|
| Header height | ≈57 | 60 | ±6 |
| Hamburger position | right of search | right of search | — |
| Featured slide ratio / side margin | 2.08 : 1 / 5 | 2.09 : 1 / 6 | ±0.12 / ±3 |
| Shortcut tiles | 6 in one row, ≈62 × 50 | 6, 60 × 52 | ±6 |
| Row thumbnail | ≈154 wide, 2.5 : 1 | 155 × 62 | ±8 / ±0.15 |
| Bottom nav | 5 items, pinned | 5 items, pinned | ±1 |

Side-by-side sheets: run `tests/e2e/visual.test.js`, then `python3 tests/visual/compare.py` → `dist/visual/compare-desktop.png`, `compare-mobile.png`.

## Deliberate differences from the references

| Difference | Reason |
|---|---|
| Photos, headlines, dates, view counts, Panchang line and campaign wording differ | All content is dynamic; the staging site uses `[TEST]` fixtures. The theme never ships or invents content. |
| Ticker has a small pause button the reference lacks | WCAG 2.2.2 (auto-updating content must be pausable). Shown at low emphasis. |
| Mobile category bar has no dropdown chevrons | Sub-menus cannot open from a horizontally scrolling strip without clipping; sub-categories are in the drawer. |
| Supporting stories hidden on mobile | The mobile reference goes from the slider straight to the shortcuts. |
| “उत्तर प्रदेश” shortcut uses a generic state-map glyph, not the UP outline; the skyline is an original silhouette | No official artwork supplied; both are replaceable (icon setting / *Custom skyline image*). |
| Wordmark uses system heavy fonts (Arial Black / Segoe UI Black, falling back to Noto) | No logo font supplied; upload the real logo under *Site Identity* to replace it. |
| Mobile ticker is 30px tall (reference ≈24) | Readable text size and touch target. |

## Completed (verified)

| Area | Status |
|---|---|
| Foundation, metadata, `theme.json`, text domain, docs | ✅ |
| Header (top bar, wordmark/logo, title, tagline, skyline, search, header ad), reference-matched | ✅ tested |
| Navigation (home icon box, menu icon/highlight/end classes, dropdowns, keyboard, active states), mobile category bar, drawer | ✅ tested |
| Breaking ticker | ✅ tested |
| Featured slider + supporting stories | ✅ tested |
| Category shortcuts | ✅ tested |
| Category blocks (5 layouts incl. lead-bullets, 7 widths on a 24-column grid, column dividers) | ✅ tested |
| Video / special / campaign box in the grid or full width; gallery | ✅ tested |
| Single, page, archives, search, 404, comments | ✅ tested |
| Mobile composition and bottom nav | ✅ tested |
| Admin dashboard (12 tabs), per-post meta box | ✅ tested |
| Ads (8 slots) | ✅ tested |
| Query engine, caching, invalidation, de-duplication | ✅ tested |
| Advercio Visual Builder / Story Studio / SEO contracts | ✅ implemented & documented / untested with real plugins |
| PHPCS WordPress-Extra + PHPCompatibilityWP | ✅ 0 / 0 |
| Packaging, fresh-site install | ✅ |

## Test results (1.0.0)

Integration 94/94 · browser 32/32 · admin 6/6 · visual 2/2 · PHPCS 0 errors / 0 warnings · ZIP install on a fresh WordPress 7.2 site · no theme notices in `debug.log`. The same suites also pass on MariaDB 10.11 under both `php -S` and Nginx with PHP-FPM 8.3. Lighthouse, local: homepage performance 95 (mobile) and 100 (desktop), accessibility 96, best practices 100, SEO 92. The open audits are explained in TESTING.md. Details in TESTING.md.

## Not yet verified (known limitations)

- Apache and real production hosting, and page-cache plugins. Nginx + PHP-FPM + MariaDB 10.11 is verified locally.
- Real browsers other than headless Chromium; real iOS/Android devices and font rendering.
- Yoast / Rank Math / Post Views Counter / Advercio plugins installed (code paths guarded, not exercised). Downloading them from wordpress.org was not permitted in this session.
- Core Web Vitals on real hosting. White-on-saffron text in the reference colour is 3.03:1, below WCAG AA for small text; it was kept to match the reference and is configurable.
- Ad `device` targeting hides via CSS; scripts for the hidden device still load (cache-compatible trade-off).
- Mobile “Updates” tab falls back to `/?s=` when no Posts page is set.
- `screenshot.png` shows the staging fixtures (test images).

## Session log

**Session 1 (2026-12-09):** Repository empty, references missing → reported. Built staging (WordPress 7.2, SQLite, WP-CLI), the full theme, seeder and test suites. Bugs found and fixed via tests: cache flush skipped after the first change in a process; featured module hid unrendered supporting posts; admin tabs ignored hash changes; mobile special-card overflow; gallery holes.

**Session 2 (2026-12-09):** References supplied and committed. Measured both; rebuilt header, nav, ticker, featured, shortcuts, category blocks, the video/special/campaign row, footer and mobile composition to the measurements; added the wordmark, solid/brand icon set, menu icon classes, 24-column grid with new widths and dividers, lead-bullets layout and campaign text box. Added visual geometry tests and comparison sheets; updated the seeder and integration tests. Fixed during testing: tablet dropdowns overflowing the viewport (right-edge items now open leftwards); dangling views separator in the wrapped mobile byline; seeder rewrite flush on fresh installs. Released 1.0.0.
