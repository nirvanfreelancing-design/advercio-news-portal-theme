=== Advercio News Portal Theme ===
Contributors: advercio
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Advercio News Portal Theme — Powered by Advercio. A Hindi-first news portal theme for VSK Awadh.

== Description ==
Configurable homepage (featured slider, breaking ticker, category shortcuts, category sections, video, gallery, special content, campaign banner), complete article and archive templates, advertisement placements and Advercio ecosystem integration points. All content is drawn dynamically from WordPress, plus the latest YouTube video and Facebook Page post when those feeds are configured.

Configure under Appearance → News Portal; change the look under Advercio Theme → Theme Customizer. See README.md for full documentation.

== Copyright ==
Advercio News Portal Theme, (C) 2026 Advercio, GPLv2 or later.
Noto Sans Devanagari, (C) 2022 The Noto Project Authors, SIL Open Font License 1.1.
Icons: original to this theme, GPLv2 or later.

== Changelog ==
= 1.2.6 =
* New boxed site layout (Customizer → Global Layout → Site layout (boxed)): on computers the site sits in a centred white box on a light grey background. Box width, outside colour, space above and below, and box edge are adjustable. Tablets and phones keep the full width.

= 1.2.5 =
* The Customizer headline colour no longer changes the points listed under a lead story. New colours for those points and for their bullet markers (Colors → Text, links, borders & icons).
* Vishesh: new "Space around Facebook images" setting: white or plain dark instead of a blurred copy of the image.

= 1.2.4 =
* Breaking-news ticker: six new animations in Customizer → Breaking News → Motion & controls: zoom in, flip, blur into focus, drop in with a bounce, reveal from the left, and continuous scroll (all headlines move in one line; pauses on hover, keyboard focus or the pause button; adjustable speed).
* New ticker label effect: blinking "live" dot or gentle pulse.
* Reduced-motion visitors keep an instant switch and no moving effects.

= 1.2.3 =
* The page stays white when a visitor's browser or phone uses dark mode: the theme now declares itself light-only (color-scheme "only light"), so automatic dark modes for websites no longer invert it. Form fields stay light too.
* The page background is set on both html and body (--anp-page-bg, white); the Customizer page-background colours set it.

= 1.2.2 =
* Article pages: the sidebar stays in view through the whole article, previous/next links, related news and comments (a sidebar taller than the screen scrolls until its end is visible, then stays). It never covers the footer.
* Related news (संबंधित ख़बरें) is a balanced grid: 4 in one row, 6 or 8 in full rows, two per row on narrow screens. No lone card in a row. Customizer → News Cards → Related news sets the count and layout.
* Advercio: Video widget: several Video widgets never show the same video, and the new “Shuffle” setting shows a different recent video on each visit.

= 1.2.1 =
* Balanced homepage Video & Vishesh row: when the two share a row on their own, they fill it as two equal columns. The latest Facebook post becomes a featured card (complete image, headline, date, source, “Facebook पर देखें” link); text-only posts get a text card. New Customizer → News Sections → Video & Vishesh row settings.
* Rows with a third section (such as the campaign banner) are unchanged; the YouTube and Facebook fetching is unchanged.

= 1.2.0 =
* Advanced appearance & layout customizer: 17 panels in the WordPress Customizer with live preview and separate desktop, tablet and phone values (colours, typography, header, navigation, breaking news, homepage layout, sections, cards, media, sidebar, buttons, footer, mobile, backgrounds, layout, custom CSS, presets).
* New admin menu Advercio Theme → Theme Customizer and Presets & Backup (JSON export/import with confirmation, backups, restore, saved presets).
* Component presets for header, navigation, cards, section headings and buttons; accessibility warnings for low contrast and very small text.
* Homepage sections gain subtitle, device visibility, spacing, background, heading style, columns and thumbnail options.
* Redesigned article sidebar: editorial widget cards, matching headings, search with a Hindi placeholder, YouTube videos as a thumbnail with a play button, link lists with arrows, and new Video, News list and Social links widgets. Customizer → Sidebar → Classic keeps the previous look.
* Apart from the sidebar, the original VSK Awadh design remains the default: nothing changes until a setting is customised.

= 1.1.1 =
* Video section shows the complete 16:9 video frame (YouTube thumbnails, Shorts and the inline player) on desktop and mobile.
* Vishesh Facebook card shows the complete image for landscape, square and portrait posts.
* Gallery tiles follow 16:9; image campaign banners in the grid are no longer cropped.

= 1.1.0 =
* Automatic YouTube channel feed (public RSS, no API key) in the homepage Video section.
* Facebook Page posts via the Meta Graph API in the Vishesh (special) section.
* New admin screen Appearance → Social Media Feeds: status, Refresh now, Test connection, log, fallback settings.
* Cached results refreshed by WP-Cron with retry; previous content kept when a fetch fails; tokens never shown on the front end.

= 1.0.0 =
* Visual implementation matched to the VSK Awadh desktop and mobile reference designs (measured geometry, verified by automated visual tests).
* Text wordmark logo, brand-colour social icons, solid category icons, menu item icons and highlighted end items, campaign text box, compact navy footer.
* New homepage widths (quarter, narrow/wide third) on a 24-column grid; lead + bullet headlines layout; video, special and campaign sections can share a row.

= 0.1.0 =
* First functional build.
