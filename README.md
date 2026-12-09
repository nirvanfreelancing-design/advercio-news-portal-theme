# Advercio News Portal Theme

**Advercio News Portal Theme — Powered by Advercio**

A Hindi-first WordPress news portal theme built for **VSK Awadh** (विश्व संवाद केंद्र, अवध). Every headline, image, date, link and video on the homepage comes from published WordPress content; the layout is managed from an admin dashboard without editing PHP.

> **Status: 1.0.0.** Built and measured against the VSK Awadh desktop and mobile reference designs (`design-references/`); geometry is covered by automated visual tests. Production-stack checks still open are listed in [DEVELOPMENT_STATUS.md](DEVELOPMENT_STATUS.md).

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
| Logo | Appearance → Customize → Site Identity → Logo (without a logo image the text wordmark “VSK / Awadh” from *General & Header* is shown) |
| Branding title / tagline, text wordmark, skyline, top bar, Panchang text, search, Hindi dates, view-count source | Appearance → News Portal → **General & Header** |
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
| Admin language (Hindi) | Settings → General → Site Language → हिन्दी. The theme ships `languages/hi_IN.mo`. A user can also choose हिन्दी under Users → Profile. |

### Per-post options (post editor sidebar → “Homepage & article options”)

- **Show in homepage featured slider** + **priority** (1 = first)
- **Show in breaking-news ticker**
- **Subtitle / standfirst**
- **Video URL** (YouTube, Vimeo or `.mp4`) and **duration**

Flags only apply when the matching source is set to *Posts flagged in the editor*.

### Reproducing the reference layout

1. **Menus → Primary**: Home (custom link to the site URL — shown as the saffron home icon), then the categories. For the two items at the right end, open *Screen Options → CSS Classes* and set: वीडियो → `anp-menu-end anp-highlight anp-icon-video-solid`; फोटो गैलरी → `anp-icon-image`. Any icon name from the theme library works as `anp-icon-{name}`.
2. **Homepage Layout**: Featured → Shortcuts → four *Category* blocks (layout *Lead story + bullet headlines*, width *One quarter*, 3 posts) → *Video* (width *Wide third*) → *Special* (width *One third*, 2 posts) → *Campaign banner* (width *Narrow third*). Fresh installs start with this order automatically.
3. **Campaign Banner**: headline, sub-heading, tagline, button text and URL (no image → peach campaign box with flag decoration).
4. **Footer & Contact**: footer menu (quick links), newsletter form URL or shortcode; social profiles under *Social Media* (top bar shows them in brand colours).
5. **General & Header → View count source**: choose *Post Views Counter* (plugin) to show the eye/views figure; with *None* the figure is hidden.

## Features

- Desktop homepage (reference layout): white info bar with brand-colour social icons, wordmark/logo masthead with heritage skyline, navy navigation with home icon box, dropdowns and highlighted video/gallery items, rounded breaking ticker, featured slider + three supporting stories, peach category shortcut tiles, four-column category blocks with bullet headlines, video / special / campaign row, compact navy footer. Also: photo gallery, full-width bands, ads between sections.
- 24-column homepage grid: quarter, narrow third, third, wide third, half, two thirds, full; thin column dividers.
- Mobile composition: compact header with search + hamburger, horizontal category bar, compact ticker, full-width featured card, six shortcut tiles, thumbnail-left article rows, overlay video card, fixed five-item bottom navigation with safe-area support.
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
