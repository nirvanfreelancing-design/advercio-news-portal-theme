# Development Status

_Last updated: 2026-12-12 — session 8 (1.2.6: boxed site layout)_

## Current phase

**1.2.6 release candidate: boxed site layout.** 1.2.0 to 1.2.5 are tagged and published.

- **Boxed site layout (1.2.6):** the owner sent a screenshot of a site in a centred white box on a light grey page and asked for the same. New Customizer option Global Layout → Site layout (boxed) → Site layout on computers → Boxed, with box width (default 1220px), colour outside the box (#EEF0F3), space above and below (24px) and box edge (soft shadow, thin border, none). Computers only (1024px and wider); tablets and phones stay full width. The default stays full width until Boxed is chosen.
  - **Files changed:** `inc/appearance-schema.php` (new section and five settings), new `tests/integration/boxed-layout.php`, `tests/e2e/boxed.test.js`, version 1.2.6 (`style.css`, `functions.php`, `package.json`, `readme.txt`), `CHANGELOG.md`, `README.md`, `ARCHITECTURE.md`, `TESTING.md`, POT and hi_IN files, this file. No template, CSS file or JavaScript change.
  - **Verified on staging (headless Chromium):** box position, width, colours and shadow at 1440 and 1920px; full width at 820 and 390px; no sideways scroll; each box setting; article page with the sidebar still sticking inside the box. New tests 18/18 and 5/5; all earlier suites pass (TESTING.md).

- **Bullet headline colour (1.2.5):** the owner set a blue Headline colour and the points under each lead story turned blue too, because the setting targeted every `.anp-card__title`. The headline colour now leaves bullet headlines on their own colour (theme text colour by default); new settings colour the points and their markers separately.
- **Facebook image surround (1.2.5):** in the owner's screenshot, a portrait Facebook graphic in Vishesh sat between blurred grey panels (the theme's blurred copy of the image). New Vishesh setting “Space around Facebook images”: white or plain dark. The default is unchanged until chosen.
  - **Files changed:** `inc/appearance-schema.php` (headline colour rule, three new settings, contrast pair), new `tests/integration/news-colours.php`, `tests/e2e/news-colours.test.js`, `tests/seed/seed-appearance.php`, version 1.2.5 (`style.css`, `functions.php`, `package.json`, `readme.txt`), `CHANGELOG.md`, `README.md`, `ARCHITECTURE.md`, `TESTING.md`, POT, this file. No template, CSS file or JavaScript change.
  - **Verified on staging (headless Chromium):** computed colours of headlines, points and markers in each combination at 1440 and 390px; the three Facebook surrounds with a portrait test image. New tests 13/13 and 4/4; all earlier suites pass (TESTING.md).

- **Ticker animations (1.2.4):** Customizer → Breaking News → Motion & controls → Animation gains zoom in, flip, blur into focus, drop in with a bounce, reveal from the left, and continuous scroll (with a speed setting); a new Label effect adds a blinking "live" dot or a pulse. The theme default (slide up) is unchanged until a choice is made.
  - **Files changed:** `inc/appearance-schema.php` (choices, CSS, speed and label-effect settings), `assets/css/main.css` (label dot, keyframes, continuous-scroll layout), `assets/js/home.js` (continuous-scroll set-up; leaving state now lasts the whole transition), new `tests/integration/ticker.php`, `tests/e2e/ticker.test.js`, `tests/seed/seed-ticker.php`, version 1.2.4 (`style.css`, `functions.php`, `package.json`, `readme.txt`), `CHANGELOG.md`, `README.md`, `ARCHITECTURE.md`, `TESTING.md`, POT, this file.
  - **Verified on staging (headless Chromium):** each animation sampled mid-transition and settled; continuous scroll at 1440 and 390px (moves, loops, pauses on hover, pause button and keyboard focus, resumes, copies hidden from keyboards and screen readers, no page overflow); label effects; reduced motion. 30/30 and 15/15 (three runs); all earlier suites pass (TESTING.md).

