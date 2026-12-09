# Advercio News Portal Theme

**Advercio News Portal Theme — Powered by Advercio**

A Hindi-first WordPress news portal theme built for **VSK Awadh** (विश्व संवाद केंद्र, अवध). Every headline, image, date, link and video on the homepage comes from published WordPress content; the layout is managed from an admin dashboard without editing PHP.

> **Status: 1.1.1.** 1.1.0 added automatic YouTube and Facebook feeds (see [Social media feeds](#social-media-feeds-v110)); 1.1.1 shows complete video frames and Facebook images without cropping. The 1.0.0 layout is kept (except the video card, now 16:9) and is measured against the VSK Awadh desktop and mobile reference designs (`design-references/`) by automated visual tests. Open checks are listed in [DEVELOPMENT_STATUS.md](DEVELOPMENT_STATUS.md).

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

## Social media feeds (v1.1.0)

**Appearance → Social Media Feeds** (screen title *Advercio Social Media Feeds*, administrators only). It has three tabs: YouTube, Facebook and Activity log. Each source tab shows its status, the channel or Page, the newest item, the last sync, the next automatic check and the last error, with **Refresh now** and **Test connection** buttons.

How it works:

- The newest YouTube video goes into the homepage **Video** section, as the first card. The newest Facebook post goes into the **Vishesh (special)** section, as the first card. The other cards in those sections are WordPress posts, as before. The section is never duplicated, and the item count stays the same.
- Fetching happens in the background (WP-Cron), every 60 minutes by default (choices from 15 minutes to 24 hours). Visitors' page views never contact YouTube or Facebook.
- If a check fails, the last successful item stays on the homepage. The error is shown on the settings screen, and an earlier retry is scheduled for temporary errors. Nothing fetched, a switched-off source, or a last successful sync older than the optional *Fallback* number of days means the section shows WordPress posts exactly as in 1.0.0.
- No WordPress posts are created. Fetched items are stored in a theme option only.

### YouTube setup (no API key)

1. Switch on **Automatic fetching**.
2. Paste the **channel URL**: `https://www.youtube.com/@Handle`, `/channel/UC…`, `/c/Name` or `/user/Name`.
3. Save, then click **Test connection** and **Refresh now**.

The theme reads the channel's public feed at `https://www.youtube.com/feeds/videos.xml?channel_id=UC…`. For `@handle`, `/c/` and `/user/` addresses it looks up the channel ID once from the channel page and remembers it. If that lookup fails, enter the **Channel ID** (starts with `UC`; YouTube Studio → Settings → Channel → Advanced settings). Shorts can be skipped. Future-dated (scheduled) entries are ignored.

YouTube sometimes refuses feed requests from data-centre IP addresses (HTTP 503 or 404). In that case the settings screen shows the error and the homepage keeps the last video. If this persists on your host, contact the host or try again later.

### Facebook setup (Meta Graph API)

Facebook does not offer a public feed. The theme uses the official Graph API endpoint `/{page-id}/feed` with a **Page access token**. It does not scrape Facebook and cannot read a Page without the Page's authorisation. You need a person who manages the Page.

1. At developers.facebook.com → My Apps → **Create app**, choose a Business-type app (Page management use case).
2. Add the permissions **pages_show_list**, **pages_read_engagement** and **pages_read_user_content**. In Development mode these work for people with a role on the app. Meta may require App Review or Business Verification for Live mode.
3. In **Graph API Explorer**, select the app, use *Get User Access Token*, tick the three permissions and allow the Page.
4. Extend it to a long-lived user token (Access Token Debugger → *Extend access token*). Then call `GET /me/accounts`: the `access_token` next to your Page is the **Page access token**.
5. In the theme, enter the Page URL, the **Page ID** and the Page access token, plus the App Secret (App settings → Basic), then save.
6. Click **Test connection**. It shows the Page name and the number of posts it can read.
7. Switch on **Automatic fetching**, save, and click **Refresh now**.

Fields requested: `id, message, created_time, permalink_url, full_picture, is_published, attachments`. Only published posts with a Facebook permalink are used. The newest post is chosen by its real `created_time`, so a pinned older post does not win. Image, text-only, link and video posts are supported. Text-only posts get a Facebook placeholder image. Every card links to the original post.

**Token expiry and renewal.** A Page token obtained from a long-lived user token does not expire on a schedule. It stops working if:

- the person who created it loses their Page role or changes their Facebook password;
- the app is removed;
- Meta invalidates the token.

A short-lived Explorer token expires within hours, so do not use it. When the token stops working, the settings screen shows *Token expired* or *Token not valid*, no early retries are made, and the homepage keeps the last post. Repeat steps 3–5. The **Graph API version** field (default `v24.0`) must be updated when Meta retires that version (about two years after release).

**Keeping the token out of the database (recommended).** In `wp-config.php`:

```php
define( 'ADVERCIO_NP_FB_PAGE_TOKEN', 'EAA…' );
define( 'ADVERCIO_NP_FB_APP_SECRET', '0123456789abcdef0123456789abcdef' );
```

When defined, these override the stored values, and the settings screen shows *Set in wp-config.php*. Tokens saved in the screen are stored in a separate, non-autoloaded option. They are write-only in the form and are removed from every log, error message and status display. They never appear in front-end HTML, JavaScript or REST responses.

### Reliable scheduling

WP-Cron runs only when someone visits the site. On low-traffic sites, or with `DISABLE_WP_CRON`, add a real system cron job. For example, every 5 minutes:

```bash
*/5 * * * * wget -q -O - "https://example.org/wp-cron.php?doing_wp_cron" >/dev/null 2>&1
```

or `wp cron event run --due-now` from WP-CLI. If outgoing requests are restricted with `WP_HTTP_BLOCK_EXTERNAL`, add `www.youtube.com,graph.facebook.com` to `WP_ACCESSIBLE_HOSTS`.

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
- Automatic YouTube video and Facebook Page post in the Video and Vishesh sections (v1.1.0), cached and refreshed in the background.
- Advercio Visual Builder / Story Studio / SEO integration points (see [ARCHITECTURE.md](ARCHITECTURE.md)).

## Development

See [TESTING.md](TESTING.md) for the local WordPress staging setup and test commands, [ARCHITECTURE.md](ARCHITECTURE.md) for structure and hooks, and [DEVELOPMENT_STATUS.md](DEVELOPMENT_STATUS.md) for what's done and next.

## Licence

GPL-2.0-or-later. Bundled font: Noto Sans Devanagari, SIL Open Font License 1.1 (`assets/fonts/OFL-noto-sans-devanagari.txt`).
