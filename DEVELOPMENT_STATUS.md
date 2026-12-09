# Development Status

_Last updated: 2026-12-09 — session 1_

## Current phase

**Phases 1, 3–7, 9–12 functionally complete. Phases 2 and 8 (and the visual part of 11) are BLOCKED on the design references.**

The theme is installable and fully dynamic. Every visual dimension is provisional (marked `REF` in CSS) until measured against the VSK Awadh screenshots.

## 🚫 Blocker — design references missing

The spec names two authoritative references:

- `design-references/desktop-homepage.webp` — **MISSING**
- `design-references/mobile-homepage.webp` — **MISSING**

The session ran in a cloud container on the repository `advercio-news-portal-theme`, which was empty; the user's `D:\Tools\…` folder was not reachable (no machine attached). Per spec, no substitute design was invented: the layout follows the section order and component list written in the spec, using the given colour tokens. **It has not been compared to the reference images and must not be described as matching them.**

**To unblock:** commit both files to `design-references/` on this branch (or attach the machine), then start the next session with the tasks below.

## Exact next tasks

1. **Measure the references** (both images): record pixel sizes for top bar, masthead, logo, nav height & item padding, ticker, slider (ratio, width split vs. supporting column), shortcut tiles, card thumbnails, section heading style, footer columns, mobile header, catbar, bottom nav. Write them into a "Reference measurements" table here.
2. Update every `/* REF */` value in `assets/css/main.css` and `assets/css/home.css`, the image sizes in `inc/setup.php`, and the skyline asset (`assets/images/skyline.svg` is a generic placeholder) to match.
3. Check section order/composition against the references; adjust default layout in `advercio_np_default_settings()` and `tests/seed/seed.php`.
4. Visual regression: add `tests/e2e/visual.test.js` capturing at the references' exact viewport sizes; compare region by region (header, nav, ticker, featured, shortcuts, cards, footer, bottom nav) and iterate.
5. Re-run all suites (TESTING.md), rebuild ZIP, bump to 0.2.0.
6. Then: Hindi `hi_IN.po/.mo` for admin strings (POT exists), Lighthouse pass, test on MySQL staging with Yoast/Rank Math + Post Views Counter.

## Completed (verified)

| Area | Status |
|---|---|
| Theme foundation, metadata, `theme.json`, text domain, docs | ✅ |
| Header: top bar (date, Panchang text, utility menu, social), masthead (logo, title, tagline, skyline, search, header ad) | ✅ functional / visual pending |
| Desktop nav with keyboard-operable dropdowns + active states; mobile catbar; drawer with focus trap | ✅ tested |
| Breaking ticker (flagged/manual/category/sticky/latest, count, max age, duration, controls, pause, reduced motion) | ✅ tested |
| Featured slider (sources, priority/date/modified order, slides, supporting stories, fallbacks, autoplay, dots, arrows, swipe) | ✅ tested |
| Category shortcuts (category, label, icon, order, enable, custom URL) | ✅ |
| Category blocks (4 layouts, 4 widths, backgrounds, manual/category, icons, "more" link, empty state) | ✅ tested |
| Video (YouTube nocookie inline, .mp4, oEmbed, link fallback, duration), special, gallery, campaign banner | ✅ tested |
| Single, page, archive (category/tag/author/date), search, 404, index, comments | ✅ tested |
| Mobile: bottom nav (5 items, safe area, active state, ≥44px targets, no overlap) | ✅ tested |
| Admin dashboard (12 tabs, sortable repeaters, REST post picker, media picker, colour pickers) | ✅ tested |
| Ads (8 slots, device targeting, once per page, mid-article injection, capability-gated scripts) | ✅ tested |
| Dynamic content engine, caching, invalidation, de-duplication | ✅ tested |
| Advercio Visual Builder / Story Studio / SEO contracts | ✅ implemented & documented / untested with real plugins |
| Security & static analysis (PHPCS WordPress-Extra: 0/0) | ✅ |
| Packaging (`bin/package.sh`), fresh-site install | ✅ |

## Test results

See TESTING.md — integration 76/76, browser 32/32, admin 6/6, PHPCS 0 errors/0 warnings.

## Known issues / limitations

- Visual fidelity to the references is **unverified** (blocker above).
- Skyline graphic is a generic placeholder; logo is uploaded by the admin (none shipped).
- Staging used SQLite, not MySQL.
- Ad `device` targeting hides via CSS; scripts for the hidden device still load (documented trade-off for cache compatibility).
- Mobile "Updates" tab falls back to an empty search (`/?s=`) — a latest-posts listing — when no Posts page is set; set *Settings → Reading → Posts page* for a cleaner URL.
- The fixture `screenshot.png` shows test images.
- Only headless Chromium tested.

## Session log

**Session 1 (2026-12-09):** Inspected empty repo; references missing → reported. Built staging WordPress 7.2 (Composer core + SQLite drop-in + WP-CLI). Implemented the full theme, seeder, integration/browser/admin suites. Bugs found and fixed by tests: cache flush skipped after first change in a process (stale homepage risk); featured module hid unrendered supporting posts from later sections on young sites; admin tabs ignored hash changes; mobile special-card image overflow; gallery grid holes with <5 items.

## Files changed (session 1)

All files are new: see `git log --stat`.
