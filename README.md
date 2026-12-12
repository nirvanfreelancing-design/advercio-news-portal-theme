# Advercio News Portal Theme

**Advercio News Portal Theme — Powered by Advercio**

A Hindi-first WordPress news portal theme built for **VSK Awadh** (विश्व संवाद केंद्र, अवध). Every headline, image, date, link and video on the homepage comes from published WordPress content; the layout is managed from an admin dashboard without editing PHP.

> **Status: 1.2.6 release candidate.** 1.2.0 added an advanced appearance & layout customizer (see [Appearance customizer](#appearance-customizer-v120)) and a redesigned article sidebar; 1.2.1 balances the homepage Video & Vishesh row; 1.2.2 lets sidebar Video widgets show different and shuffled videos, keeps the article sidebar in view and balances related news; 1.2.3 keeps the page white when a visitor uses browser dark mode; 1.2.4 adds more breaking-ticker animations; 1.2.5 gives the bullet headlines their own colour and offers a white space around Facebook images; 1.2.6 adds a boxed site layout for computers. 1.1.0 added automatic YouTube and Facebook feeds (see [Social media feeds](#social-media-feeds-v110)); 1.1.1 shows complete video frames and Facebook images without cropping. The original VSK Awadh design stays the default: nothing changes until a setting is customised. The 1.0.0 layout is kept (except the video card, now 16:9) and is measured against the VSK Awadh desktop and mobile reference designs (`design-references/`) by automated visual tests. Open checks are listed in [DEVELOPMENT_STATUS.md](DEVELOPMENT_STATUS.md).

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
| Colours and content width | News Portal → **Design Tokens** (also editable in Advercio Theme → Theme Customizer → Colors / Global Layout; same stored value) |
| Look and layout: colours, fonts, sizes, spacing, header, menu, ticker, cards, media, sidebar, buttons, footer, mobile, backgrounds, custom CSS | **Advercio Theme → Theme Customizer** (v1.2.0) |
| Backup, export / import of the look, saved presets | **Advercio Theme → Presets & Backup** (v1.2.0) |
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

## Article sidebar (v1.2.0)

The sidebar beside articles and archives is the **Article & archive sidebar** widget area (Appearance → Widgets). It is shown only when it contains widgets; on tablets it follows the article in two columns, on phones in one.

From v1.2.0 every widget in it shares one editorial design: a white card with a thin border, a navy heading with a saffron marker and underline, and consistent spacing. WordPress's own widgets and blocks are styled, not replaced:

- **Search** (Search block or classic Search widget): one 44px field with an attached navy button and a visible focus ring. When no placeholder is set, “समाचार खोजें…” is used. It submits a normal WordPress search.
- **YouTube** (Embed block): shown as the theme's video card: the complete 16:9 thumbnail, a centred play button and the video's title. The player loads only when a visitor presses play. With inline playback off (News Portal → Media), the button opens YouTube. To keep the standard YouTube player, choose it in Customizer → Sidebar.
- **Link lists** (Navigation Menu widget, Navigation, Page List, Categories, Archives): each link gets a saffron arrow, separators and a hover colour. Use an ordinary menu (Appearance → Menus) for links such as Home, About Us, Privacy Policy, Web Stories and Contact; the theme does not add links of its own.
- **Latest posts, recent comments, tag cloud, social icons, text, custom HTML, images and the sidebar ad slot**: matching spacing. Images and ads never exceed the column, and tall image ads are limited to 60% of the screen height on phones.

Theme widgets (Appearance → Widgets → *Legacy Widget* in the block editor):

| Widget | Shows | When nothing is shown |
|---|---|---|
| Advercio: Video | The newest YouTube channel video (Social Media Feeds) or video post, or a YouTube URL you enter; thumbnail, play button, title, date when known, “all videos” link. **Which video** (v1.2.2): *Newest*, or *Shuffle* for a different recent video on each visit. Several Video widgets never show the same video: each takes the next one. | No video (left) to show |
| Advercio: News list | Latest, related (same category, on articles), category or popular articles, with thumbnails or numbers | Popular needs a real view counter (Post Views Counter or the `advercio_np_popular_post_ids` filter); related is hidden outside articles |
| Advercio: Social links | The profiles set in News Portal → Social | No profiles set |

Classic widgets also get a **Show on** field (all devices, tablets and computers, phones only). For block widgets, add the class `anp-only-desktop` or `anp-only-mobile` under *Advanced → Additional CSS class(es)*.

On computers the sidebar stays in view through the whole article area: the article, previous/next links, related news and comments (v1.2.2). A sidebar taller than the screen scrolls until its last widget is visible, then stays there. It stops before the footer. Customizer → Advercio → **Sidebar** has the settings listed in the table below; **Sidebar design → Classic** brings back the v1.1.1 look.

## Appearance customizer (v1.2.0)

A structured way to change the theme's look without code. It is not a page builder: it edits the existing design through validated settings and never changes content.

**Where:** WordPress admin → **Advercio Theme → Theme Customizer**. The dashboard shows the 17 panels, how many settings are customised in each, readability warnings, and a *Reset panel* button. **Customize** opens the panel in the WordPress Customizer with a live preview; use the Desktop / Tablet / Phone buttons at the bottom of the Customizer to preview each device. Nothing reaches visitors until you press **Publish**.

| Panel | What it changes |
|---|---|
| Colors | Brand colours (the existing Design Tokens), text, links, hover, headlines, bullet headlines and their markers (separate from headlines, v1.2.5), borders, dividers, icons, focus outline, header and menu, dropdowns, ticker, section titles, shortcut tiles, bands, cards, badges, overlays, footer and copyright strip, and desktop-only / phone-only colours |
| Typography | Primary, secondary, Hindi and English fonts (bundled or system fonts; optional uploaded `.woff2`/`.woff` from your Media Library — no external font service), body size / weight / line height / letter spacing, branding, menu, headlines, article title and body, labels, metadata, excerpts, section headings |
| Header | Layout preset (original, compact, spacious, centred), height, padding, logo size and alignment, branding text position, tagline, search style, skyline, top bar, background, border, shadow, sticky behaviour and hide-on-scroll |
| Navigation | Style preset (original, standard, compact, centred), height, item spacing, alignment, border, active indicator, hover effect, sticky, dropdown width / spacing / shadow / radius / arrows, mobile menu style, icon and animation |
| Breaking News | Height, label width / padding / size / style, headline size and weight, border, animation (slide in four directions, fade, zoom, flip, blur, bounce, reveal from the left, continuous scroll with its own speed, none) and duration, label effect (blinking dot, pulse), arrows. Headlines still come from *News Portal → Breaking News* |
| Homepage Layout | Gaps between rows and columns, band padding, column dividers, and a link to the Homepage Layout manager, where each section now also has a subtitle, *Show on* (all / desktop & tablet / phones), extra spacing, background colour, heading style, grid columns, thumbnail position and maximum width |
| News Sections | Section heading style (original, underlined, accent border, minimal), icons, “more” links; **Video**: title, icon, background, heading style, player/thumbnail ratio, fit, play button size / shape / position, title size and weight, dates, layout, count; **Vishesh**: title, icon, background, heading style, Facebook image ratio and fit, space around Facebook images (blurred, white or plain dark, v1.2.5), post thumbnail ratio, image width, text position, headline size, dates, source label, layout, count, latest Facebook post (featured card or small row), post text and “Facebook पर देखें” link; **Video & Vishesh row**: column proportions, image-to-headline spacing, headline size |
| News Cards | Preset (original editorial, compact, image-focused, minimal), thumbnail position and width, padding, spacing, corner radius, border, shadow, hover, headline weight and line limit, date, author, badge, excerpt, metadata, view counts |
| Images and Media | Ratios for featured, supporting, category, gallery images; editorial fit and focus point; radius, border, hover, overlay strength, lazy loading. YouTube frames are never cropped (other player ratios show the complete frame), Facebook images stay complete unless you choose otherwise |
| Sidebar | Design (editorial or classic), visibility per page type and on tablets/phones, position, width, gap, sticky, background, how YouTube videos appear; widget spacing, padding, corner radius, frame, background, border colour, heading style / marker / size / colour, text, link and accent colours, list arrows (no new sidebars) |
| Buttons and Links | Shape (square, slightly rounded, pill), height, padding, border, font size and weight, colours, hover colours, transition, icon size and position, link underline |
| Footer | Layout preset, padding, spacing, logo size, social icon size, columns, text size, colours, copyright strip; newsletter, RSS and “Powered by” visibility. Footer text and links stay in News Portal and Menus |
| Mobile Design | Phone-only header height, logo, branding size, menu style, category bar, body and headline sizes, line height, section gap, card padding, thumbnail width and ratio, side margin, footer padding, bottom navigation height / icon / label size, and hiding the ticker, shortcuts, category bar, gallery, banner, skyline or tagline on phones. Never affects desktop |
| Backgrounds and Decorations | Page background colour, image (from your Media Library) with position / repeat / size, subtle gradients, content-area background, band colours and patterns, decorative top border, divider style |
| Global Layout | Site layout on computers: full width (default) or boxed, with box width, colour outside the box, space above and below, and box edge (v1.2.6); maximum width, article text width, side padding, section / column / row gaps, band, header, footer and card spacing, page padding — per device |
| Custom CSS | Advanced CSS loaded after the theme styles (users with the *edit CSS* capability only). HTML and scripts are removed; there is no JavaScript field |
| Presets and Backup | Component presets (header, navigation, cards, section headings, buttons) and a link to Presets & Backup |

**Devices.** Sizes have separate Desktop (1024px and wider), Tablet (768–1023px) and Phone (up to 767px) values; an empty value keeps the original. The field for the device being previewed is highlighted, and clicking a device label switches the preview.

**Resets.** Every size field has a *Default* link, every Customizer section has *Reset this section*, and the dashboard has *Reset panel* and *Reset everything to the original design* (a backup is saved first).

**Presets.** A component preset changes only that component's settings and asks before replacing values you customised. You can keep editing afterwards.

**Warnings.** Low colour contrast (WCAG ratios), very small text, small tap targets, cropped Facebook images, removed link underlines and disabled lazy loading are reported in the Customizer and on the dashboard. Your choice is always kept.

**Presets & Backup** (Advercio Theme → Presets & Backup):

- **Export** downloads the appearance settings, brand colours and custom CSS as JSON. It holds no content, passwords or tokens.
- **Import** shows a summary (including how many unknown or invalid values were rejected) and changes nothing until you press *Import now*; choose *Replace* or *Merge*. Only known appearance keys are accepted, every value is validated, and no other WordPress setting is touched.
- **Backups**: the ten newest are kept; one is taken automatically before every reset, import, restore and preset. Restore, download, delete, or save a backup as a preset.
- **My presets**: save the current look under a name and apply it later.

**Performance.** Only customised settings produce CSS. It is generated once, cached, and printed as one small inline `<style>` after the theme styles; the cache is rebuilt automatically when a setting, a homepage section option or the theme version changes. With nothing customised, no extra CSS is printed. The Customizer scripts load only in the admin.

## Social media feeds (v1.1.0)

**Appearance → Social Media Feeds** (screen title *Advercio Social Media Feeds*, administrators only). It has three tabs: YouTube, Facebook and Activity log. Each source tab shows its status, the channel or Page, the newest item, the last sync, the next automatic check and the last error, with **Refresh now** and **Test connection** buttons.

How it works:

- The newest YouTube video goes into the homepage **Video** section, as the first card. The newest Facebook post goes into the **Vishesh (special)** section, as the first card. The other cards in those sections are WordPress posts, as before. The section is never duplicated, and the item count stays the same.
- When Video and Vishesh share a homepage row on their own (v1.2.1), they fill it as two balanced columns. The Facebook post is then a featured card: the complete image across the column, headline, date, source icon and a **Facebook पर देखें** link. A text-only post gets a text card. Rows with a third section (such as the campaign banner) keep the earlier layout. Adjust it in **Customizer → News Sections → Video & Vishesh row** and **Vishesh section → Latest Facebook post**.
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
- Article template: breadcrumbs, category, headline, subtitle, author, published & updated dates, reading time, featured image + caption, share links (no third-party scripts), tags, author box, previous/next, related posts (a balanced grid with no lone card; count and layout in Customizer → News Cards → Related news), comments, sidebar.
- Category, tag, author, date, search, page and 404 templates with empty states and pagination.
- Ads: header, homepage top, between sections, sidebar, article top/middle/bottom, mobile — per-device visibility, rendered at most once per page.
- View counts only from a real provider (Post Views Counter or the `advercio_np_post_views` filter). Never estimated.
- Bundled Noto Sans Devanagari (variable, OFL) — no external font requests.
- Automatic YouTube video and Facebook Page post in the Video and Vishesh sections (v1.1.0), cached and refreshed in the background.
- Appearance & layout customizer (v1.2.0): 17 panels with live preview per device, presets, backups and JSON import/export.
- Advercio Visual Builder / Story Studio / SEO integration points (see [ARCHITECTURE.md](ARCHITECTURE.md)).

## Development

See [TESTING.md](TESTING.md) for the local WordPress staging setup and test commands, [ARCHITECTURE.md](ARCHITECTURE.md) for structure and hooks, and [DEVELOPMENT_STATUS.md](DEVELOPMENT_STATUS.md) for what's done and next.

## Licence

GPL-2.0-or-later. Bundled font: Noto Sans Devanagari, SIL Open Font License 1.1 (`assets/fonts/OFL-noto-sans-devanagari.txt`).
