# Changelog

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