- **White background fix (1.2.3):**
  - **Found:** `body` was already white and no theme CSS or JS reacts to dark mode (no `prefers-color-scheme` rule anywhere; `theme.json` sets no colours). But the theme declared no colour scheme (computed `color-scheme: normal`, no meta tag) and `html` was transparent, so browsers with an automatic dark mode for websites inverted the whole site. Reproduced in Chromium with Auto Dark Theme forced on: the white page became `18,18,18` on home, category, article, search, author and 404 pages, desktop and phone.
  - **Tested what opts out** on a plain page in Chromium with forced dark: no declaration → dark; `color-scheme: light` → still dark; `only light` (meta tag, CSS on `:root`, or both) → white.
  - **Fix:** `<meta name="color-scheme" content="only light">` and `:root { color-scheme: only light }`; `html` and `body` paint `--anp-page-bg` (`#FFFFFF`). The three Customizer page-background colours now set that variable, so `html` and `body` stay in step. No `!important`, no layout or component change.
  - **Kept on purpose:** `.anp-main` stays transparent so the Customizer's background image and gradient still work. Navy menu and footer, saffron accents, peach shortcut tiles, the light-grey ticker, image placeholders, quote and author-box tints, and the optional "light grey band" homepage section (an editor's choice per section) are unchanged. The existing text colours (`#17212B` text, `#68717D` metadata, darkened saffron for small text) already meet WCAG AA on white and were not changed.
  - **Files changed:** `header.php`, `assets/css/main.css`, `inc/appearance-schema.php`, `tests/integration/appearance.php` (AP05 now expects the variable), new `tests/integration/background.php` and `tests/e2e/background.test.js`, version 1.2.3 (`style.css`, `functions.php`, `package.json`, `readme.txt`), `CHANGELOG.md`, `README.md`, `ARCHITECTURE.md`, `TESTING.md`, this file.
  - **Verified on staging (headless Chromium):** home, category, article, search, author and 404 at 1440×900 and 390×844, in light mode, dark mode and dark mode with forced Auto Dark Theme: `html` and `body` white, `color-scheme: only light` (also on form fields), white/near-black pixel share equal to light mode within 2 points. Before the fix, forced dark gave 0–1% white pixels; after, the same as light mode (homepage 54% desktop, 43% phone). New tests 13/13 and 2/2; the browser test fails 0/2 on the 1.2.2 code. All earlier suites pass (see TESTING.md).

- New modules: `inc/appearance-schema.php` (panels, settings, presets), `inc/appearance.php` (values, sanitising, CSS generation and cache, markup hooks, warnings), `inc/appearance-customizer.php` (+ three control/setting classes) and `inc/appearance-admin.php` (Advercio Theme menu, dashboard, presets, backups, import/export).
- Small template edits: section subtitle and icon filter, card author, keyed homepage sections, menu icon text, lazy-loading helper, video overlay.
- Default output is unchanged from 1.1.1 except for the redesigned sidebar (session 6), which “Classic” turns off. An upgrade from the 1.1.1 ZIP to the 1.2.0 ZIP on a fresh site was tested.
- **Article sidebar (session 6):** the sidebar was plain WordPress widget output styled by six CSS rules. It now has one editorial widget design (`assets/css/sidebar.css`) for core widgets, blocks, ads and three new theme widgets (Video, News list, Social links). YouTube embeds show as the theme's video card, search gets a Hindi placeholder, and link lists get arrows. Sticky applies only while the sidebar fits on screen, and tablets and phones stack it after the article. Customizer → Sidebar has the new controls, and “Classic” keeps the v1.1.1 look. New module `inc/sidebar.php`.
- **Homepage Video & Vishesh row (session 7, 1.2.1):** when the two share a row on their own, they now fill it as two balanced columns. Vishesh shows the latest Facebook post as a featured card: the complete image, headline, date, source and a “Facebook पर देखें” link. Text-only posts get a text card, and without Facebook the first article takes that place. The paired video keeps its 16:9 thumbnail and shows its title below. Rows with a third section are unchanged. Customizer → News Sections → Video & Vishesh row has the new controls.
- **Article page (1.2.2):**
  - Sticky sidebar: the sidebar stays in view to the end of the article area. A tall one sticks by its bottom; it never covers the footer.
  - Related news: a balanced grid without lone cards (columns follow the number of posts).
  - New Customizer settings: related count and layout, and the sticky gap.
