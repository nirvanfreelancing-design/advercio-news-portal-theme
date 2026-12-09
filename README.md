# Advercio News Portal Theme

**Advercio News Portal Theme — Powered by Advercio**

A Hindi-first WordPress news portal theme built for **VSK Awadh** (विश्व संवाद केंद्र, अवध). Every headline, image, date, link and video on the homepage comes from published WordPress content; the layout is managed from an admin dashboard without editing PHP.

> **Status: 0.1.0 — functional build, visual reference-matching pending.** The two VSK Awadh design screenshots were not available in the development environment, so layout proportions are provisional. See [DEVELOPMENT_STATUS.md](DEVELOPMENT_STATUS.md).

## Requirements

| | |
|---|---|
| WordPress | 6.4+ (tested on 7.2) |
| PHP | 7.4+ (developed and tested on 8.3) |
| Plugins | None required |

## Installation

1. Download `dist/advercio-news-portal-theme-<version>.zip` (or build it: `bin/package.sh`).
2. WordPress admin → **Appearance → Themes → Add New → Upload Theme** → choose the ZIP → **Install** → **Activate**.
3. Go to **Appearance → News Portal** to configure the homepage.

## Configuration checklist

| What | Where |
|---|---|
| Logo | Appearance → Customize → Site Identity → Logo |
| Branding title / tagline, skyline, top bar, Panchang text, search, Hindi dates | Appearance → News Portal → **General & Header** |
| Primary nav, top-bar links (About / Contact / Media Kit), mobile category bar, footer quick & important links, legal links | Appearance → Menus (locations: *Primary*, *Top bar*, *Mobile horizontal category bar*, *Footer: quick links*, *Footer: important links*, *Footer bottom*) |
| Breaking ticker source, count, speed | News Portal → **Breaking News** |
| Featured slider source, slides, supporting stories, order | News Portal → **Featured Slider** |
| Category shortcuts (category, label, icon, order, on/off) | News Portal → **Category Shortcuts** |
| Homepage sections (add / remove / drag to reorder / category / layout / width / count) | News Portal → **Homepage Layout** |
| Video, gallery & special sources | News Portal → **Video, Gallery & Special** |
| Campaign banner (desktop + mobile image) | News Portal → **Campaign Banner** |
| Footer text, contact, newsletter | News Portal → **Footer & Contact** |
| Social profiles, share buttons | News Portal → **Social Media** |
| Mobile bottom navigation (5 items) | News Portal → **Mobile Navigation** |
| Advertisements (8 placements) | News Portal → **Advertisements** |
| Colours and content width | News Portal → **Design Tokens** |

### Per-post options (post editor sidebar → “Homepage & article options”)

- **Show in homepage featured slider** + **priority** (1 = first)
- **Show in breaking-news ticker**
- **Subtitle / standfirst**
- **Video URL** (YouTube, Vimeo or `.mp4`) and **duration**

Flags only apply when the matching source is set to *Posts flagged in the editor*.

## Features

- Desktop homepage: top info bar, branded masthead with heritage skyline, navy navigation with dropdowns, breaking ticker, featured slider + supporting stories, category shortcuts, multi-column category blocks, video, special content, photo gallery, campaign banner, navy footer.
- Mobile composition: hamburger drawer, horizontal category bar, compact ticker, full-width featured card, six-column shortcuts, thumbnail-left article list, fixed five-item bottom navigation with safe-area support.
- Dynamic content engine: manual / flagged / category / sticky / latest / auto (video, gallery) sources, de-duplication across sections, transient caching with automatic invalidation.
- Article template: breadcrumbs, category, headline, subtitle, author, published & updated dates, reading time, featured image + caption, share links (no third-party scripts), tags, author box, previous/next, related posts, comments, sidebar.
- Category, tag, author, date, search, page and 404 templates with empty states and pagination.
- Ads: header, homepage top, between sections, sidebar, article top/middle/bottom, mobile — per-device visibility, rendered at most once per page.
- View counts only from a real provider (Post Views Counter or the `advercio_np_post_views` filter). Never estimated.
- Bundled Noto Sans Devanagari (variable, OFL) — no external font requests.
- Advercio Visual Builder / Story Studio / SEO integration points (see [ARCHITECTURE.md](ARCHITECTURE.md)).

## Development

See [TESTING.md](TESTING.md) for the local WordPress staging setup and test commands, [ARCHITECTURE.md](ARCHITECTURE.md) for structure and hooks, and [DEVELOPMENT_STATUS.md](DEVELOPMENT_STATUS.md) for what's done and next.

## Licence

GPL-2.0-or-later. Bundled font: Noto Sans Devanagari, SIL Open Font License 1.1 (`assets/fonts/OFL-noto-sans-devanagari.txt`).
