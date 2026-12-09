# Development Plan

## Approach

Classic PHP theme on the WordPress template hierarchy. One settings option driven by a schema; one query engine for every module; template parts per component; CSS split by page type; vanilla JS. No framework or build step (no functional need).

## Phases and acceptance criteria

| # | Phase | Acceptance | Status |
|---|---|---|---|
| 1 | Foundation | Installs/activates; docs; architecture | ✅ |
| 2 | Branding & header | Matches reference header dims; logo replaceable; skyline asset; search | ⚠️ functional, **visual blocked** |
| 3 | Navigation & ticker | WP menus, dropdowns (keyboard), active states; ticker from real posts, reduced motion | ✅ |
| 4 | Featured news | Manual/auto sources, multiple slides, supporting stories, fallbacks | ✅ |
| 5 | Category system | Shortcuts + blocks from category objects, configurable, query engine with cache | ✅ |
| 6 | Video/gallery/special/banner | Real embeds, play always acts, banner variants | ✅ |
| 7 | Article & archives | All templates, empty states, pagination | ✅ |
| 8 | Mobile refinement | Reference-specific mobile composition, bottom nav, safe areas | ⚠️ functional, **visual blocked** |
| 9 | Admin dashboard | No PHP edits needed for homepage management; secure | ✅ |
| 10 | Advercio integration | Documented, optional contracts | ✅ (untested with real plugins) |
| 11 | QA | Lint, PHPCS, browser, staging integration, security, perf review; **screenshot comparison** | ✅ except reference comparison |
| 12 | Packaging | Clean ZIP, install instructions, notes, report | ✅ (v0.1.0) |

## Milestones

- **0.1.0** (this session): functional, dynamic, tested; provisional visuals.
- **0.2.0**: reference-measured visuals + visual regression comparison.
- **1.0.0 RC**: production stack verification (MySQL, page cache, SEO plugin, real devices), Hindi admin translation, Lighthouse.