- **Sidebar Video widget (1.2.2):** several Video widgets never show the same video, and “Which video → Shuffle” picks a random recent video in the browser on each visit.
- The version is 1.2.2 and its ZIP is built locally. The v1.2.2 tag and GitHub release follow after the pull request is merged.

### 1.1.1

**1.1.1 release candidate: media cropping fix.** Homepage media now uses two deliberate modes:

- **Complete media:** the Video player, the Facebook card in Vishesh and image campaign banners show the whole image or video frame.
- **Editorial thumbnail:** the featured, category, supporting, Vishesh post and gallery cards keep a designed crop. Gallery tiles now follow 16:9.

Causes found:

- `.anp-block--video .anp-player { aspect-ratio: 8 / 3 }` (mobile 2 / 1), together with the global `.anp-img { object-fit: cover }`.
- The Vishesh row thumbnails at 9:4 (mobile 5:2) were also used for Facebook images.
- Fixed 170px gallery rows.
- `object-fit: cover` on grid campaign images.

Files changed:

- CSS: `assets/css/main.css`, `assets/css/home.css`.
- Templates: `template-parts/cards/card-social-video.php`, `card-social-post.php`, `card-video.php`.
- Tests: `tests/e2e/media.test.js` (new), `tests/e2e/social.test.js`, `tests/seed/mu-anp-test-social-images.php`, `tests/fixtures/social/media/`.
- Docs.

The version is now 1.1.1, and the ZIP is built and tested locally. Publishing the GitHub release is left to the owner.

### 1.1.0

**1.1.0 release candidate: automatic YouTube RSS and Facebook Graph API feeds.**

- Implemented on the existing architecture: four new `inc/social-*.php` modules, two card templates, and small edits to `section-video.php` and `section-special.php`.
- All 1.0.0 suites still pass with the feeds off and on.
- Waiting for: a real Facebook Page token, and a live YouTube feed check from the production host (see *Not yet verified*).

### 1.0.0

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
| Video card is 16:9 (reference ≈ 8:3, 400×150) on desktop and mobile; the video/special/campaign row is about 75px taller on desktop | The 8:3 box cut half of every YouTube thumbnail. The full video frame now takes priority (media cropping fix). |
| Facebook card thumbnail in Vishesh is 16:9 (post thumbnails stay 9:4 / 5:2) | Room for the complete image; it has the same width and column as the post thumbnails. |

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

## Test results (1.1.0)

Feeds off:

- integration 94/94, social integration 118/118;
- browser 33/33, admin 6/6, visual 2/2, devices 7/7.

Feeds on (fixtures):

- browser 33/33, visual 2/2, devices 7/7, social E2E 5/5.

Also: PHPCS 0 / 0, and the ZIP upgrade 1.0.0 → 1.1.0 on a fresh site. Mocked versus live checks are listed in TESTING.md.

## Test results (1.0.0)

Integration 94/94 · browser 33/33 · admin 6/6 · visual 2/2 · devices 7/7 · PHPCS 0 errors / 0 warnings · ZIP install on a fresh WordPress 7.2 site · no theme notices in `debug.log`. The same suites also pass on MariaDB 10.11 under `php -S`, Nginx with PHP-FPM 8.3, Apache 2.4 with mod_php, and behind a full-page cache. Lighthouse, local: homepage performance 90–95 (mobile) and 99–100 (desktop), accessibility 100, best practices 100, SEO 92. The open audits are explained in TESTING.md. Details in TESTING.md.

## Not yet verified (known limitations)

