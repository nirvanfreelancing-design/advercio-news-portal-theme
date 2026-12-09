# Changelog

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
