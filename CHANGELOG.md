# Changelog

## 1.2.6 — 2026-12-12 (boxed site layout)

Owner request, with a screenshot of a site sitting in a centred white box on a light grey page. Nothing changes until the new option is chosen; everything else is identical to 1.2.5.

### Added
- **Customizer → Advercio → Global Layout → Site layout (boxed) → Site layout on computers → Boxed:** on screens 1024px and wider the whole site (header, menu, ticker, content, footer) sits in a centred white box with a soft shadow, on a light grey outside colour (#EEF0F3). Tablets and phones keep the full screen width.
- Settings in the same section: **Box width** (1000–1600px, default 1220), **Colour outside the box**, **Space above and below the box** (0–80px, default 24) and **Box edge** (soft shadow by default, thin border, or none). They only apply when Boxed is chosen.
- In boxed mode, full-width blocks inside articles stay inside the box instead of spanning the whole window.

### Tests
- New `tests/integration/boxed-layout.php` (18 checks) and `tests/e2e/boxed.test.js` (5 tests: full width by default; boxed at 1440 and 1920px with the header and footer inside, centred, outside colour, white box, shadow, no sideways scroll; full width at 820 and 390px; width, outside colour, space and edge settings; article page with the sticky sidebar inside the box).

## 1.2.5 — 2026-12-12 (bullet headline colour, white space around Facebook images)

Two owner requests from a screenshot of the live homepage. Everything else is identical to 1.2.4.

### Fixed
- **Headline colour also coloured the points under a lead story.** Customizer → Colors → Text, links, borders & icons → **Headline colour** applied to every `.anp-card__title`, including the bullet list in category sections. It no longer changes those points: they keep the theme's text colour (#17212B) unless they get their own colour.

### Added
- **News list points (bullet headlines)** and **Bullet point markers** (same Customizer section): separate colours for the short headlines listed under a lead story and for the small squares in front of them. Both have the theme's original colours until changed; the points colour is included in the contrast warnings.
- **Customizer → News Sections → Vishesh section → Space around Facebook images:** *White* or *Plain dark* instead of the theme default, a blurred copy of the image. The whole image stays visible either way.

### Tests
- New `tests/integration/news-colours.php` (13 checks), `tests/e2e/news-colours.test.js` (4 tests: default colours, blue headline colour with dark points at desktop and phone width, separate point and marker colours, the three Facebook surrounds) and the staging helper `tests/seed/seed-appearance.php` (sets and restores any Customizer values from WP-CLI).

## 1.2.4 — 2026-12-11 (more breaking-ticker animations)

More ways to animate the breaking-news ticker ("ताज़ा ख़बर"). Nothing changes until a new option is chosen; everything else is identical to 1.2.3.

### Added
- **Customizer → Advercio → Breaking News → Motion & controls → Animation**, six new choices (the five earlier ones stay):
  - **Zoom in**, **Flip**, **Blur into focus**, **Drop in with a bounce**, **Reveal from the left**: how the next headline replaces the current one.
  - **Continuous scroll:** all headlines move right to left in one line, separated by saffron dots, and loop without a gap. It pauses while the pointer is over it, while a headline has keyboard focus, and with the pause button; the previous/next buttons are hidden in this mode. New **Continuous scroll speed** setting (20–200 pixels per second, default 70).
- **Label effect** (same panel): a blinking "live" dot or a gentle pulse on the ticker label.
- Visitors whose device asks for reduced motion still get an instant switch, one headline at a time, and no moving or blinking effects.

### Fixed
- The leaving headline kept its leaving state for a fixed 0.5 s; it now lasts the whole animation, so slower animation durations (up to 2 s) finish cleanly.

### Tests
- New `tests/integration/ticker.php` (30 checks), `tests/e2e/ticker.test.js` (15 tests: every animation sampled mid-transition and when settled, continuous scroll at desktop and phone width, pause by hover / button / keyboard focus, label effects, reduced motion) and the staging helper `tests/seed/seed-ticker.php`.

## 1.2.3 — 2026-12-11 (white page in browser dark mode)

The page background stays white for visitors whose browser or phone is set to dark mode. Layout, colours and Customizer settings are otherwise unchanged from 1.2.2.

### Fixed
- **Site turned dark in browser dark mode:**
  - **Cause:** the theme never told browsers it is a light-only site. Browsers with an automatic dark mode for websites (Chrome's "dark theme for sites" on Android, Samsung Internet, Opera and similar) then inverted its colours: on staging, Chromium's Auto Dark Theme turned the white page near-black (`18,18,18`) on every template. The theme itself has no dark styles (`prefers-color-scheme` appears nowhere).
  - **Now:** `<meta name="color-scheme" content="only light">` in `<head>` and `color-scheme: only light` on `:root`. "only light" is needed: plain `color-scheme: light` did not stop the inversion in testing. Form fields, scrollbars and other browser-drawn parts stay light too.
- **Page background:** `html` and `body` both paint `--anp-page-bg` (white, `#FFFFFF`). Before, `html` was transparent and only `body` was white.

### Changed
- Customizer → Backgrounds → **Website background colour** and Colours → Devices → **Page background — desktop/mobile only** now set `--anp-page-bg`, so `html` and `body` change together. Saved values keep working.

### Tests
- New `tests/integration/background.php` (13 checks) and `tests/e2e/background.test.js` (desktop and phone; home, category, article, search and 404 pages in light mode, dark mode and forced auto-dark).

## 1.2.2 — 2026-12-09 (sticky sidebar, balanced related news, sidebar Video widget)

Release candidate. Article pages change: the sidebar stays in view to the end of the article area, and related news is a balanced grid. Sidebars with more than one Advercio: Video widget show different videos. Everything else is identical to 1.2.1.

### Fixed
- **Sticky sidebar on articles:**
  - **Before:** a sidebar taller than the screen was not sticky at all. On the live site its long category list made it always taller, so it scrolled away and left a blank column beside the rest of the article, the previous/next links, related news and comments.
  - **Now:** it is always sticky on computers (`position: sticky`).
    - A sidebar that fits sits 16px below what stays pinned at the top: the WordPress toolbar for logged-in users, and the header or menu bar if Customizer → Header makes it sticky for the whole page.
    - A taller sidebar scrolls with the page until its last widget is in view, then stays there (bottom 16px above the screen edge).
  - It stops at the end of the article area and never covers the footer. Tablets and phones still show it after the article.
  - The article, previous/next links, related news and comments already share the sidebar's layout row, so the template is unchanged.
  - The offsets are measured in `theme.js` and kept up to date when the sidebar or header changes size.
- **Related news (संबंधित ख़बरें):**
  - **Before:** 4 cards in a 3-column grid left one card alone in a second row.
  - **Now:** the number of columns follows the number of posts:
    - 4 → one row of 4; 3 → one row of 3; 6 → 3 + 3; 8 → 4 + 4; 2 → 2; 1 → one wide card.
    - Other counts are reduced to the nearest balanced count (5 → 4, 7 → 6).
  - Narrower columns switch to two per row through container queries: 4 → 2 + 2, and 3 → a wide first card + 2. No row ends with a lone card, at any width.

### Added
- Customizer → News Cards → **Related news (article pages)**: number of related news (3, 4, 6, 8) and layout (balanced, or two larger cards per row).
- Customizer → Sidebar: **Sticky sidebar: space below the menu bar**. The *Sticky sidebar → Off* setting still works.
- `advercio_np_related_layout( $found, $prefer )` and the filter `advercio_np_related_layout`.
- **Advercio: Video** sidebar widget:
  - Several Video widgets on one page no longer show the same video; each takes the next newest.
  - New **Which video** setting: *Newest*, or *Shuffle*, which shows a different recent video on each visit. The browser picks among up to 6 of the stored recent videos, so shuffling also works behind a full-page cache. Without JavaScript the newest free video is shown.
  - It uses the up to 15 videos already stored from the channel feed, or video posts. Nothing extra is fetched.
  - A widget shows nothing when no video is left that another widget isn't already showing. A video chosen by URL is always shown.
- `advercio_np_social_items( $source )` and the filter `advercio_np_social_items`.

### Tests
- `tests/integration/sidebar.php` now has 47 assertions (no duplicate videos, the shuffle options, `order` validation).
- `tests/integration/article.php` (10 assertions) and `tests/e2e/article.test.js` (11 tests), with the fixture `tests/seed/seed-article.php` (a long [TEST] article). `tests/e2e/sidebar.test.js` now expects a tall sidebar to stay sticky.

## 1.2.1 — 2026-12-09 (homepage Video & Vishesh row)

Release candidate. With nothing customized, output is identical to 1.2.0 except on a homepage where Video and Vishesh share a row on their own.

### Fixed
- When Video and Vishesh shared a homepage row on their own (for example with the campaign banner off), a large video sat beside one small Facebook post row, and the rest of the row stayed empty. Measured on staging at 1440px: video 403px wide, Vishesh 355px wide with 135px of content against 272px, and 7 of 24 grid columns empty.
- Such a pair now fills the row in two equal columns (546px each at 1440px). Headings stay aligned. Phones still stack the two sections at full width.
- **Vishesh:** the latest Facebook post is a featured card. It shows the complete image across the column in a 16:9 box (never cropped or stretched; other shapes sit on a blurred backdrop of themselves), then the headline, a short excerpt, the date, the Facebook source icon and a **“Facebook पर देखें”** link that opens the post in a new tab. A text-only post gets a Facebook-blue text card that fills the column height. Without a Facebook post, the first Vishesh article takes that place. Further Vishesh posts follow as rows. No extra posts are fetched.
- **Video:** the same large 16:9 YouTube thumbnail with the centred play button. In a pair, the title and date sit below the frame, so both columns end level.
- Rows with a third section (for example Video + Vishesh + banner, the default) are unchanged.
- New Customizer settings:
  - News Sections → **Video & Vishesh row:** column proportions (equal, 58:42, 54:46, 46:54, 42:58, or the widths set in Homepage Sections), space between image and headline, and headline size per device.
  - Vishesh section: latest Facebook post layout (automatic, always featured, or the 1.1.1 small row), and toggles for the post text and the “Facebook पर देखें” link.
  - Video card layout: new “Title over the video” choice.
  - Existing settings still apply: section backgrounds, heading styles, image radius, Facebook image ratio and fit, and the column gap.
- New filter `advercio_np_video_special_pairs`.
- The YouTube and Facebook fetching code is unchanged.

### Tests
- `tests/integration/homepage-pair.php` (30 assertions) and `tests/e2e/homepage-pair.test.js` (10 tests), with the fixture `tests/seed/seed-pair.php`.

## 1.2.0 — 2026-12-09 (appearance & layout customizer, article sidebar)

Release candidate. Adds a design customizer and redesigns the article sidebar. With nothing customized, the homepage and pages without sidebar widgets are byte-identical to 1.1.1. Pages with sidebar widgets get the new sidebar design; Customizer → Sidebar → Classic restores the 1.1.1 sidebar styling and output.

### Added
- **Advercio Theme** admin menu with a **Theme Customizer** dashboard (17 panel cards, status, warnings, per-panel and full reset) and a **Presets & Backup** screen.
- **17 Customizer panels:** Colors, Typography, Header, Navigation, Breaking News, Homepage Layout, News Sections, News Cards, Images and Media, Sidebar, Buttons and Links, Footer, Mobile Design, Backgrounds and Decorations, Global Layout, Custom CSS, Presets and Backup.
  - About 277 controls (336 stored keys) with live preview through postMessage and a selective-refresh partial.
  - Desktop, tablet and mobile values for responsive sizes; the device switcher stays in sync with the preview.
  - Existing News Portal settings (design colours, container, top bar, search, ticker, footer, bottom navigation) are also editable here.
- **Presets:** header (3), navigation (4), cards (4), section headings (4), buttons (3). Applying one asks first when custom values would be overwritten.
- **Backup:** JSON export, import with validation (unknown keys and invalid values are rejected and counted, 512 KB limit) and a confirm step (replace or merge). Up to 10 backups, created automatically before a reset, restore or import. Up to 20 saved presets.
- **Homepage sections:** subtitle, show on (all, desktop, mobile), heading style, background colour, top and bottom spacing, columns, image position and content width per section.
- **Custom CSS** (requires `edit_css`): sanitised (tags, `expression()`, `javascript:`, `-moz-binding`, `behavior` removed; 60,000 characters), with problem hints. There is no JavaScript field.
- **Accessibility warnings:** text/background contrast below 4.5:1 and small font or tap sizes. Warnings never change saved values.
- Optional uploaded WOFF/WOFF2 font, hide-header-on-scroll, menu text label, card author, lazy-loading toggle and video overlay strength.

### Article sidebar
- The sidebar beside articles and archives has a consistent editorial design: widget cards, matching headings with a saffron marker, and even spacing. It replaces the plain default-WordPress look.
- Search: one 44px field with an attached button, a focus ring and a Hindi placeholder when none is set. It still submits a normal WordPress search.
- YouTube embeds in the sidebar are shown as the theme's video card: the complete 16:9 thumbnail, a centred play button and the video's title. The player loads only after a click.
- Link lists (menus, pages, categories, archives, Navigation block) get arrows, separators and hover states. The Navigation block always stays a vertical list in the sidebar.
- Styles for latest posts, comments, tag cloud, social icons, text, custom HTML, images and ads. Media never exceeds the column, and tall image ads are capped on phones.
- New widgets: **Advercio: Video**, **Advercio: News list** (latest, related, category, popular) and **Advercio: Social links**. Each shows nothing when it has no real content. “Popular” needs a real view counter.
- A **Show on** field (all / tablets and computers / phones) for classic widgets.
- Layout: the sidebar is sticky only while it fits on the screen. On tablets it follows the article in two columns, and on phones in one.
- Customizer → Sidebar: design (editorial or classic), visibility on smaller screens, sticky, sidebar background, YouTube display; widget spacing, padding, radius, frame, background, border colour, heading style / marker / size / colour, text, link and accent colours, list arrows.
- `assets/css/sidebar.css` loads only on pages that show the sidebar. The YouTube player script moved from `home.js` to `theme.js` so the sidebar can use it.

### Performance
- The generated CSS is cached in one option and rebuilt only when the values, the version or the sections change. It is printed inline only when something is customized.
- Customizer scripts and styles load only in the Customizer and the theme's admin screens.
- Median page generation on staging: 127 ms (1.1.1), 121 ms (1.2.0 default), 130 ms (1.2.0 customized).

### Layout safety
- When anything is customized, a small guard stylesheet prevents horizontal overflow at extreme values (menu wrapping, dropdown width, long titles, grid gaps). Tested at the maximum of every size control.

### Tests
- `tests/integration/appearance.php` (94 assertions) and `tests/e2e/appearance.test.js` (11 tests, including a maximum-value overflow test at 390, 820 and 1440 px).
- `tests/integration/sidebar.php` (43 assertions) and `tests/e2e/sidebar.test.js` (9 tests), with the fixtures `tests/seed/seed-sidebar.php` and `tests/seed/mu-anp-test-oembed.php`.

## 1.1.1 — 2026-12-09 (media cropping fix)

### Fixed
- **Video section:**
  - The player keeps the 16:9 video frame on desktop, tablet and mobile.
  - It was 8:3 on desktop and 2:1 on mobile with `object-fit: cover`, which cut half of each YouTube thumbnail and most of a Short.
  - YouTube thumbnails (`hqdefault.jpg`, a 16:9 frame between black bars) now show the whole frame; Shorts show the whole vertical frame.
  - The inline embed fills an exact 16:9 player.
  - Post images in the player use `object-fit: contain` on black.
- **Vishesh Facebook card:**
  - The complete image is shown (`object-fit: contain`) over a blurred copy of itself, in a 16:9 box aligned with the post thumbnails.
  - Landscape, square, 4:5, 9:16 and 10:3 images are no longer cropped or stretched.
  - Text-only posts get a Facebook-blue tile.
- **Gallery:** tiles follow 16:9 (rows sized from the column width with container query units; 170px/130px fallback), so photos are no longer cut at the sides on tablet (38%) and desktop (10%).
- **Image campaign banner in the homepage grid:** the whole artwork is shown (letterboxed on navy) instead of being cropped to the box. Campaign images often contain text.
- **Mobile:** the space reserved for the fixed bottom navigation now includes its 1px top border, so the last footer line is never hidden under it.

### Unchanged
- Featured slider, supporting stories, category blocks and Vishesh post thumbnails keep their designed editorial crop.
- Section order, widths, content and the YouTube/Facebook integration are unchanged.

### Tests
- `tests/e2e/media.test.js` (23 tests at desktop, tablet and mobile).
- Marker images in `tests/fixtures/social/media`.

## 1.1.0 — 2026-12-09

Release candidate. Adds automatic social media feeds and leaves the 1.0.0 behaviour unchanged when they are off.

### Added
- **YouTube:** the newest channel video appears in the homepage Video section.
  - Uses the public channel RSS/Atom feed; no API key is needed.
  - Accepts `@handle`, `/channel/`, `/c/` and `/user/` URLs and resolves them to a channel ID once. An optional Channel ID can be entered instead.
  - Shorts can be skipped. Future-dated entries are ignored.
  - XML is parsed with network access off; DOCTYPE and entity declarations and HTML pages are rejected.
- **Facebook:** the newest Page post appears first in the Vishesh (special) section.
  - Uses the Meta Graph API `/{page-id}/feed` with a Page access token and an optional `appsecret_proof`.
  - Only published posts are used, and the newest is chosen by `created_time`.
  - Image, text, link and video posts are supported. Each card links to the original post.
- **Admin screen** Appearance → Social Media Feeds ("Advercio Social Media Feeds"):
  - Separate YouTube and Facebook tabs, plus an activity log.
  - Each tab shows the status, the newest item, the last and next sync and the last error.
  - Buttons: Refresh now and Test connection.
  - Settings: interval and fallback age.
  - A 7-step Facebook connection guide with token renewal help.
- **Background sync:**
  - WP-Cron, every 60 minutes by default (15 minutes to 24 hours).
  - Temporary errors are retried with back-off.
  - Per-source locks prevent overlapping syncs.
  - The last successful result is kept on any failure.
  - Visitor requests never contact YouTube or Facebook.
- **Credentials:**
  - Tokens are kept in a separate, non-autoloaded option, or in the `ADVERCIO_NP_FB_PAGE_TOKEN` / `ADVERCIO_NP_FB_APP_SECRET` constants.
  - The form fields are write-only.
  - Tokens are redacted from logs, errors, state and debug output.
- Hook `advercio_np_social_updated` (purge page caches) and filters `advercio_np_social_latest` and `advercio_np_social_http_attempts`.
- Tests:
  - `tests/integration/social.php` (118 assertions, recorded fixtures).
  - `tests/e2e/social.test.js`.
  - `tests/seed/seed-social.php`.

### Unchanged
- Section layouts, widths and item counts.
- When a feed is off, empty, failing on first fetch, or past its fallback age, the sections render exactly as in 1.0.0.
- No WordPress posts are created from feeds.

## 1.0.0 — 2026-12-09

Release candidate built against the supplied design references
(`design-references/desktop-homepage.webp`, `design-references/mobile-homepage.webp`).

### Added
- Top-bar date corrects itself when a page from a full-page cache is shown on a later day.
- `tests/e2e/devices.test.js`: seven phone and tablet emulation profiles.
- Hindi (hi_IN) translation of all theme strings, including the admin settings screen: `languages/hi_IN.po` / `.mo`.

### Accessibility
- White text on saffron (highlighted menu items, campaign and newsletter buttons, `.anp-button`, tag hover) uses `--anp-saffron-strong`, the accent darkened 22%, for 4.7:1 contrast (WCAG AA).
- Top-bar links have a 24px touch target.
- Slider dots and sub-menu toggles have 24×24px tap targets (WCAG 2.5.8).
- Small saffron text on light backgrounds (campaign tagline, previous/next post label, active mobile tab label) uses the new `--anp-saffron-text` token, the accent darkened 28%, to meet WCAG AA contrast.

### Changed (reference match)
- Top bar is now a white strip with “|” separators and brand-coloured social icons (YouTube, Facebook, X, Instagram order).
- Masthead: text wordmark (“VSK / Awadh”, editable; replaced by a custom logo image when set), vertical divider, deep-red title, navy tagline with accent separators, original heritage-silhouette skyline, saffron-ringed search button. The mobile hamburger moved to the right of search.
- Navigation: 42px navy bar; the home link renders as a saffron icon box; menu CSS classes `anp-icon-{icon}`, `anp-highlight` and `anp-menu-end` add icons, a saffron background and right alignment (used for “वीडियो” / “फोटो गैलरी”). The mobile category bar uses the same home box.
- Ticker: grey rounded box, red arrow-shaped label (default “ताजा ख़बर”), saffron chevron, plain previous/next arrows; a low-emphasis pause button stays for WCAG 2.2.2.
- Featured: 695:410 split, 3 supporting stories (new default), 1.88:1 slide, red category badge, calendar/eye meta line.
- Shortcuts: peach tiles with solid saffron icons and bold navy labels; six tiles on mobile.
- Section headings: saffron solid icon, red title, thin rule, “और पढ़ें →”.
- Card meta: calendar icon + date, then “|” + eye icon + views (views only when a real provider is configured).
- Footer: compact navy row (brand · quick links · “हमसे जुड़ें” social + RSS · newsletter), optional extended row, slim copyright strip.
- Mobile bottom nav: outline icons, active item saffron with the solid icon variant, no indicator bar.

### Added
- Homepage grid now has 24 columns: widths `quarter` (6), `narrow-third` (7), `third` (8), `wide-third` (9), `half`, `two-thirds`, `full`; thin column dividers between blocks of a row.
- Layout `lead-bullets` (lead story + square-bullet headlines; thumbnail rows on mobile) — the new default for category blocks.
- Video, special and campaign-banner sections can sit inside the grid (single overlay video card / thumbnail rows / campaign text box).
- Campaign banner: tagline and flag-decoration settings; text-only campaign box.
- Settings: text wordmark lines, footer social heading and RSS toggle.
- Icons: solid category set (flag, people, temple, mortarboard, ॐ, state map, open book, picture), play circle, solid home/video, brand-style social glyphs, RSS.
- `tests/e2e/visual.test.js` (reference geometry checks + screenshots) and `tests/visual/compare.py` (side-by-side sheets).
- First-run defaults follow the reference composition and suggest icons from category slugs/names (filter `advercio_np_category_icon`).

### Defaults changed
- Content width 1120px (was 1240px), radius 6px, ticker label “ताजा ख़बर”, featured supporting stories 3, newsletter heading “समाचार अपडेट प्राप्त करें”, bottom-nav labels/icons as in the mobile reference. Stored settings are not modified.

## 0.1.0 — 2026-12-09

First functional build. Visual proportions provisional (design references not yet supplied).

### Added
- Theme foundation, `theme.json`, design tokens (CSS custom properties, admin-editable).
- Header: top information bar, masthead with logo, branding, skyline decoration, search; desktop navigation with accessible dropdowns; mobile horizontal category bar and drawer.
- Breaking-news ticker with configurable sources, count, age limit, speed and controls.
- Featured slider with supporting stories, editor flags + priority, manual ordering, fallbacks.
- Category shortcuts; configurable homepage layout (featured, shortcuts, category, latest, video, special, gallery, banner, ad sections) with drag-and-drop ordering.
- Video (YouTube privacy-enhanced, self-hosted, oEmbed), special content, photo gallery, campaign banner (desktop/mobile images).
- Single article, page, category/tag/author/date archives, search, 404, comments.
- Mobile fixed bottom navigation (5 items, safe-area aware).
- Admin settings page (Appearance → News Portal), per-post editorial meta box.
- Eight advertisement placements with device targeting.
- Query engine with transient caching and automatic invalidation; cross-section de-duplication.
- Advercio Visual Builder / Story Studio / SEO integration contracts and layout hooks.
- Bundled Noto Sans Devanagari variable font (OFL).
- Test seeder, WordPress integration tests, Playwright browser/admin tests, PHPCS ruleset, packaging script.