**1.2.6:**

- Not checked on the live site, in Safari or Firefox, or with the WordPress admin bar on a real visit (the admin bar sits above the box; checked only in code).
- The screenshot was used as a reference for the idea only; the result was not compared pixel by pixel with it.
- A Customizer background image or gradient on the page now fills the box, not the whole window, in boxed mode.

**1.2.5:**

- Not checked on the live site. Its saved Headline colour stays as it is; after updating, the points return to the dark text colour, and “News list points” can give them another colour.
- The white surround applies to every complete-media Facebook image (Vishesh card and the featured Video & Vishesh card), not to the Video player, which keeps its black background.

**1.2.4:**

- Tested only in headless Chromium on staging, not on the live site, real phones, Safari or Firefox. `:has()` (keyboard-focus pause in continuous scroll) needs Safari 15.4, Chrome 105 or Firefox 121; older browsers still pause on hover and with the pause button.
- Continuous scroll speed is fixed per second, so a long list of headlines takes longer to go round; screen readers read the headlines as a list, not as they scroll.

**1.2.3:**

- Tested only in Chromium (headless). Not tested on real phones, in Samsung Internet, Opera, Firefox or Safari, or on the live site. Firefox and Safari have no automatic dark mode for websites; the others are documented to honour "only light", but this was not checked.
- In Chromium, the opt-out works when the browser also reports dark mode to the page, which is how Chrome's dark theme for sites works. With forced dark and a *light* preference (a combination only test flags produce), Chromium still darkened the page.
- Dark-mode browser extensions (such as Dark Reader) rewrite page colours themselves and are not affected.

**1.2.2:**

- Sticky sidebar and related news: reproduced on staging with a long [TEST] article (`tests/seed/seed-article.php`) and checked against the owner's two screenshots by description, not pixel-for-pixel. The live site's own sidebar height and header settings were not measured; the offsets are computed in the browser, so they adapt.
- With a sticky header taller than about a fifth of the screen, a tall sidebar's top part sits behind the header while it sticks by its bottom (the same as having scrolled past it).

**1.2.1:**

- Video & Vishesh row: the reported screenshot was not available in the session. The layout was reproduced on staging (banner off, Vishesh showing one post) and compared before and after there, at 1440, 1199, 820 and 390px. The live site's homepage section settings were not inspected.

**1.2.0:**

- The VSK Awadh sidebar screenshot was not available in the development session. The defects were reproduced on staging from its description (search, YouTube video and important-links widgets as on the live site) and checked there, not against the screenshot itself.
- The live site's actual widget configuration (block or classic widgets, plugin widgets) was not inspected. Plugin widgets get the shared card, heading and list styles; their own inner markup is not restyled.
- Live preview is tested in Chromium only. The tablet preview is an 820px-wide frame, not a device.
- New admin and Customizer strings are English in `hi_IN` (937 untranslated in total; all new strings are admin and Customizer labels). The new visitor-facing string (“opens in a new tab”, for screen readers) is translated.
- Uploaded fonts are not checked for glyph coverage of Hindi text; the Hindi stack is kept as a fallback.
- Custom CSS is sanitised for known script vectors but can still break the layout; only users with `edit_css` can save it.

**1.1.0:**

- Facebook with a real Page token and Page; Meta App Review and Live mode.
- A live YouTube feed. From this cloud environment YouTube answered 503; channel-handle resolution worked live.
- New admin and error strings of the Social Media Feeds screen are English in `hi_IN` (172 untranslated). Front-end strings are Hindi or brand names.
- WP-Cron depends on visits: use a system cron in production (README).

**1.0.0:**


- Real production hosting and specific page-cache plugins (WP Rocket, LiteSpeed Cache). Apache, Nginx, MariaDB and a generic full-page cache are verified locally.
- Safari (WebKit), Firefox and physical phones. Seven phone and tablet profiles are emulated in Chromium.
- Yoast / Rank Math / Post Views Counter / Advercio plugins installed (code paths guarded, not exercised). Downloading them from wordpress.org was not permitted in this session.
- Core Web Vitals on real hosting.
- Ad `device` targeting hides via CSS; scripts for the hidden device still load (cache-compatible trade-off).
- Mobile “Updates” tab falls back to `/?s=` when no Posts page is set.
- `screenshot.png` shows the staging fixtures (test images).

## Session log


**Session 1 (2026-12-09):** Repository empty, references missing → reported. Built staging (WordPress 7.2, SQLite, WP-CLI), the full theme, seeder and test suites. Bugs found and fixed via tests: cache flush skipped after the first change in a process; featured module hid unrendered supporting posts; admin tabs ignored hash changes; mobile special-card overflow; gallery holes.

**Session 2 (2026-12-09):** References supplied and committed. Measured both; rebuilt header, nav, ticker, featured, shortcuts, category blocks, the video/special/campaign row, footer and mobile composition to the measurements; added the wordmark, solid/brand icon set, menu icon classes, 24-column grid with new widths and dividers, lead-bullets layout and campaign text box. Added visual geometry tests and comparison sheets; updated the seeder and integration tests. Fixed during testing: tablet dropdowns overflowing the viewport (right-edge items now open leftwards); dangling views separator in the wrapped mobile byline; seeder rewrite flush on fresh installs. Released 1.0.0.

**Session 3 (2026-12-09):** 1.1.0 social feeds. Added YouTube (Atom feed, handle resolution, XXE-safe parsing) and Facebook (Graph API, appsecret_proof, error mapping), the shared cron, lock, retry and redaction engine, the admin screen, card templates, fixtures, 118 integration assertions and 5 browser tests.

Fixed during testing:

- `wp_safe_remote_get` failed behind a proxy (DNS pre-check).
- `wp_http_validate_url` rejected Facebook link URLs without DNS.
- Duplicate settings notices on first save.
- The Facebook source label wrapped on desktop; it is now icon-only with screen-reader text.
- The live YouTube 503 page now gets a clear message.

**Session 4 (2026-12-09):** Media cropping fix.

- Measured the crop of every homepage image at three widths with marker images (green corners).
- Found the causes listed under *1.1.1* and added complete-media and editorial modes.
- Added `media.test.js`: it passes 23/23 on the fix and fails 23/23 on the old code.
- Fixed the pre-existing 1px overlap of the mobile bottom nav, which the new fractional heights exposed.
- All other suites still pass with the feeds on and off.

**Session 5 (2026-12-09):** 1.2.0 appearance & layout customizer.

- Built the appearance schema, CSS generator and cache, 17 Customizer panels, the Advercio Theme admin menu, presets, backups and import/export.
- Fixed during testing:
  - Clearing a value in the live preview did not restore the default (the sanitizer dropped empty values).
  - Horizontal overflow at maximum values on the 390px masthead, 820px dropdown, article page and the 1440px home grid; fixed with guard CSS and capped gaps.
  - PHPCS: one class per file, reserved parameter names.
- Compared default HTML with 1.1.1 (identical) and tested an upgrade from the 1.1.1 ZIP on a fresh site.

**Session 6 (2026-12-09):** Article sidebar redesign.

- Inspected the sidebar: `sidebar.php` → sidebar ad slot + `dynamic_sidebar( 'sidebar-1' )`; core block widgets; no theme widgets; six CSS rules in `main.css`.
- Reproduced the reported layout on staging (Search block, YouTube Embed block, Navigation Menu widget) with an offline oEmbed stand-in, and built a full fixture with every widget type (`tests/seed/seed-sidebar.php`).
- Added `inc/sidebar.php`, `assets/css/sidebar.css` and three widget classes; moved the inline player script to `theme.js`; replaced the sidebar Customizer settings with variable-based controls.
- Fixed during testing: two-column tablet grid left gaps (now CSS columns); a 9:16 image ad filled the phone screen (capped at 60vh); the Video widget's title lookup now uses the oEmbed player markup.
- New tests: `tests/integration/sidebar.php` (43) and `tests/e2e/sidebar.test.js` (9). All earlier suites still pass.

**Session 7 (2026-12-09):** Homepage Video & Vishesh row (1.2.1).

- Reproduced on staging with Vishesh limited to one post and the banner off. At 1440px the video was 403px wide with 272px of content, and Vishesh was 355px wide with 135px. Seven of the row's 24 columns were empty.
- Added a pair detector (`advercio_np_video_special_pairs()`), a featured Facebook card variant, a stacked featured article card for when there is no Facebook post, and the new Customizer settings.
- After at 1440px: both columns 546px wide. Content height 410px for Video against 450px (image post), 410px (text-only post) and 458px (no Facebook) for Vishesh. Headings aligned at 1440, 1199 and 820px; stacked at 390px; no horizontal overflow at any width.
- Landscape, square, portrait and tall Facebook images were checked: each is shown complete inside the 16:9 box, without cropping or distortion.
- The default layout (Video + Vishesh + banner) is measured identical to before.
- Fixed during testing: a lone text-only card left a blank area (it now fills the column); with the banner in the row the featured card made Vishesh much taller than Video, so the card is now automatic only for pairs.
- New tests: `tests/integration/homepage-pair.php` (30) and `tests/e2e/homepage-pair.test.js` (10). All earlier suites still pass.

**Session 7, continued (1.2.2):**

- Owner request: two Advercio: Video widgets showed the same video. Video widgets now never repeat a video on a page, and the new **Which video → Shuffle** setting picks a random recent video in the browser on each visit (works behind a page cache). Checked on staging; `sidebar.php` is now 47/47 and all suites still pass.
- Owner request (v1.2.2 spec): sticky sidebar through the whole article area and a balanced related-news grid.
  - **Causes:** `.anp-sidebar--tall { position: static }` switched sticky off for any sidebar taller than the screen, and the 3-column related grid showed 4 posts as 3 + 1. The default “sticky menu bar” is sticky only inside the header, so it does not stay on screen; the sidebar offset now counts only what really stays pinned.
  - Fixed both, added the Customizer settings, and added `tests/seed/seed-article.php`, `tests/integration/article.php` (10) and `tests/e2e/article.test.js` (11). All suites pass.

**Session 8 (2026-12-11, 1.2.3):** Owner request: force a consistent white background and stop browser dark mode from darkening the site. Found no dark styles in the theme; the cause was the missing colour-scheme declaration, reproduced with Chromium's forced Auto Dark Theme. Added "only light" (meta and CSS), `--anp-page-bg` on `html` and `body`, and pointed the Customizer page-background colours at the variable. A first draft also made `.anp-main` white; it was reverted because it would hide the Customizer background image and gradient. New integration and browser tests; all suites pass.

**Session 8, continued (1.2.4):** Owner asked to drop the light-mode white changes (reverted, never committed), then for more headline animations. Added six ticker animations, continuous-scroll speed and a label effect; fixed the leaving-state timer; found and fixed resume staying paused after a click. New integration, browser and seed scripts; all suites pass.

**Session 8, continued (1.2.5):** Owner screenshot: blue headline colour also turned the bullet points blue; asked for a white backdrop. Read “backdrop” as the blurred panels beside the portrait Facebook image in Vishesh and added a white (or plain dark) option rather than changing the default. Separated the bullet headline colour, added point and marker colours, a seed helper for appearance values, and tests. All suites pass. Staging note: after a container restart, Apache reported “running” with a stale PID and did not listen on 8892; a clean stop/start fixed it.

**Session 8, continued (1.2.6):** Owner screenshot: site in a centred white box on a light grey page; asked for a boxed background. Added a boxed site layout for computers in Global Layout, CSS only (`html` paints the outside, `body` is the box), with width, outside colour, space and edge settings. The default is unchanged. New integration and browser tests, including the sticky article sidebar inside the box. All suites pass.
