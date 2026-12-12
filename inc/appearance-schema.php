<?php
/**
 * Appearance & layout customizer (v1.2.0): panels, settings schema, presets.
 *
 * Every appearance setting is declared once here. The schema drives the
 * Customizer controls, sanitisation, import validation and CSS generation.
 * An empty value always means "keep the original theme design", so a site
 * that never customises anything renders exactly as before.
 *
 * Setting definition keys:
 *   panel, section, label, description
 *   type        color | size | number | select | toggle | url | font_file
 *   unit        px | % | ms | em | '' (size/number)
 *   min/max/step
 *   responsive  true → three stored keys: {key}, {key}_tablet, {key}_mobile
 *               (desktop ≥1024px, tablet 768–1023px, mobile ≤767px)
 *   device      all (default) | desktop | mobile — scope of a non-responsive value
 *   rules       list of array( selector, property [, template with {v}] )
 *   choices     select: value => label ('' = theme default, always present)
 *   css         select/toggle: value => array( selector => declarations )
 *   markup      true → changes PHP output (Customizer reloads the preview)
 *   warn        array( 'below' => n | 'above' => n, 'message' => string )
 *   original    the theme's original value, shown as a hint and used for contrast checks
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Panels and their sections, in display order.
 *
 * @return array<string,array{title:string,description:string,sections:array<string,string>}>
 */
function advercio_np_ap_panels() {
	return array(
		'colors'      => array(
			'title'       => __( 'Colors', 'advercio-news-portal-theme' ),
			'description' => __( 'Brand colours, text, links, header, sections, cards, buttons, footer and mobile colours.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'colors_brand'    => __( 'Brand & base colours', 'advercio-news-portal-theme' ),
				'colors_text'     => __( 'Text, links, borders & icons', 'advercio-news-portal-theme' ),
				'colors_header'   => __( 'Header & navigation colours', 'advercio-news-portal-theme' ),
				'colors_sections' => __( 'Section & ticker colours', 'advercio-news-portal-theme' ),
				'colors_cards'    => __( 'Card, badge & overlay colours', 'advercio-news-portal-theme' ),
				'colors_footer'   => __( 'Footer colours', 'advercio-news-portal-theme' ),
				'colors_devices'  => __( 'Desktop- and mobile-only colours', 'advercio-news-portal-theme' ),
			),
		),
		'typography'  => array(
			'title'       => __( 'Typography', 'advercio-news-portal-theme' ),
			'description' => __( 'Fonts, sizes, weights and line heights for desktop, tablet and mobile.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'typo_global'   => __( 'Fonts & body text', 'advercio-news-portal-theme' ),
				'typo_header'   => __( 'Header & navigation text', 'advercio-news-portal-theme' ),
				'typo_news'     => __( 'Headlines, articles & metadata', 'advercio-news-portal-theme' ),
				'typo_sections' => __( 'Section headings', 'advercio-news-portal-theme' ),
			),
		),
		'header'      => array(
			'title'       => __( 'Header', 'advercio-news-portal-theme' ),
			'description' => __( 'Header layout, logo, branding, search, decoration and scroll behaviour.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'header_layout'   => __( 'Layout & size', 'advercio-news-portal-theme' ),
				'header_branding' => __( 'Logo & branding', 'advercio-news-portal-theme' ),
				'header_elements' => __( 'Search, skyline & top bar', 'advercio-news-portal-theme' ),
				'header_behavior' => __( 'Background, border & sticky behaviour', 'advercio-news-portal-theme' ),
			),
		),
		'navigation'  => array(
			'title'       => __( 'Navigation', 'advercio-news-portal-theme' ),
			'description' => __( 'Main menu bar, dropdowns and the mobile menu.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'nav_bar'      => __( 'Menu bar', 'advercio-news-portal-theme' ),
				'nav_dropdown' => __( 'Dropdown menus', 'advercio-news-portal-theme' ),
				'nav_mobile'   => __( 'Mobile menu', 'advercio-news-portal-theme' ),
			),
		),
		'ticker'      => array(
			'title'       => __( 'Breaking News', 'advercio-news-portal-theme' ),
			'description' => __( 'Appearance and motion of the breaking-news ticker. Headlines still come from the Breaking News settings.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'ticker_style'  => __( 'Ticker style', 'advercio-news-portal-theme' ),
				'ticker_motion' => __( 'Motion & controls', 'advercio-news-portal-theme' ),
			),
		),
		'homepage'    => array(
			'title'       => __( 'Homepage Layout', 'advercio-news-portal-theme' ),
			'description' => __( 'Spacing between homepage sections. Order, visibility, titles, subtitles, counts and per-section styling are edited in the Homepage Layout manager.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'home_layout' => __( 'Homepage spacing & sections', 'advercio-news-portal-theme' ),
			),
		),
		'sections'    => array(
			'title'       => __( 'News Sections', 'advercio-news-portal-theme' ),
			'description' => __( 'Section headings, the Video section, the Vishesh section and the row they share.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'sections_heading' => __( 'Section headings', 'advercio-news-portal-theme' ),
				'sections_video'   => __( 'Video section', 'advercio-news-portal-theme' ),
				'sections_special' => __( 'Vishesh section', 'advercio-news-portal-theme' ),
				'sections_pair'    => __( 'Video & Vishesh row', 'advercio-news-portal-theme' ),
			),
		),
		'cards'       => array(
			'title'       => __( 'News Cards', 'advercio-news-portal-theme' ),
			'description' => __( 'Card presets, spacing, borders, headlines and what each card shows.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'cards_style'   => __( 'Card style', 'advercio-news-portal-theme' ),
				'cards_content' => __( 'Headlines & card content', 'advercio-news-portal-theme' ),
				'cards_related' => __( 'Related news (article pages)', 'advercio-news-portal-theme' ),
			),
		),
		'media'       => array(
			'title'       => __( 'Images and Media', 'advercio-news-portal-theme' ),
			'description' => __( 'Image ratios, fitting, borders and effects. YouTube frames always stay complete; Facebook images are shown complete.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'media_ratios' => __( 'Image ratios', 'advercio-news-portal-theme' ),
				'media_style'  => __( 'Fit, borders & effects', 'advercio-news-portal-theme' ),
			),
		),
		'sidebar'     => array(
			'title'       => __( 'Sidebar', 'advercio-news-portal-theme' ),
			'description' => __( 'The sidebar on articles and archives (shown when it contains widgets).', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'sidebar_layout'  => __( 'Sidebar layout', 'advercio-news-portal-theme' ),
				'sidebar_widgets' => __( 'Widgets', 'advercio-news-portal-theme' ),
			),
		),
		'buttons'     => array(
			'title'       => __( 'Buttons and Links', 'advercio-news-portal-theme' ),
			'description' => __( 'Buttons (campaign, newsletter, general) and text links.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'buttons_style' => __( 'Buttons', 'advercio-news-portal-theme' ),
				'buttons_links' => __( 'Links', 'advercio-news-portal-theme' ),
			),
		),
		'footer'      => array(
			'title'       => __( 'Footer', 'advercio-news-portal-theme' ),
			'description' => __( 'Footer layout, colours, spacing and optional elements. Footer text and links stay in the News Portal settings and Menus.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'footer_layout' => __( 'Footer layout & spacing', 'advercio-news-portal-theme' ),
				'footer_colors' => __( 'Footer colours', 'advercio-news-portal-theme' ),
			),
		),
		'mobile'      => array(
			'title'       => __( 'Mobile Design', 'advercio-news-portal-theme' ),
			'description' => __( 'Phone-only settings (screens up to 767px). They never change the desktop design.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'mobile_header'  => __( 'Mobile header & menu', 'advercio-news-portal-theme' ),
				'mobile_content' => __( 'Mobile text, cards & spacing', 'advercio-news-portal-theme' ),
				'mobile_nav'     => __( 'Bottom navigation', 'advercio-news-portal-theme' ),
				'mobile_visible' => __( 'Show or hide on phones', 'advercio-news-portal-theme' ),
			),
		),
		'backgrounds' => array(
			'title'       => __( 'Backgrounds and Decorations', 'advercio-news-portal-theme' ),
			'description' => __( 'Page and section backgrounds, background images, gradients, dividers and decorations.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'bg_page'     => __( 'Page background', 'advercio-news-portal-theme' ),
				'bg_sections' => __( 'Sections & decorations', 'advercio-news-portal-theme' ),
			),
		),
		'layout'      => array(
			'title'       => __( 'Global Layout', 'advercio-news-portal-theme' ),
			'description' => __( 'Widths, padding and gaps for desktop, tablet and mobile.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'layout_site'    => __( 'Site layout (boxed)', 'advercio-news-portal-theme' ),
				'layout_widths'  => __( 'Widths', 'advercio-news-portal-theme' ),
				'layout_spacing' => __( 'Spacing', 'advercio-news-portal-theme' ),
			),
		),
		'custom_css'  => array(
			'title'       => __( 'Custom CSS', 'advercio-news-portal-theme' ),
			'description' => __( 'Advanced: your own CSS, loaded after the theme styles.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'custom_css' => __( 'Custom CSS (advanced)', 'advercio-news-portal-theme' ),
			),
		),
		'presets'     => array(
			'title'       => __( 'Presets and Backup', 'advercio-news-portal-theme' ),
			'description' => __( 'Ready-made styles for headers, navigation, cards, section headings and buttons; saved configurations; backup, import and export.', 'advercio-news-portal-theme' ),
			'sections'    => array(
				'presets_apply'  => __( 'Apply a preset', 'advercio-news-portal-theme' ),
				'presets_backup' => __( 'Backup, import & export', 'advercio-news-portal-theme' ),
			),
		),
	);
}

/**
 * Font stacks offered in the typography panel. Only locally available or
 * bundled fonts: no request to an external font service is ever made.
 *
 * @return array<string,array{label:string,stack:string}>
 */
function advercio_np_ap_fonts() {
	return array(
		'noto'       => array( 'label' => __( 'Noto Sans Devanagari (bundled with the theme)', 'advercio-news-portal-theme' ), 'stack' => '"Noto Sans Devanagari", "Nirmala UI", "Mangal", system-ui, sans-serif' ),
		'system-dev' => array( 'label' => __( 'System Hindi font (Nirmala UI / Mangal / Kohinoor)', 'advercio-news-portal-theme' ), 'stack' => '"Nirmala UI", "Mangal", "Kohinoor Devanagari", "Noto Sans Devanagari", sans-serif' ),
		'system'     => array( 'label' => __( 'System sans-serif (Segoe UI / Roboto / San Francisco)', 'advercio-news-portal-theme' ), 'stack' => 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif' ),
		'arial'      => array( 'label' => 'Arial / Helvetica', 'stack' => 'Arial, Helvetica, sans-serif' ),
		'verdana'    => array( 'label' => 'Verdana / Tahoma', 'stack' => 'Verdana, Tahoma, Geneva, sans-serif' ),
		'serif'      => array( 'label' => __( 'Serif (Georgia / Times)', 'advercio-news-portal-theme' ), 'stack' => 'Georgia, "Times New Roman", "Noto Serif Devanagari", serif' ),
		'custom'     => array( 'label' => __( 'Uploaded font file (set below)', 'advercio-news-portal-theme' ), 'stack' => '"Advercio Custom", "Noto Sans Devanagari", sans-serif' ),
	);
}

/**
 * Ratio choices used by several media settings.
 *
 * @param bool $natural Offer "natural".
 * @return array<string,string>
 */
function advercio_np_ap_ratio_choices( $natural = false ) {
	$c = array(
		''      => __( 'Theme default', 'advercio-news-portal-theme' ),
		'16/9'  => '16 : 9',
		'3/2'   => '3 : 2',
		'4/3'   => '4 : 3',
		'1/1'   => '1 : 1 (square)',
		'2/1'   => '2 : 1',
		'5/2'   => '5 : 2',
		'21/9'  => '21 : 9',
	);
	if ( $natural ) {
		$c['natural'] = __( 'Natural (each image keeps its own shape)', 'advercio-news-portal-theme' );
	}
	return $c;
}

/**
 * The appearance settings schema (cached per request).
 *
 * @return array<string,array>
 */
function advercio_np_ap_schema() {
	static $s = null;
	if ( null !== $s ) {
		return $s;
	}
	$s = array();

	$def = static function ( $c ) {
		return __( 'Theme default', 'advercio-news-portal-theme' ) . ( $c ? ' (' . $c . ')' : '' );
	};
	// Helpers: color, size and select definitions.
	$color = static function ( $section, $label, $rules, $original = '', $extra = array() ) {
		return array_merge( array( 'section' => $section, 'label' => $label, 'type' => 'color', 'rules' => $rules, 'original' => $original ), $extra );
	};
	$size = static function ( $section, $label, $min, $max, $rules, $extra = array() ) {
		return array_merge( array( 'section' => $section, 'label' => $label, 'type' => 'size', 'unit' => 'px', 'min' => $min, 'max' => $max, 'step' => 1, 'rules' => $rules, 'responsive' => true ), $extra );
	};
	$select = static function ( $section, $label, $choices, $css, $extra = array() ) use ( $def ) {
		$choices = array( '' => $def( '' ) ) + $choices;
		return array_merge( array( 'section' => $section, 'label' => $label, 'type' => 'select', 'choices' => $choices, 'css' => $css ), $extra );
	};
	$toggle = static function ( $section, $label, $choices, $css, $extra = array() ) use ( $def ) {
		$choices = array( '' => $def( '' ) ) + $choices;
		return array_merge( array( 'section' => $section, 'label' => $label, 'type' => 'select', 'choices' => $choices, 'css' => $css ), $extra );
	};
	$show_hide = array(
		'show' => __( 'Show', 'advercio-news-portal-theme' ),
		'hide' => __( 'Hide', 'advercio-news-portal-theme' ),
	);
	$hide_only = array( 'hide' => __( 'Hide', 'advercio-news-portal-theme' ) );
	$fonts     = array();
	foreach ( advercio_np_ap_fonts() as $k => $f ) {
		$fonts[ $k ] = $f['label'];
	}
	$small_text = array( 'below' => 12, 'message' => __( 'Text smaller than 12px is hard to read for many visitors.', 'advercio-news-portal-theme' ) );

	/* ---------------------------------------------------------------- Colors */
	$s['color_link']         = $color( 'colors_text', __( 'Link colour (article text)', 'advercio-news-portal-theme' ), array( array( '.entry-content a', 'color' ) ), '#ED7015' );
	$s['color_link_hover']   = $color( 'colors_text', __( 'Link hover colour', 'advercio-news-portal-theme' ), array( array( 'a:hover, .anp-card__title a:hover, .anp-section-head__more:hover, .anp-footer a:hover', 'color' ), array( '.entry-content a:hover', 'color' ) ), '#ED7015' );
	// v1.2.5: the headline colour no longer reaches the bullet list (the points under a lead story); it has its own setting.
	$s['color_heading']      = $color( 'colors_text', __( 'Headline colour', 'advercio-news-portal-theme' ), array( array( '.anp-card__title, .anp-article__title', 'color' ), array( '.anp-card--bullet .anp-card__title', 'color', 'var(--anp-bullet-title, var(--anp-text))' ) ), '#17212B', array( 'description' => __( 'News cards and article titles. The points listed under a lead story keep their own colour (next setting).', 'advercio-news-portal-theme' ) ) );
	$s['color_bullet_title'] = $color( 'colors_text', __( 'News list points (bullet headlines)', 'advercio-news-portal-theme' ), array( array( ':root', '--anp-bullet-title' ), array( '.anp-card--bullet .anp-card__title', 'color', 'var(--anp-bullet-title)' ) ), '#17212B', array( 'description' => __( 'The short headlines listed under the lead story in category sections. Not changed by the headline colour.', 'advercio-news-portal-theme' ) ) );
	$s['color_bullet_marker'] = $color( 'colors_text', __( 'Bullet point markers', 'advercio-news-portal-theme' ), array( array( '.anp-card--bullet::before', 'background' ) ), '#ED7015', array( 'description' => __( 'The small squares in front of those points.', 'advercio-news-portal-theme' ) ) );
	$s['color_meta']         = $color( 'colors_text', __( 'Metadata colour (dates, bylines)', 'advercio-news-portal-theme' ), array( array( '.anp-meta, .anp-byline, .anp-breadcrumbs', 'color' ) ), '#68717D' );
	$s['color_border']       = $color( 'colors_text', __( 'Border colour', 'advercio-news-portal-theme' ), array( array( ':root', '--anp-border' ) ), '#E3E6EA' );
	$s['color_divider']      = $color( 'colors_text', __( 'Column divider colour (homepage)', 'advercio-news-portal-theme' ), array( array( '.anp-home-grid > .anp-has-divider::before', 'background' ) ), '#E6E8EB' );
	$s['color_icon']         = $color( 'colors_text', __( 'Icon colour (section & shortcut icons)', 'advercio-news-portal-theme' ), array( array( '.anp-section-head__icon, .anp-shortcut__icon, .anp-footer__contact .anp-icon', 'color' ) ), '#ED7015' );
	$s['color_focus']        = $color( 'colors_text', __( 'Keyboard focus outline', 'advercio-news-portal-theme' ), array( array( ':focus-visible', 'outline-color' ) ), '#ED7015', array( 'description' => __( 'Keep this clearly visible: keyboard users rely on it.', 'advercio-news-portal-theme' ) ) );

	$s['color_topbar_bg']    = $color( 'colors_header', __( 'Top bar background', 'advercio-news-portal-theme' ), array( array( '.anp-topbar', 'background' ) ), '#FFFFFF' );
	$s['color_topbar_text']  = $color( 'colors_header', __( 'Top bar text', 'advercio-news-portal-theme' ), array( array( '.anp-topbar', 'color' ) ), '#17212B' );
	$s['color_header_bg']    = $color( 'colors_header', __( 'Header (masthead) background', 'advercio-news-portal-theme' ), array( array( '.anp-masthead', 'background' ) ), '#FFFFFF' );
	$s['color_brand_title']  = $color( 'colors_header', __( 'Branding title', 'advercio-news-portal-theme' ), array( array( '.anp-brand__title', 'color' ) ), '#A51D16' );
	$s['color_brand_tag']    = $color( 'colors_header', __( 'Branding tagline', 'advercio-news-portal-theme' ), array( array( '.anp-brand__tagline, .anp-brand:hover .anp-brand__tagline', 'color' ) ), '#142B45' );
	$s['color_nav_bg']       = $color( 'colors_header', __( 'Menu bar background', 'advercio-news-portal-theme' ), array( array( '.anp-primary-nav, .anp-catbar', 'background' ) ), '#142B45' );
	$s['color_nav_text']     = $color( 'colors_header', __( 'Menu text', 'advercio-news-portal-theme' ), array( array( '.anp-menu > li > a, .anp-submenu-toggle, .anp-catbar__menu a, .anp-menu > li > a:hover, .anp-menu > li:focus-within > a', 'color' ) ), '#FFFFFF' );
	$s['color_nav_hover_bg'] = $color( 'colors_header', __( 'Menu hover background', 'advercio-news-portal-theme' ), array( array( '.anp-menu > li > a:hover, .anp-menu > li:focus-within > a', 'background' ) ), '' );
	$s['color_nav_active']   = $color( 'colors_header', __( 'Active menu item text', 'advercio-news-portal-theme' ), array( array( '.anp-menu > li.is-active:not(.anp-menu-home) > a, .anp-menu > li.current-menu-item:not(.anp-menu-home) > a, .anp-catbar__menu .is-active:not(.anp-menu-home) > a', 'color' ) ), '#FFC08F' );
	$s['color_nav_home']     = $color( 'colors_header', __( 'Home button & highlighted items', 'advercio-news-portal-theme' ), array( array( '.anp-menu > li.anp-menu-home > a, .anp-catbar__menu .anp-menu-home > a, .anp-menu > li.anp-highlight > a, .anp-catbar__menu .anp-highlight > a', 'background' ) ), '#ED7015' );
	$s['color_dropdown_bg']  = $color( 'colors_header', __( 'Dropdown background', 'advercio-news-portal-theme' ), array( array( '.anp-menu .sub-menu', 'background' ) ), '#FFFFFF' );
	$s['color_dropdown_text'] = $color( 'colors_header', __( 'Dropdown text', 'advercio-news-portal-theme' ), array( array( '.anp-menu .sub-menu a', 'color' ) ), '#17212B' );
	$s['color_dropdown_hover'] = $color( 'colors_header', __( 'Dropdown hover text', 'advercio-news-portal-theme' ), array( array( '.anp-menu .sub-menu a:hover, .anp-menu .sub-menu .is-active > a', 'color' ) ), '#ED7015' );

	$s['color_section_title'] = $color( 'colors_sections', __( 'Section title', 'advercio-news-portal-theme' ), array( array( '.anp-section-head__title', 'color' ) ), '#A51D16' );
	$s['color_section_rule']  = $color( 'colors_sections', __( 'Section heading rule', 'advercio-news-portal-theme' ), array( array( '.anp-section-head', 'border-bottom-color' ) ), '#E6E1DC' );
	$s['color_section_more']  = $color( 'colors_sections', __( '“More” link', 'advercio-news-portal-theme' ), array( array( '.anp-section-head__more', 'color' ) ), '#17212B' );
	$s['color_ticker_bg']     = $color( 'colors_sections', __( 'Ticker background', 'advercio-news-portal-theme' ), array( array( ':root', '--anp-ticker-bg' ) ), '#F1F2F4' );
	$s['color_ticker_label_bg'] = $color( 'colors_sections', __( 'Ticker label background', 'advercio-news-portal-theme' ), array( array( '.anp-ticker__label', 'background' ) ), '#A51D16' );
	$s['color_ticker_label']  = $color( 'colors_sections', __( 'Ticker label text', 'advercio-news-portal-theme' ), array( array( '.anp-ticker__label', 'color' ) ), '#FFFFFF' );
	$s['color_ticker_text']   = $color( 'colors_sections', __( 'Ticker headlines', 'advercio-news-portal-theme' ), array( array( '.anp-ticker__item a, .anp-ticker__btn', 'color' ) ), '#17212B' );
	$s['color_shortcut_bg']   = $color( 'colors_sections', __( 'Shortcut tile background', 'advercio-news-portal-theme' ), array( array( '.anp-shortcut', 'background' ) ), '#FCEFE4' );
	$s['color_shortcut_text'] = $color( 'colors_sections', __( 'Shortcut tile label', 'advercio-news-portal-theme' ), array( array( '.anp-shortcut__label', 'color' ) ), '#142B45' );
	$s['color_band_light']    = $color( 'colors_sections', __( '“Light grey band” section background', 'advercio-news-portal-theme' ), array( array( '.anp-bg--light', 'background' ) ), '#F7F8FA' );
	$s['color_band_navy']     = $color( 'colors_sections', __( '“Navy band” section background', 'advercio-news-portal-theme' ), array( array( '.anp-bg--navy', 'background' ) ), '#142B45' );

	$s['color_card_bg']      = $color( 'colors_cards', __( 'Card background', 'advercio-news-portal-theme' ), array( array( '.anp-special .anp-card--grid, .anp-card--row, .anp-card--grid', 'background-color' ) ), '' );
	$s['color_card_border']  = $color( 'colors_cards', __( 'Card divider lines', 'advercio-news-portal-theme' ), array( array( '.anp-card--row, .anp-card--archive, .anp-featured__side .anp-card--row + .anp-card--row', 'border-color' ) ), '#E3E6EA' );
	$s['color_badge_bg']     = $color( 'colors_cards', __( 'Category badge background', 'advercio-news-portal-theme' ), array( array( ':root', '--anp-badge' ) ), '#D7261E' );
	$s['color_badge_text']   = $color( 'colors_cards', __( 'Category label text (text badges)', 'advercio-news-portal-theme' ), array( array( '.anp-badge--text', 'color' ) ), '#ED7015' );
	$s['color_overlay']      = $color( 'colors_cards', __( 'Image overlay colour (slider & video captions)', 'advercio-news-portal-theme' ), array( array( '.anp-slide__media::after', 'background', 'linear-gradient(to top, color-mix(in srgb, {v} 92%, transparent) 0%, color-mix(in srgb, {v} 60%, transparent) 35%, transparent 62%)' ), array( '.anp-player__caption, .anp-card--overlay .anp-card__overlay', 'background', 'linear-gradient(to top, color-mix(in srgb, {v} 88%, transparent), transparent)' ) ), '#08121F' );
	$s['color_play_bg']      = $color( 'colors_cards', __( 'Video play button', 'advercio-news-portal-theme' ), array( array( '.anp-player__play', 'background' ) ), '' );

	$s['color_footer_bg']      = $color( 'colors_footer', __( 'Footer background', 'advercio-news-portal-theme' ), array( array( '.anp-footer', 'background' ) ), '#142B45' );
	$s['color_footer_text']    = $color( 'colors_footer', __( 'Footer text', 'advercio-news-portal-theme' ), array( array( '.anp-footer', 'color' ) ), '#C9D2DC' );
	$s['color_footer_heading'] = $color( 'colors_footer', __( 'Footer headings & title', 'advercio-news-portal-theme' ), array( array( '.anp-footer__heading, .anp-footer__title, .anp-footer__brand, .anp-wordmark--footer .anp-wordmark__primary, .anp-wordmark--footer .anp-wordmark__secondary', 'color' ) ), '#FFFFFF' );
	$s['color_footer_link']    = $color( 'colors_footer', __( 'Footer links', 'advercio-news-portal-theme' ), array( array( '.anp-footer__menu a, .anp-footer__legal a, .anp-social--footer a', 'color' ) ), '#C9D2DC' );
	$s['color_footer_hover']   = $color( 'colors_footer', __( 'Footer link hover', 'advercio-news-portal-theme' ), array( array( '.anp-footer a:hover, .anp-social--footer a:hover', 'color' ) ), '#ED7015' );
	$s['color_footer_strip_bg'] = $color( 'colors_footer', __( 'Copyright strip background', 'advercio-news-portal-theme' ), array( array( '.anp-footer__bottom', 'background' ) ), '#0E2036' );
	$s['color_footer_strip']   = $color( 'colors_footer', __( 'Copyright strip text', 'advercio-news-portal-theme' ), array( array( '.anp-footer__bottom', 'color' ) ), '#C9D2DC' );

	$s['color_desktop_page_bg'] = $color( 'colors_devices', __( 'Page background — desktop only', 'advercio-news-portal-theme' ), array( array( ':root', '--anp-page-bg' ) ), '#FFFFFF', array( 'device' => 'desktop' ) );
	$s['color_desktop_header']  = $color( 'colors_devices', __( 'Header background — desktop only', 'advercio-news-portal-theme' ), array( array( '.anp-masthead', 'background' ) ), '#FFFFFF', array( 'device' => 'desktop' ) );
	$s['color_mobile_page_bg']  = $color( 'colors_devices', __( 'Page background — mobile only', 'advercio-news-portal-theme' ), array( array( ':root', '--anp-page-bg' ) ), '#FFFFFF', array( 'device' => 'mobile' ) );
	$s['color_mobile_header']   = $color( 'colors_devices', __( 'Header background — mobile only', 'advercio-news-portal-theme' ), array( array( '.anp-masthead', 'background' ) ), '#FFFFFF', array( 'device' => 'mobile' ) );
	$s['color_mobile_catbar']   = $color( 'colors_devices', __( 'Category bar background — mobile only', 'advercio-news-portal-theme' ), array( array( '.anp-catbar', 'background' ) ), '#142B45', array( 'device' => 'mobile' ) );
	$s['color_bottom_nav_bg']   = $color( 'colors_devices', __( 'Bottom navigation background — mobile', 'advercio-news-portal-theme' ), array( array( '.anp-bottom-nav', 'background' ) ), '#FFFFFF', array( 'device' => 'mobile' ) );
	$s['color_bottom_nav']      = $color( 'colors_devices', __( 'Bottom navigation icons & labels — mobile', 'advercio-news-portal-theme' ), array( array( '.anp-bottom-nav__link', 'color' ) ), '#26303B', array( 'device' => 'mobile' ) );
	$s['color_bottom_nav_active'] = $color( 'colors_devices', __( 'Bottom navigation active item — mobile', 'advercio-news-portal-theme' ), array( array( '.anp-bottom-nav__link.is-active, .anp-bottom-nav__link.is-active .anp-bottom-nav__label', 'color' ) ), '#ED7015', array( 'device' => 'mobile' ) );

	/* ------------------------------------------------------------ Typography */
	$s['font_primary']   = $select( 'typo_global', __( 'Primary font (body text)', 'advercio-news-portal-theme' ), $fonts, array(), array( 'description' => __( 'Default: Noto Sans Devanagari, bundled with the theme. No external font service is used.', 'advercio-news-portal-theme' ) ) );
	$s['font_secondary'] = $select( 'typo_global', __( 'Secondary font (headlines & headings)', 'advercio-news-portal-theme' ), $fonts, array() );
	$s['font_hindi']     = $select( 'typo_global', __( 'Hindi font (Devanagari letters)', 'advercio-news-portal-theme' ), $fonts, array(), array( 'description' => __( 'Used for Devanagari text when an English font is also chosen.', 'advercio-news-portal-theme' ) ) );
	$s['font_english']   = $select( 'typo_global', __( 'English font (Latin letters)', 'advercio-news-portal-theme' ), $fonts, array(), array( 'description' => __( 'Placed before the Hindi font, so English words use it and Hindi falls through to the Hindi font.', 'advercio-news-portal-theme' ) ) );
	$s['font_file']      = array( 'section' => 'typo_global', 'label' => __( 'Uploaded font file (.woff2 or .woff)', 'advercio-news-portal-theme' ), 'type' => 'font_file', 'description' => __( 'Upload in the Media Library, then choose “Uploaded font file” above. Only files in this site’s uploads folder are accepted.', 'advercio-news-portal-theme' ) );
	$s['body_size']      = $size( 'typo_global', __( 'Body text size', 'advercio-news-portal-theme' ), 12, 24, array( array( 'body', 'font-size' ) ), array( 'original' => '16 / 16 / 15', 'warn' => $small_text ) );
	$s['body_weight']    = $select( 'typo_global', __( 'Body text weight', 'advercio-news-portal-theme' ), array( '300' => __( 'Light', 'advercio-news-portal-theme' ), '400' => __( 'Regular', 'advercio-news-portal-theme' ), '500' => __( 'Medium', 'advercio-news-portal-theme' ), '600' => __( 'Semi-bold', 'advercio-news-portal-theme' ) ), array( '300' => array( 'body' => 'font-weight:300' ), '400' => array( 'body' => 'font-weight:400' ), '500' => array( 'body' => 'font-weight:500' ), '600' => array( 'body' => 'font-weight:600' ) ) );
	$s['body_line']      = array( 'section' => 'typo_global', 'label' => __( 'Body line height', 'advercio-news-portal-theme' ), 'type' => 'number', 'unit' => '', 'min' => 1.1, 'max' => 2.4, 'step' => 0.05, 'responsive' => true, 'rules' => array( array( 'body', 'line-height' ) ), 'original' => '1.6', 'warn' => array( 'below' => 1.3, 'message' => __( 'Line heights below 1.3 make Devanagari text cramped.', 'advercio-news-portal-theme' ) ) );
	$s['body_spacing']   = array( 'section' => 'typo_global', 'label' => __( 'Letter spacing', 'advercio-news-portal-theme' ), 'type' => 'number', 'unit' => 'em', 'min' => -0.05, 'max' => 0.1, 'step' => 0.01, 'rules' => array( array( 'body', 'letter-spacing' ) ), 'original' => '0' );

	$s['brand_title_size'] = $size( 'typo_header', __( 'Branding title size', 'advercio-news-portal-theme' ), 12, 56, array( array( '.anp-brand__title', 'font-size' ) ), array( 'original' => '34 / 28 / 17' ) );
	$s['brand_tag_size']   = $size( 'typo_header', __( 'Tagline size', 'advercio-news-portal-theme' ), 9, 30, array( array( '.anp-brand__tagline', 'font-size' ) ), array( 'original' => '17 / 17 / 11' ) );
	$s['nav_size']         = $size( 'typo_header', __( 'Menu font size', 'advercio-news-portal-theme' ), 11, 24, array( array( '.anp-menu > li > a', 'font-size' ), array( '.anp-catbar__menu a', 'font-size' ) ), array( 'original' => '17 / 15 / 14', 'warn' => $small_text ) );
	$s['nav_weight']       = $select( 'typo_header', __( 'Menu font weight', 'advercio-news-portal-theme' ), array( '400' => __( 'Regular', 'advercio-news-portal-theme' ), '600' => __( 'Semi-bold', 'advercio-news-portal-theme' ), '700' => __( 'Bold (original)', 'advercio-news-portal-theme' ), '800' => __( 'Extra bold', 'advercio-news-portal-theme' ) ), array( '400' => array( '.anp-menu > li > a, .anp-catbar__menu a' => 'font-weight:400' ), '600' => array( '.anp-menu > li > a, .anp-catbar__menu a' => 'font-weight:600' ), '700' => array(), '800' => array( '.anp-menu > li > a, .anp-catbar__menu a' => 'font-weight:800' ) ) );

	$s['featured_size']  = $size( 'typo_news', __( 'Featured slider headline', 'advercio-news-portal-theme' ), 16, 48, array( array( '.anp-slide__title', 'font-size' ) ), array( 'original' => '31 / – / 20' ) );
	$s['supporting_size'] = $size( 'typo_news', __( 'Supporting story headlines', 'advercio-news-portal-theme' ), 12, 28, array( array( '.anp-featured__side .anp-card--row .anp-card__title', 'font-size' ) ), array( 'original' => '18' ) );
	$s['lead_size']      = $size( 'typo_news', __( 'Lead story headline (category blocks)', 'advercio-news-portal-theme' ), 13, 32, array( array( '.anp-card--lead .anp-card__title, .anp-card--lead-compact .anp-card__title', 'font-size' ) ), array( 'original' => '20 / 17 / 16' ) );
	$s['card_size']      = $size( 'typo_news', __( 'News card headlines', 'advercio-news-portal-theme' ), 12, 26, array( array( '.anp-card--row .anp-card__title, .anp-card--grid .anp-card__title, .anp-home-grid .anp-block--lead-list .anp-card--row .anp-card__title, .anp-home-grid .anp-block--list .anp-card--row .anp-card__title, .anp-block--special .anp-card--row .anp-card__title', 'font-size' ) ), array( 'original' => '15–17', 'warn' => $small_text ) );
	$s['bullet_size']    = $size( 'typo_news', __( 'Bullet headline list', 'advercio-news-portal-theme' ), 12, 22, array( array( '.anp-card--bullet .anp-card__title', 'font-size' ) ), array( 'original' => '14.5 / – / 16', 'warn' => $small_text ) );
	$s['card_line']      = array( 'section' => 'typo_news', 'label' => __( 'Headline line height', 'advercio-news-portal-theme' ), 'type' => 'number', 'unit' => '', 'min' => 1.1, 'max' => 2, 'step' => 0.05, 'responsive' => true, 'rules' => array( array( '.anp-card__title, .anp-slide__title', 'line-height' ) ), 'original' => '1.3–1.45' );
	$s['article_title_size'] = $size( 'typo_news', __( 'Article title', 'advercio-news-portal-theme' ), 18, 56, array( array( '.anp-article__title', 'font-size' ) ), array( 'original' => '34 / – / 24' ) );
	$s['article_body_size']  = $size( 'typo_news', __( 'Article body text', 'advercio-news-portal-theme' ), 14, 26, array( array( '.entry-content', 'font-size' ) ), array( 'original' => '19', 'warn' => array( 'below' => 15, 'message' => __( 'Article text below 15px is hard to read in Hindi.', 'advercio-news-portal-theme' ) ) ) );
	$s['article_line']   = array( 'section' => 'typo_news', 'label' => __( 'Article body line height', 'advercio-news-portal-theme' ), 'type' => 'number', 'unit' => '', 'min' => 1.3, 'max' => 2.4, 'step' => 0.05, 'responsive' => true, 'rules' => array( array( '.entry-content', 'line-height' ) ), 'original' => '1.85' );
	$s['badge_size']     = $size( 'typo_news', __( 'Category label size', 'advercio-news-portal-theme' ), 10, 20, array( array( '.anp-badge', 'font-size' ) ), array( 'original' => '13', 'warn' => $small_text ) );
	$s['meta_size']      = $size( 'typo_news', __( 'Metadata size (date, views)', 'advercio-news-portal-theme' ), 10, 18, array( array( '.anp-meta', 'font-size' ) ), array( 'original' => '13', 'warn' => $small_text ) );
	$s['excerpt_size']   = $size( 'typo_news', __( 'Excerpt size', 'advercio-news-portal-theme' ), 12, 22, array( array( '.anp-card__excerpt, .anp-slide__excerpt', 'font-size' ) ), array( 'original' => '15–16', 'warn' => $small_text ) );

	$s['section_title_size'] = $size( 'typo_sections', __( 'Section title size', 'advercio-news-portal-theme' ), 14, 36, array( array( '.anp-section-head__title', 'font-size' ) ), array( 'original' => '21 / 21 / 19' ) );
	$s['section_title_weight'] = $select( 'typo_sections', __( 'Section title weight', 'advercio-news-portal-theme' ), array( '600' => __( 'Semi-bold', 'advercio-news-portal-theme' ), '700' => __( 'Bold', 'advercio-news-portal-theme' ), '800' => __( 'Extra bold (original)', 'advercio-news-portal-theme' ), '900' => __( 'Black', 'advercio-news-portal-theme' ) ), array( '600' => array( '.anp-section-head__title' => 'font-weight:600' ), '700' => array( '.anp-section-head__title' => 'font-weight:700' ), '800' => array(), '900' => array( '.anp-section-head__title' => 'font-weight:900' ) ) );
	$s['section_sub_size']   = $size( 'typo_sections', __( 'Section subtitle (description) size', 'advercio-news-portal-theme' ), 11, 22, array( array( '.anp-section-head__subtitle', 'font-size' ) ), array( 'original' => '14', 'warn' => $small_text ) );
	$s['section_more_size']  = $size( 'typo_sections', __( '“More articles” link size', 'advercio-news-portal-theme' ), 10, 20, array( array( '.anp-section-head__more', 'font-size' ) ), array( 'original' => '13', 'warn' => $small_text ) );

	/* ---------------------------------------------------------------- Header */
	$s['header_preset']  = $select(
		'header_layout',
		__( 'Header layout', 'advercio-news-portal-theme' ),
		array(
			'compact'  => __( 'Compact', 'advercio-news-portal-theme' ),
			'spacious' => __( 'Spacious', 'advercio-news-portal-theme' ),
			'centered' => __( 'Centred branding', 'advercio-news-portal-theme' ),
		),
		array(
			'compact'  => array( '@desktop :root' => '--anp-masthead-h:76px', '@desktop .anp-brand__title' => 'font-size:28px', '@desktop .anp-brand__logo img' => 'height:52px', '@desktop .anp-wordmark__primary' => 'font-size:38px', '@desktop .anp-wordmark__secondary' => 'font-size:22px' ),
			'spacious' => array( '@desktop :root' => '--anp-masthead-h:124px', '@desktop .anp-masthead__inner' => 'padding-top:10px;padding-bottom:10px', '@desktop .anp-brand__logo img' => 'height:80px' ),
			'centered' => array( '@desktop .anp-masthead__inner' => 'justify-content:center', '@desktop .anp-brand' => 'margin-left:auto', '@desktop .anp-masthead__search' => 'margin-left:auto' ),
		),
		array( 'description' => __( '“Theme default” is the original VSK Awadh header.', 'advercio-news-portal-theme' ) )
	);
	$s['header_height']  = $size( 'header_layout', __( 'Header height', 'advercio-news-portal-theme' ), 48, 200, array( array( ':root', '--anp-masthead-h' ) ), array( 'original' => '96 / 96 / 60' ) );
	$s['header_padding'] = $size( 'header_layout', __( 'Header padding (top & bottom)', 'advercio-news-portal-theme' ), 0, 40, array( array( '.anp-masthead__inner', 'padding-top' ), array( '.anp-masthead__inner', 'padding-bottom' ) ), array( 'original' => '0' ) );
	$s['logo_height']    = $size( 'header_branding', __( 'Logo image height', 'advercio-news-portal-theme' ), 24, 160, array( array( '.anp-brand__logo img', 'height' ) ), array( 'original' => '64 / 64 / 40' ) );
	$s['logo_width']     = $size( 'header_branding', __( 'Logo image maximum width', 'advercio-news-portal-theme' ), 40, 480, array( array( '.anp-brand__logo img', 'max-width' ), array( '.anp-brand__logo img', 'object-fit', 'contain' ) ), array( 'description' => __( 'The logo keeps its proportions.', 'advercio-news-portal-theme' ) ) );
	$s['logo_align']     = $select( 'header_branding', __( 'Logo alignment', 'advercio-news-portal-theme' ), array( 'center' => __( 'Centre', 'advercio-news-portal-theme' ), 'right' => __( 'Right', 'advercio-news-portal-theme' ) ), array( 'center' => array( '@desktop .anp-brand' => 'margin-left:auto;margin-right:auto', '@desktop .anp-masthead__search' => 'margin-left:0' ), 'right' => array( '@desktop .anp-brand' => 'order:2;margin-left:auto', '@desktop .anp-masthead__search' => 'order:1;margin-left:0' ) ) );
	$s['brand_position'] = $select( 'header_branding', __( 'Branding text position', 'advercio-news-portal-theme' ), array( 'below' => __( 'Below the logo', 'advercio-news-portal-theme' ), 'hidden' => __( 'Hidden (logo only)', 'advercio-news-portal-theme' ) ), array( 'below' => array( '@desktop .anp-brand' => 'flex-direction:column;align-items:center;text-align:center', '@desktop .anp-brand__logo' => 'border-right:0;margin:0 0 4px;padding:0' ), 'hidden' => array( '.anp-brand__text' => 'position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)', '.anp-brand__logo' => 'border-right:0' ) ) );
	$s['brand_divider']  = $toggle( 'header_branding', __( 'Divider between logo and title', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '.anp-brand__logo' => 'border-right:0' ) ) );
	$s['tagline_visible'] = $toggle( 'header_branding', __( 'Tagline', 'advercio-news-portal-theme' ), array( 'hide' => __( 'Hide everywhere', 'advercio-news-portal-theme' ), 'hide-mobile' => __( 'Hide on phones', 'advercio-news-portal-theme' ) ), array( 'hide' => array( '.anp-brand__tagline' => 'display:none' ), 'hide-mobile' => array( '@mobile .anp-brand__tagline' => 'display:none' ) ) );
	$s['search_style']   = $select( 'header_elements', __( 'Search button style', 'advercio-news-portal-theme' ), array( 'square' => __( 'Rounded square', 'advercio-news-portal-theme' ), 'plain' => __( 'Plain icon', 'advercio-news-portal-theme' ), 'filled' => __( 'Filled circle', 'advercio-news-portal-theme' ) ), array( 'square' => array( '.anp-masthead__search' => 'border-radius:8px' ), 'plain' => array( '.anp-masthead__search' => 'border-color:transparent;background:transparent' ), 'filled' => array( '.anp-masthead__search' => 'background:var(--anp-saffron-strong);border-color:var(--anp-saffron-strong);color:#fff' ) ) );
	$s['skyline_mobile'] = $toggle( 'header_elements', __( 'Skyline decoration on phones', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '@mobile .anp-skyline' => 'display:none' ) ) );
	$s['skyline_opacity'] = array( 'section' => 'header_elements', 'label' => __( 'Skyline opacity', 'advercio-news-portal-theme' ), 'type' => 'number', 'unit' => '', 'min' => 0.1, 'max' => 1, 'step' => 0.05, 'rules' => array( array( '.anp-skyline__img', 'opacity' ) ), 'original' => '0.95' );
	$s['header_bg']      = $color( 'header_behavior', __( 'Header background', 'advercio-news-portal-theme' ), array( array( '.anp-masthead', 'background' ) ), '#FFFFFF' );
	$s['header_border']  = $select( 'header_behavior', __( 'Header border', 'advercio-news-portal-theme' ), array( 'thin' => __( 'Thin grey line', 'advercio-news-portal-theme' ), 'accent' => __( 'Accent line (saffron)', 'advercio-news-portal-theme' ), 'top' => __( 'Accent bar above the header', 'advercio-news-portal-theme' ) ), array( 'thin' => array( '.anp-masthead' => 'border-bottom:1px solid var(--anp-border)' ), 'accent' => array( '.anp-masthead' => 'border-bottom:3px solid var(--anp-saffron)' ), 'top' => array( '.anp-header' => 'border-top:4px solid var(--anp-saffron)' ) ) );
	$s['header_shadow']  = $select( 'header_behavior', __( 'Header shadow', 'advercio-news-portal-theme' ), array( 'soft' => __( 'Soft', 'advercio-news-portal-theme' ), 'strong' => __( 'Strong', 'advercio-news-portal-theme' ) ), array( 'soft' => array( '.anp-header' => 'position:relative;z-index:40;box-shadow:0 2px 8px rgba(20,43,69,.08)' ), 'strong' => array( '.anp-header' => 'position:relative;z-index:40;box-shadow:0 4px 16px rgba(20,43,69,.18)' ) ) );
	$s['header_sticky']  = $select(
		'header_behavior',
		__( 'Sticky header', 'advercio-news-portal-theme' ),
		array(
			'header' => __( 'Whole header stays at the top', 'advercio-news-portal-theme' ),
			'none'   => __( 'Nothing sticky', 'advercio-news-portal-theme' ),
		),
		array(
			'header' => array( '@desktop .anp-header' => 'position:sticky;top:0;z-index:60', '@desktop .admin-bar .anp-header' => 'top:32px', '@desktop .anp-primary-nav' => 'position:static', '@mobile .anp-header' => 'position:sticky;top:0;z-index:60', '@mobile .anp-catbar' => 'position:static' ),
			'none'   => array( '.anp-primary-nav, .anp-catbar' => 'position:static' ),
		),
		array( 'description' => __( 'Theme default: only the menu bar sticks to the top (phones: the category bar).', 'advercio-news-portal-theme' ) )
	);
	$s['header_scroll']  = $select( 'header_behavior', __( 'On scroll', 'advercio-news-portal-theme' ), array( 'hide' => __( 'Hide the sticky bar when scrolling down, show it when scrolling up', 'advercio-news-portal-theme' ) ), array( 'hide' => array( '.anp-primary-nav, .anp-catbar, .anp-header' => 'transition:transform .25s ease', 'body.anp-scrolled-down .anp-primary-nav, body.anp-scrolled-down .anp-catbar, body.anp-scrolled-down .anp-header' => 'transform:translateY(-110%)' ) ), array( 'markup' => true ) );

	/* ------------------------------------------------------------ Navigation */
	$s['nav_preset'] = $select(
		'nav_bar',
		__( 'Navigation style', 'advercio-news-portal-theme' ),
		array(
			'standard' => __( 'Standard horizontal (items from the left)', 'advercio-news-portal-theme' ),
			'compact'  => __( 'Compact horizontal', 'advercio-news-portal-theme' ),
			'centered' => __( 'Centred navigation', 'advercio-news-portal-theme' ),
		),
		array(
			'standard' => array( '@desktop .anp-menu > li:not(.anp-menu-home):not(.anp-menu-end):not(.anp-highlight)' => 'flex:0 0 auto' ),
			'compact'  => array( '@desktop :root' => '--anp-nav-h:36px', '@desktop .anp-menu > li:not(.anp-menu-home):not(.anp-menu-end):not(.anp-highlight)' => 'flex:0 0 auto', '@desktop .anp-menu > li > a' => 'font-size:15px;padding:0 10px', '@desktop .anp-menu > li.anp-menu-home > a' => 'width:48px' ),
			'centered' => array( '@desktop .anp-menu' => 'justify-content:center', '@desktop .anp-menu > li:not(.anp-menu-home):not(.anp-menu-end):not(.anp-highlight)' => 'flex:0 0 auto', '@desktop .anp-menu > li.anp-menu-end' => 'margin-left:0' ),
		),
		array( 'description' => __( '“Theme default” is the original VSK Awadh menu bar with items spread across it.', 'advercio-news-portal-theme' ) )
	);
	$s['nav_height']   = $size( 'nav_bar', __( 'Menu bar height', 'advercio-news-portal-theme' ), 30, 72, array( array( ':root', '--anp-nav-h' ) ), array( 'original' => '42', 'warn' => array( 'below' => 36, 'message' => __( 'Menu bars lower than 36px are hard to tap.', 'advercio-news-portal-theme' ) ) ) );
	$s['nav_item_spacing'] = $size( 'nav_bar', __( 'Space inside each menu item (left & right)', 'advercio-news-portal-theme' ), 4, 40, array( array( '.anp-menu > li:not(.anp-menu-home) > a', 'padding-left' ), array( '.anp-menu > li:not(.anp-menu-home) > a', 'padding-right' ) ), array( 'original' => '12' ) );
	$s['nav_padding']  = $size( 'nav_bar', __( 'Menu bar padding (top & bottom)', 'advercio-news-portal-theme' ), 0, 16, array( array( '.anp-primary-nav', 'padding-top' ), array( '.anp-primary-nav', 'padding-bottom' ) ), array( 'responsive' => false, 'original' => '0' ) );
	$s['nav_align']    = $select( 'nav_bar', __( 'Menu item alignment', 'advercio-news-portal-theme' ), array( 'left' => __( 'Left', 'advercio-news-portal-theme' ), 'center' => __( 'Centre', 'advercio-news-portal-theme' ), 'right' => __( 'Right', 'advercio-news-portal-theme' ) ), array( 'left' => array( '@desktop .anp-menu > li:not(.anp-menu-home):not(.anp-menu-end):not(.anp-highlight)' => 'flex:0 0 auto', '@desktop .anp-menu' => 'justify-content:flex-start' ), 'center' => array( '@desktop .anp-menu > li:not(.anp-menu-home):not(.anp-menu-end):not(.anp-highlight)' => 'flex:0 0 auto', '@desktop .anp-menu' => 'justify-content:center', '@desktop .anp-menu > li.anp-menu-end' => 'margin-left:0' ), 'right' => array( '@desktop .anp-menu > li:not(.anp-menu-home):not(.anp-menu-end):not(.anp-highlight)' => 'flex:0 0 auto', '@desktop .anp-menu' => 'justify-content:flex-end' ) ), array( 'description' => __( 'Theme default spreads items across the bar.', 'advercio-news-portal-theme' ) ) );
	$s['nav_border']   = $select( 'nav_bar', __( 'Menu bar border', 'advercio-news-portal-theme' ), array( 'top' => __( 'Accent line on top', 'advercio-news-portal-theme' ), 'bottom' => __( 'Accent line below', 'advercio-news-portal-theme' ), 'both' => __( 'Accent lines top and bottom', 'advercio-news-portal-theme' ) ), array( 'top' => array( '.anp-primary-nav' => 'border-top:3px solid var(--anp-saffron)' ), 'bottom' => array( '.anp-primary-nav' => 'border-bottom:3px solid var(--anp-saffron)' ), 'both' => array( '.anp-primary-nav' => 'border-top:3px solid var(--anp-saffron);border-bottom:3px solid var(--anp-saffron)' ) ) );
	$s['nav_active']   = $select( 'nav_bar', __( 'Active item indicator', 'advercio-news-portal-theme' ), array( 'underline' => __( 'Underline', 'advercio-news-portal-theme' ), 'background' => __( 'Background', 'advercio-news-portal-theme' ) ), array( 'underline' => array( '.anp-menu > li.is-active:not(.anp-menu-home) > a, .anp-menu > li.current-menu-item:not(.anp-menu-home) > a' => 'box-shadow:inset 0 -3px 0 var(--anp-saffron)' ), 'background' => array( '.anp-menu > li.is-active:not(.anp-menu-home) > a, .anp-menu > li.current-menu-item:not(.anp-menu-home) > a' => 'background:rgba(255,255,255,.14);color:#fff' ) ), array( 'description' => __( 'Theme default: light orange text.', 'advercio-news-portal-theme' ) ) );
	$s['nav_hover']    = $select( 'nav_bar', __( 'Hover effect', 'advercio-news-portal-theme' ), array( 'underline' => __( 'Growing underline', 'advercio-news-portal-theme' ), 'text' => __( 'Accent text colour', 'advercio-news-portal-theme' ), 'none' => __( 'None', 'advercio-news-portal-theme' ) ), array( 'underline' => array( '.anp-menu > li:not(.anp-menu-home):not(.anp-highlight) > a' => 'background-image:linear-gradient(var(--anp-saffron),var(--anp-saffron));background-size:0 3px;background-repeat:no-repeat;background-position:50% 100%;transition:background-size .2s', '.anp-menu > li:not(.anp-menu-home):not(.anp-highlight) > a:hover, .anp-menu > li:not(.anp-menu-home):not(.anp-highlight):focus-within > a' => 'background-color:transparent;background-size:100% 3px' ), 'text' => array( '.anp-menu > li:not(.anp-menu-home):not(.anp-highlight) > a:hover' => 'background:transparent;color:#FFC08F' ), 'none' => array( '.anp-menu > li:not(.anp-menu-home):not(.anp-highlight) > a:hover' => 'background:transparent' ) ) );
	$s['nav_sticky']   = $toggle( 'nav_bar', __( 'Sticky menu bar', 'advercio-news-portal-theme' ), array( 'off' => __( 'Off — scrolls with the page', 'advercio-news-portal-theme' ) ), array( 'off' => array( '.anp-primary-nav, .anp-catbar' => 'position:static' ) ), array( 'description' => __( 'Theme default: on. See also Header → Sticky header.', 'advercio-news-portal-theme' ) ) );
	$s['dropdown_width']  = $size( 'nav_dropdown', __( 'Dropdown width', 'advercio-news-portal-theme' ), 160, 400, array( array( '.anp-menu .sub-menu', 'min-width', 'min({v}, calc(100vw - 2 * var(--anp-gutter)))' ) ), array( 'responsive' => false, 'original' => '220' ) );
	$s['dropdown_spacing'] = $size( 'nav_dropdown', __( 'Dropdown item spacing (top & bottom)', 'advercio-news-portal-theme' ), 2, 20, array( array( '.anp-menu .sub-menu a', 'padding-top' ), array( '.anp-menu .sub-menu a', 'padding-bottom' ) ), array( 'responsive' => false, 'original' => '8' ) );
	$s['dropdown_shadow'] = $select( 'nav_dropdown', __( 'Dropdown shadow', 'advercio-news-portal-theme' ), array( 'none' => __( 'None', 'advercio-news-portal-theme' ), 'soft' => __( 'Soft', 'advercio-news-portal-theme' ), 'strong' => __( 'Strong', 'advercio-news-portal-theme' ) ), array( 'none' => array( '.anp-menu .sub-menu' => 'box-shadow:none;border:1px solid var(--anp-border)' ), 'soft' => array( '.anp-menu .sub-menu' => 'box-shadow:0 4px 12px rgba(0,0,0,.08)' ), 'strong' => array( '.anp-menu .sub-menu' => 'box-shadow:0 12px 32px rgba(0,0,0,.25)' ) ) );
	$s['dropdown_radius'] = $size( 'nav_dropdown', __( 'Dropdown corner radius', 'advercio-news-portal-theme' ), 0, 16, array( array( '.anp-menu .sub-menu', 'border-radius' ) ), array( 'responsive' => false, 'original' => '0' ) );
	$s['dropdown_arrow']  = $toggle( 'nav_dropdown', __( 'Dropdown arrows', 'advercio-news-portal-theme' ), array( 'hide' => __( 'Hide (still shown for keyboard focus)', 'advercio-news-portal-theme' ) ), array( 'hide' => array( '.anp-menu .anp-submenu-toggle:not(:focus-visible)' => 'opacity:0;width:12px;min-width:12px' ) ), array( 'description' => __( 'The arrow buttons stay available to keyboard and screen-reader users.', 'advercio-news-portal-theme' ) ) );
	$s['mobile_menu_style'] = $select( 'nav_mobile', __( 'Mobile menu style', 'advercio-news-portal-theme' ), array( 'right' => __( 'Panel from the right', 'advercio-news-portal-theme' ), 'full' => __( 'Full screen', 'advercio-news-portal-theme' ) ), array( 'right' => array( '.anp-drawer__panel' => 'left:auto;right:0;box-shadow:-4px 0 24px rgba(0,0,0,.2)' ), 'full' => array( '.anp-drawer__panel' => 'width:100%;max-width:none' ) ), array( 'description' => __( 'Theme default: panel from the left.', 'advercio-news-portal-theme' ) ) );
	$s['mobile_menu_icon']  = $select( 'nav_mobile', __( 'Mobile menu icon', 'advercio-news-portal-theme' ), array( 'menu-boxed' => __( 'Lines in a box', 'advercio-news-portal-theme' ), 'menu-text' => __( 'Lines with the word “मेनू”', 'advercio-news-portal-theme' ) ), array( 'menu-boxed' => array( '.anp-masthead__menu' => 'border:2px solid currentColor;border-radius:8px;width:40px;height:40px' ), 'menu-text' => array( '.anp-masthead__menu' => 'width:auto;gap:4px;padding:0 4px;font-size:13px;font-weight:700' ) ), array( 'markup' => true ) );
	$s['mobile_menu_anim']  = $select( 'nav_mobile', __( 'Mobile menu animation', 'advercio-news-portal-theme' ), array( 'slide' => __( 'Slide in', 'advercio-news-portal-theme' ), 'fade' => __( 'Fade in', 'advercio-news-portal-theme' ) ), array( 'slide' => array( '.anp-drawer:not([hidden]) .anp-drawer__panel' => 'animation:anp-drawer-slide .25s ease-out' ), 'fade' => array( '.anp-drawer:not([hidden]) .anp-drawer__panel' => 'animation:anp-drawer-fade .25s ease-out' ) ), array( 'description' => __( 'Theme default: no animation. Visitors who prefer reduced motion never see it.', 'advercio-news-portal-theme' ) ) );

	/* ---------------------------------------------------------------- Ticker */
	$s['ticker_height']   = $size( 'ticker_style', __( 'Ticker height', 'advercio-news-portal-theme' ), 26, 64, array( array( ':root', '--anp-ticker-h' ) ), array( 'original' => '38 / 38 / 30' ) );
	$s['ticker_label_width'] = $size( 'ticker_style', __( 'Label minimum width', 'advercio-news-portal-theme' ), 0, 260, array( array( '.anp-ticker__label', 'min-width' ), array( '.anp-ticker__label', 'justify-content', 'center' ) ) );
	$s['ticker_label_pad'] = $size( 'ticker_style', __( 'Label padding (left)', 'advercio-news-portal-theme' ), 4, 40, array( array( '.anp-ticker__label', 'padding-left' ) ), array( 'original' => '22 / 22 / 10' ) );
	$s['ticker_label_size'] = $size( 'ticker_style', __( 'Label font size', 'advercio-news-portal-theme' ), 11, 26, array( array( '.anp-ticker__label', 'font-size' ) ), array( 'original' => '18 / 18 / 13' ) );
	$s['ticker_size']     = $size( 'ticker_style', __( 'Headline font size', 'advercio-news-portal-theme' ), 11, 26, array( array( '.anp-ticker__item a', 'font-size' ) ), array( 'original' => '17 / 17 / 13', 'warn' => $small_text ) );
	$s['ticker_weight']   = $select( 'ticker_style', __( 'Headline weight', 'advercio-news-portal-theme' ), array( '400' => __( 'Regular', 'advercio-news-portal-theme' ), '600' => __( 'Semi-bold', 'advercio-news-portal-theme' ), '700' => __( 'Bold (original)', 'advercio-news-portal-theme' ) ), array( '400' => array( '.anp-ticker__item a' => 'font-weight:400' ), '600' => array( '.anp-ticker__item a' => 'font-weight:600' ), '700' => array() ) );
	$s['ticker_label_style'] = $select( 'ticker_style', __( 'Label style', 'advercio-news-portal-theme' ), array( 'box' => __( 'Rectangle', 'advercio-news-portal-theme' ), 'pill' => __( 'Rounded pill', 'advercio-news-portal-theme' ) ), array( 'box' => array( '.anp-ticker__label' => 'clip-path:none;padding-right:16px' ), 'pill' => array( '.anp-ticker__label' => 'clip-path:none;border-radius:999px;padding-right:16px;margin:4px 0 4px 4px' ) ), array( 'description' => __( 'Theme default: arrow-shaped label.', 'advercio-news-portal-theme' ) ) );
	$s['ticker_border']   = $select( 'ticker_style', __( 'Ticker border', 'advercio-news-portal-theme' ), array( 'thin' => __( 'Thin border', 'advercio-news-portal-theme' ), 'accent' => __( 'Accent border', 'advercio-news-portal-theme' ), 'square' => __( 'Square corners', 'advercio-news-portal-theme' ) ), array( 'thin' => array( '.anp-ticker__inner' => 'border:1px solid var(--anp-border)' ), 'accent' => array( '.anp-ticker__inner' => 'border:1px solid var(--anp-saffron)' ), 'square' => array( '.anp-ticker__inner, .anp-ticker__label' => 'border-radius:0' ) ) );
	$s['ticker_direction'] = $select(
		'ticker_motion',
		__( 'Animation', 'advercio-news-portal-theme' ),
		array(
			'down'  => __( 'Slide downwards', 'advercio-news-portal-theme' ),
			'left'  => __( 'Slide from the right', 'advercio-news-portal-theme' ),
			'right' => __( 'Slide from the left', 'advercio-news-portal-theme' ),
			'fade'  => __( 'Fade', 'advercio-news-portal-theme' ),
			'zoom'    => __( 'Zoom in', 'advercio-news-portal-theme' ),
			'flip'    => __( 'Flip', 'advercio-news-portal-theme' ),
			'blur'    => __( 'Blur into focus', 'advercio-news-portal-theme' ),
			'bounce'  => __( 'Drop in with a bounce', 'advercio-news-portal-theme' ),
			'wipe'    => __( 'Reveal from the left', 'advercio-news-portal-theme' ),
			'marquee' => __( 'Continuous scroll (all headlines move right to left)', 'advercio-news-portal-theme' ),
			'none'  => __( 'No animation (switch instantly)', 'advercio-news-portal-theme' ),
		),
		array(
			'down'  => array( '.anp-ticker__item' => 'transform:translateY(-100%)', '.anp-ticker__item.is-leaving' => 'transform:translateY(100%)' ),
			'left'  => array( '.anp-ticker__item' => 'transform:translateX(100%)', '.anp-ticker__item.is-leaving' => 'transform:translateX(-100%)' ),
			'right' => array( '.anp-ticker__item' => 'transform:translateX(-100%)', '.anp-ticker__item.is-leaving' => 'transform:translateX(100%)' ),
			'fade'  => array( '.anp-ticker__item, .anp-ticker__item.is-leaving' => 'transform:none' ),
			// v1.2.4 animations.
			'zoom'    => array( '.anp-ticker__item' => 'transform:scale(.8)', '.anp-ticker__item.is-leaving' => 'transform:scale(1.15)' ),
			'flip'    => array( '.anp-ticker__list' => 'perspective:600px', '.anp-ticker__item' => 'transform:rotateX(-90deg);transform-origin:50% 50%;backface-visibility:hidden', '.anp-ticker__item.is-leaving' => 'transform:rotateX(90deg)' ),
			'blur'    => array( '.anp-ticker__item' => 'transform:none;filter:blur(8px);transition-property:opacity,filter', '.anp-ticker__item.is-active' => 'filter:none', '.anp-ticker__item.is-leaving' => 'transform:none;filter:blur(8px)' ),
			'bounce'  => array( '.anp-ticker__item' => 'transform:translateY(-100%)', '.anp-ticker__item.is-active' => 'transition-timing-function:cubic-bezier(.34,1.7,.6,1)', '.anp-ticker__item.is-leaving' => 'transform:translateY(100%)' ),
			'wipe'    => array( '.anp-ticker__item' => 'transform:none;clip-path:inset(0 100% 0 0);transition-property:opacity,clip-path;transition-timing-function:ease-out', '.anp-ticker__item.is-active' => 'clip-path:inset(0 0 0 0)', '.anp-ticker__item.is-leaving' => 'transform:none;clip-path:inset(0 0 0 0)' ),
			'marquee' => array( '.anp-ticker' => '--anp-ticker-mode:marquee' ),
			'none'  => array( '.anp-ticker__item, .anp-ticker__item.is-leaving' => 'transform:none;transition:none' ),
		),
		array(
			'markup'      => true,
			'description' => __( 'Theme default: slide upwards. Continuous scroll moves all headlines in one line and pauses on hover; the previous/next buttons are hidden then. Visitors who prefer reduced motion always get an instant switch, one headline at a time.', 'advercio-news-portal-theme' ),
		)
	);
	$s['ticker_scroll_speed'] = array( 'section' => 'ticker_motion', 'label' => __( 'Continuous scroll speed', 'advercio-news-portal-theme' ), 'type' => 'size', 'unit' => 'px', 'min' => 20, 'max' => 200, 'step' => 5, 'rules' => array( array( '.anp-ticker', '--anp-ticker-speed' ) ), 'original' => '70', 'markup' => true, 'description' => __( 'Pixels per second, for “Continuous scroll”.', 'advercio-news-portal-theme' ) );
	$s['ticker_label_fx'] = $select(
		'ticker_motion',
		__( 'Label effect', 'advercio-news-portal-theme' ),
		array(
			'dot'   => __( 'Blinking “live” dot', 'advercio-news-portal-theme' ),
			'pulse' => __( 'Gentle pulse', 'advercio-news-portal-theme' ),
		),
		array(
			'dot'   => array( '.anp-ticker__label::before' => 'display:inline-block' ),
			'pulse' => array( '.anp-ticker__label' => 'animation:anp-ticker-pulse 2s ease-in-out infinite' ),
		),
		array( 'description' => __( 'Theme default: no effect. Stops for visitors who prefer reduced motion.', 'advercio-news-portal-theme' ) )
	);
	$s['ticker_speed'] = array( 'section' => 'ticker_motion', 'label' => __( 'Animation duration', 'advercio-news-portal-theme' ), 'type' => 'size', 'unit' => 'ms', 'min' => 100, 'max' => 2000, 'step' => 50, 'rules' => array( array( '.anp-ticker__item', 'transition-duration' ) ), 'original' => '450' );

	/* -------------------------------------------------------------- Homepage */
	$s['home_section_gap'] = $size( 'home_layout', __( 'Space between rows of sections', 'advercio-news-portal-theme' ), 0, 80, array( array( '.anp-home-grid', 'row-gap' ), array( '.anp-home-grid', 'padding-top' ) ), array( 'original' => '24 / 24 / 14' ) );
	$s['home_column_gap']  = $size( 'home_layout', __( 'Space between side-by-side sections', 'advercio-news-portal-theme' ), 8, 40, array( array( '.anp-home-grid', 'column-gap', 'min({v}, 3.6%)' ), array( '.anp-home-grid > .anp-has-divider::before', 'left', 'calc(min({v}, 3.6%) / -2)' ) ), array( 'responsive' => false, 'device' => 'desktop', 'original' => '28' ) );
	$s['home_band_pad']    = $size( 'home_layout', __( 'Full-width band padding (top & bottom)', 'advercio-news-portal-theme' ), 0, 80, array( array( '.anp-band', 'padding-top' ), array( '.anp-band', 'padding-bottom' ) ), array( 'original' => '28 / 28 / 20' ) );
	$s['home_dividers']    = $toggle( 'home_layout', __( 'Thin column dividers', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '.anp-home-grid > .anp-has-divider::before' => 'content:none' ) ) );

	/* ------------------------------------------------------- Section headings */
	$s['heading_preset'] = $select(
		'sections_heading',
		__( 'Section heading style', 'advercio-news-portal-theme' ),
		array(
			'underlined' => __( 'Underlined title', 'advercio-news-portal-theme' ),
			'accent'     => __( 'Accent border', 'advercio-news-portal-theme' ),
			'minimal'    => __( 'Minimal', 'advercio-news-portal-theme' ),
		),
		advercio_np_ap_heading_css( '' ),
		array( 'description' => __( '“Theme default”: icon, red title and a thin rule. Individual sections can override this in the Homepage Layout manager.', 'advercio-news-portal-theme' ) )
	);
	$s['heading_icons']   = $toggle( 'sections_heading', __( 'Section heading icons', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '.anp-section-head__icon' => 'display:none' ) ) );
	$s['heading_more']    = $toggle( 'sections_heading', __( '“More articles” links', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '.anp-section-head__more' => 'display:none' ) ) );
	$s['heading_rule_width'] = $size( 'sections_heading', __( 'Heading rule thickness', 'advercio-news-portal-theme' ), 0, 6, array( array( '.anp-section-head', 'border-bottom-width' ) ), array( 'responsive' => false, 'original' => '1' ) );
	$s['heading_margin']  = $size( 'sections_heading', __( 'Space below headings', 'advercio-news-portal-theme' ), 0, 32, array( array( '.anp-section-head', 'margin-bottom' ) ), array( 'original' => '10 / 10 / 2' ) );

	$s['video_icon']      = array( 'section' => 'sections_video', 'label' => __( 'Video heading icon', 'advercio-news-portal-theme' ), 'type' => 'select', 'choices' => array( '' => __( 'Theme default (set per section)', 'advercio-news-portal-theme' ), 'none' => __( 'No icon', 'advercio-news-portal-theme' ) ) + advercio_np_ap_icon_choices(), 'markup' => true );
	$s['video_bg']        = $color( 'sections_video', __( 'Video section background', 'advercio-news-portal-theme' ), array( array( '.anp-block--video, .anp-band--video', 'background' ), array( '.anp-home-grid > .anp-block--video', 'padding', '14px' ), array( '.anp-home-grid > .anp-block--video', 'border-radius', 'var(--anp-radius)' ) ), '' );
	$s['video_heading']   = $select( 'sections_video', __( 'Video heading style', 'advercio-news-portal-theme' ), array( 'underlined' => __( 'Underlined title', 'advercio-news-portal-theme' ), 'accent' => __( 'Accent border', 'advercio-news-portal-theme' ), 'minimal' => __( 'Minimal', 'advercio-news-portal-theme' ) ), advercio_np_ap_heading_css( '.anp-video ' ) );
	$s['video_ratio']     = $select( 'sections_video', __( 'Video player & thumbnail ratio', 'advercio-news-portal-theme' ), array( '4/3' => '4 : 3', '21/9' => __( '21 : 9 (YouTube frame shown complete, with side bars)', 'advercio-news-portal-theme' ) ), array( '4/3' => array( '.anp-player' => 'aspect-ratio:4/3', '.anp-player > .anp-img--yt-frame' => 'object-fit:contain' ), '21/9' => array( '.anp-player' => 'aspect-ratio:21/9', '.anp-player > .anp-img--yt-frame' => 'object-fit:contain' ) ), array( 'description' => __( 'Theme default: 16 : 9. The YouTube frame is never cropped: with other ratios it is shown complete inside the player.', 'advercio-news-portal-theme' ) ) );
	$s['video_fit']       = $select( 'sections_video', __( 'Thumbnail fit (article images)', 'advercio-news-portal-theme' ), array( 'cover' => __( 'Fill the player (may crop non-YouTube images)', 'advercio-news-portal-theme' ) ), array( 'cover' => array( '.anp-player > .anp-img:not(.anp-img--yt-frame)' => 'object-fit:cover' ) ), array( 'description' => __( 'Theme default: complete image. YouTube thumbnails always show the full frame.', 'advercio-news-portal-theme' ) ) );
	$s['play_size']       = $size( 'sections_video', __( 'Play button size', 'advercio-news-portal-theme' ), 28, 96, array( array( '.anp-player__play, .anp-card--video-lead .anp-player__play', 'width' ), array( '.anp-player__play, .anp-card--video-lead .anp-player__play', 'height' ) ), array( 'responsive' => false, 'original' => '46 / 58', 'warn' => array( 'below' => 44, 'message' => __( 'Buttons smaller than 44px are hard to tap on phones.', 'advercio-news-portal-theme' ) ) ) );
	$s['play_shape']      = $select( 'sections_video', __( 'Play button shape', 'advercio-news-portal-theme' ), array( 'rounded' => __( 'Rounded square', 'advercio-news-portal-theme' ), 'square' => __( 'Square', 'advercio-news-portal-theme' ), 'plain' => __( 'Icon only, no ring', 'advercio-news-portal-theme' ) ), array( 'rounded' => array( '.anp-player__play' => 'border-radius:12px' ), 'square' => array( '.anp-player__play' => 'border-radius:0' ), 'plain' => array( '.anp-player__play' => 'border-color:transparent;background:transparent;box-shadow:none' ) ) );
	$s['play_position']   = $select( 'sections_video', __( 'Play button position', 'advercio-news-portal-theme' ), array( 'bottom-left' => __( 'Bottom left', 'advercio-news-portal-theme' ), 'top-left' => __( 'Top left', 'advercio-news-portal-theme' ) ), array( 'bottom-left' => array( '.anp-player__play' => 'left:14px;top:auto;bottom:14px;transform:none', '.anp-player__caption' => 'padding-left:76px' ), 'top-left' => array( '.anp-player__play' => 'left:14px;top:14px;transform:none' ) ) );
	$s['video_title_size'] = $size( 'sections_video', __( 'Video title size', 'advercio-news-portal-theme' ), 12, 30, array( array( '.anp-video .anp-card__title, .anp-block--video .anp-card--video-overlay .anp-card__title, .anp-player__caption .anp-card__title', 'font-size' ) ), array( 'original' => '16 / 16 / 16' ) );
	$s['video_title_weight'] = $select( 'sections_video', __( 'Video title weight', 'advercio-news-portal-theme' ), array( '600' => __( 'Semi-bold', 'advercio-news-portal-theme' ), '800' => __( 'Extra bold (original)', 'advercio-news-portal-theme' ) ), array( '600' => array( '.anp-video .anp-card__title' => 'font-weight:600' ), '800' => array() ) );
	$s['video_meta']      = $toggle( 'sections_video', __( 'Video dates', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '.anp-video .anp-meta, .anp-player__duration' => 'display:none' ) ) );
	$s['video_layout']    = $select( 'sections_video', __( 'Video card layout', 'advercio-news-portal-theme' ), array( 'below' => __( 'Title below the video', 'advercio-news-portal-theme' ), 'overlay' => __( 'Title over the video', 'advercio-news-portal-theme' ) ), array(), array( 'markup' => true, 'description' => __( 'Theme default: title over the bottom of the video; below the video when Video and Vishesh share a row on their own.', 'advercio-news-portal-theme' ) ) );

	$s['special_icon']    = array( 'section' => 'sections_special', 'label' => __( 'Vishesh heading icon', 'advercio-news-portal-theme' ), 'type' => 'select', 'choices' => array( '' => __( 'Theme default (set per section)', 'advercio-news-portal-theme' ), 'none' => __( 'No icon', 'advercio-news-portal-theme' ) ) + advercio_np_ap_icon_choices(), 'markup' => true );
	$s['special_bg']      = $color( 'sections_special', __( 'Vishesh section background', 'advercio-news-portal-theme' ), array( array( '.anp-block--special, .anp-band--special', 'background' ), array( '.anp-home-grid > .anp-block--special', 'padding', '14px' ), array( '.anp-home-grid > .anp-block--special', 'border-radius', 'var(--anp-radius)' ) ), '' );
	$s['special_heading'] = $select( 'sections_special', __( 'Vishesh heading style', 'advercio-news-portal-theme' ), array( 'underlined' => __( 'Underlined title', 'advercio-news-portal-theme' ), 'accent' => __( 'Accent border', 'advercio-news-portal-theme' ), 'minimal' => __( 'Minimal', 'advercio-news-portal-theme' ) ), advercio_np_ap_heading_css( '.anp-special ' ) );
	$s['special_ratio']   = $select( 'sections_special', __( 'Facebook image box ratio', 'advercio-news-portal-theme' ), array_diff_key( advercio_np_ap_ratio_choices( true ), array( '' => '' ) ), advercio_np_ap_ratio_css( '.anp-special .anp-card--facebook .anp-card__media', true ), array( 'description' => __( 'Theme default: 16 : 9. The complete Facebook image is always shown inside the box.', 'advercio-news-portal-theme' ) ) );
	$s['special_post_ratio'] = $select( 'sections_special', __( 'Vishesh post thumbnail ratio', 'advercio-news-portal-theme' ), array_diff_key( advercio_np_ap_ratio_choices(), array( '' => '' ) ), advercio_np_ap_ratio_css( '.anp-block--special .anp-card--row:not(.anp-card--facebook) .anp-card__media, .anp-special .anp-card--grid:not(.anp-card--facebook) .anp-card__media' ), array( 'description' => __( 'Theme default: 9 : 4 (phones 5 : 2).', 'advercio-news-portal-theme' ) ) );
	$s['special_fit']     = $select( 'sections_special', __( 'Facebook image fit', 'advercio-news-portal-theme' ), array( 'cover' => __( 'Fill the box (may crop the image)', 'advercio-news-portal-theme' ) ), array( 'cover' => array( '.anp-card__media--contain > .anp-img:not(.anp-img--backdrop)' => 'object-fit:cover' ) ), array( 'description' => __( 'Theme default: complete image on a blurred background.', 'advercio-news-portal-theme' ), 'warn' => array( 'value' => 'cover', 'message' => __( 'With “Fill the box”, parts of Facebook images may be cut off.', 'advercio-news-portal-theme' ) ) ) );
	$s['special_backdrop'] = $select(
		'sections_special',
		__( 'Space around Facebook images', 'advercio-news-portal-theme' ),
		array(
			'white' => __( 'White', 'advercio-news-portal-theme' ),
			'dark'  => __( 'Plain dark', 'advercio-news-portal-theme' ),
		),
		array(
			'white' => array( '.anp-card__media--contain' => 'background:#FFFFFF;box-shadow:inset 0 0 0 1px var(--anp-border)', '.anp-card__media--contain > .anp-img--backdrop' => 'display:none' ),
			'dark'  => array( '.anp-card__media--contain > .anp-img--backdrop' => 'display:none' ),
		),
		array( 'description' => __( 'When the whole image is shown, what fills the space beside or above it. Theme default: a blurred copy of the image.', 'advercio-news-portal-theme' ) )
	);
	$s['special_img_width'] = array( 'section' => 'sections_special', 'label' => __( 'Image width in Vishesh rows', 'advercio-news-portal-theme' ), 'type' => 'size', 'unit' => '%', 'min' => 25, 'max' => 60, 'step' => 1, 'responsive' => true, 'rules' => array( array( '.anp-block--special .anp-card--row', 'grid-template-columns', '{v} minmax(0,1fr)' ) ), 'original' => '45 / 45 / 41' );
	$s['special_text_pos'] = $select( 'sections_special', __( 'Text position', 'advercio-news-portal-theme' ), array( 'left' => __( 'Text left, image right', 'advercio-news-portal-theme' ), 'below' => __( 'Text below the image', 'advercio-news-portal-theme' ) ), array( 'left' => array( '.anp-block--special .anp-card--row > .anp-card__media' => 'order:2' ), 'below' => array( '.anp-block--special .anp-card--row' => 'grid-template-columns:1fr' ) ) );
	$s['special_title_size'] = $size( 'sections_special', __( 'Vishesh headline size', 'advercio-news-portal-theme' ), 12, 26, array( array( '.anp-special .anp-card__title, .anp-block--special .anp-card--row .anp-card__title', 'font-size' ) ), array( 'original' => '16 / 16 / 15' ) );
	$s['special_meta']    = $toggle( 'sections_special', __( 'Vishesh dates', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '.anp-special .anp-meta__date, .anp-block--special .anp-meta__date' => 'display:none' ) ) );
	$s['special_source']  = $toggle( 'sections_special', __( '“Facebook” source label', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '.anp-special .anp-meta__source, .anp-special .anp-card--facebook .anp-badge--text' => 'display:none' ) ) );
	$s['special_layout']  = $select( 'sections_special', __( 'Vishesh card layout', 'advercio-news-portal-theme' ), array( 'cards' => __( 'Boxed cards', 'advercio-news-portal-theme' ), 'text' => __( 'Headlines only (no images)', 'advercio-news-portal-theme' ) ), array( 'cards' => array( '.anp-block--special .anp-card--row' => 'padding:10px;background:#fff;border:1px solid var(--anp-border);border-radius:var(--anp-radius)', '.anp-block--special .anp-card--row + .anp-card--row' => 'margin-top:12px' ), 'text' => array( '.anp-block--special .anp-card--row' => 'grid-template-columns:1fr;border-bottom:1px solid var(--anp-border);padding:10px 0', '.anp-block--special .anp-card--row > .anp-card__media, .anp-block--special .anp-card--feature > .anp-card__media' => 'display:none' ) ) );
	$s['special_fb_layout'] = $select( 'sections_special', __( 'Latest Facebook post', 'advercio-news-portal-theme' ), array( 'feature' => __( 'Featured card (large image, text below)', 'advercio-news-portal-theme' ), 'row' => __( 'Small row beside the text (v1.1.1)', 'advercio-news-portal-theme' ) ), array(), array( 'markup' => true, 'description' => __( 'Theme default: a featured card when Video and Vishesh share a row on their own, otherwise a small row.', 'advercio-news-portal-theme' ) ) );
	$s['special_fb_excerpt'] = $toggle( 'sections_special', __( 'Facebook post text under the headline', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '.anp-special .anp-card--feature .anp-card__excerpt' => 'display:none' ) ) );
	$s['special_fb_link']  = $toggle( 'sections_special', __( '“Facebook पर देखें” link', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '.anp-special .anp-card__fb-link' => 'display:none' ) ) );

	/* ------------------------------------------------- Video & Vishesh row */
	$s['pair_columns']     = $select(
		'sections_pair',
		__( 'Column proportions (desktop & tablet)', 'advercio-news-portal-theme' ),
		array(
			'14-10'      => __( 'Wider video (58 : 42)', 'advercio-news-portal-theme' ),
			'13-11'      => __( 'Slightly wider video (54 : 46)', 'advercio-news-portal-theme' ),
			'11-13'      => __( 'Slightly wider Vishesh (46 : 54)', 'advercio-news-portal-theme' ),
			'10-14'      => __( 'Wider Vishesh (42 : 58)', 'advercio-news-portal-theme' ),
			'configured' => __( 'Use the widths set in Homepage Sections', 'advercio-news-portal-theme' ),
		),
		array(
			'14-10' => array( '.anp-home-grid' => '--anp-pair-video:14;--anp-pair-special:10' ),
			'13-11' => array( '.anp-home-grid' => '--anp-pair-video:13;--anp-pair-special:11' ),
			'11-13' => array( '.anp-home-grid' => '--anp-pair-video:11;--anp-pair-special:13' ),
			'10-14' => array( '.anp-home-grid' => '--anp-pair-video:10;--anp-pair-special:14' ),
		),
		array(
			'markup'      => true,
			'description' => __( 'Applies when Video and Vishesh share a homepage row on their own. Theme default: two equal columns that fill the row. Phones always stack the two sections. Column spacing: Homepage Layout → Space between side-by-side sections.', 'advercio-news-portal-theme' ),
		)
	);
	$s['pair_card_gap']    = $size( 'sections_pair', __( 'Space between image and headline', 'advercio-news-portal-theme' ), 4, 32, array( array( '.anp-home-grid', '--anp-pair-card-gap' ) ), array( 'responsive' => false, 'original' => '12' ) );
	$s['pair_title_size']  = $size( 'sections_pair', __( 'Headline size', 'advercio-news-portal-theme' ), 14, 28, array( array( '.anp-home-grid', '--anp-pair-title' ) ), array( 'original' => '19 / 19 / 18' ) );

	/* ----------------------------------------------------------------- Cards */
	$s['related_count']  = $select( 'cards_related', __( 'Number of related news', 'advercio-news-portal-theme' ), array( '3' => '3', '6' => '6', '8' => '8' ), array(), array( 'markup' => true, 'description' => __( 'Theme default: 4. When fewer related posts exist, the grid shows a balanced number of them (for example 4 of 5), so no row holds a lone card.', 'advercio-news-portal-theme' ) ) );
	$s['related_layout'] = $select( 'cards_related', __( 'Related news layout', 'advercio-news-portal-theme' ), array( 'two' => __( 'Two larger cards per row', 'advercio-news-portal-theme' ) ), array(), array( 'markup' => true, 'description' => __( 'Theme default: balanced: 4 in one row, 3 in one row, 6 or 8 in two rows; two per row on narrow screens.', 'advercio-news-portal-theme' ) ) );
	$s['card_preset'] = $select(
		'cards_style',
		__( 'Card preset', 'advercio-news-portal-theme' ),
		array(
			'compact' => __( 'Compact', 'advercio-news-portal-theme' ),
			'image'   => __( 'Image-focused', 'advercio-news-portal-theme' ),
			'minimal' => __( 'Minimal', 'advercio-news-portal-theme' ),
		),
		array(
			'compact' => array( '.anp-card--row' => 'padding-top:8px;padding-bottom:8px;gap:10px', '.anp-card__title' => 'margin-bottom:2px', '.anp-card--grid .anp-card__media' => 'margin-bottom:6px', '.anp-block__list--grid' => 'gap:10px' ),
			'image'   => array( '.anp-card--row' => 'grid-template-columns:50% minmax(0,1fr)', '.anp-card--grid .anp-card__media, .anp-card--lead .anp-card__media' => 'aspect-ratio:4/3', '.anp-card__media' => 'border-radius:10px' ),
			'minimal' => array( '.anp-card--row' => 'border-bottom-color:transparent', '.anp-card__media, .anp-card--row .anp-card__media, .anp-card--grid .anp-card__media' => 'border-radius:0', '.anp-card .anp-views' => 'display:none', '.anp-card .anp-badge' => 'display:none' ),
		),
		array( 'description' => __( '“Theme default” is the original editorial card. Presets are a starting point: the settings below still apply on top.', 'advercio-news-portal-theme' ) )
	);
	$s['card_image_pos']  = $select( 'cards_style', __( 'Thumbnail position (list cards)', 'advercio-news-portal-theme' ), array( 'right' => __( 'Right', 'advercio-news-portal-theme' ), 'top' => __( 'Above the text', 'advercio-news-portal-theme' ) ), array( 'right' => array( '.anp-card--row > .anp-card__media' => 'order:2' ), 'top' => array( '.anp-card--row' => 'grid-template-columns:1fr' ) ), array( 'description' => __( 'Theme default: left.', 'advercio-news-portal-theme' ) ) );
	$s['card_image_width'] = array( 'section' => 'cards_style', 'label' => __( 'Thumbnail width (list cards)', 'advercio-news-portal-theme' ), 'type' => 'size', 'unit' => '%', 'min' => 20, 'max' => 60, 'step' => 1, 'responsive' => true, 'rules' => array( array( '.anp-card--row, .anp-home-grid .anp-block--lead-list .anp-card--row, .anp-home-grid .anp-block--list .anp-card--row', 'grid-template-columns', '{v} minmax(0,1fr)' ) ), 'original' => '38–42 / – / 40' );
	$s['card_padding']    = $size( 'cards_style', __( 'Card padding', 'advercio-news-portal-theme' ), 0, 32, array( array( '.anp-card--row', 'padding' ), array( '.anp-card--grid .anp-card__body', 'padding', '{v} 0 0' ) ), array( 'original' => '12 / 12 / 10', 'description' => __( 'Space inside list cards; with a card background or border it frames the content.', 'advercio-news-portal-theme' ) ) );
	$s['card_gap']        = $size( 'cards_style', __( 'Space between cards', 'advercio-news-portal-theme' ), 0, 40, array( array( '.anp-block__list--grid, .anp-special__grid, .anp-related__grid', 'gap' ), array( '.anp-card--row + .anp-card--row', 'margin-top' ) ), array( 'original' => '16 / 16 / 12' ) );
	$s['card_radius']     = $size( 'cards_style', __( 'Corner radius', 'advercio-news-portal-theme' ), 0, 24, array( array( ':root', '--anp-radius' ) ), array( 'responsive' => false, 'original' => '6' ) );
	$s['card_border']     = $select( 'cards_style', __( 'Card border', 'advercio-news-portal-theme' ), array( 'solid' => __( 'Thin solid border', 'advercio-news-portal-theme' ), 'dashed' => __( 'Dashed divider lines', 'advercio-news-portal-theme' ), 'none' => __( 'No divider lines', 'advercio-news-portal-theme' ) ), array( 'solid' => array( '.anp-card--row, .anp-card--grid' => 'border:1px solid var(--anp-border);border-radius:var(--anp-radius)', '.anp-card--row' => 'padding-left:10px;padding-right:10px' ), 'dashed' => array( '.anp-card--row' => 'border-bottom-style:dashed' ), 'none' => array( '.anp-card--row, .anp-featured__side .anp-card--row + .anp-card--row' => 'border-color:transparent' ) ) );
	$s['card_border_width'] = $size( 'cards_style', __( 'Divider line thickness', 'advercio-news-portal-theme' ), 0, 4, array( array( '.anp-card--row', 'border-bottom-width' ) ), array( 'responsive' => false, 'original' => '1' ) );
	$s['card_shadow']     = $select( 'cards_style', __( 'Card shadow', 'advercio-news-portal-theme' ), array( 'soft' => __( 'Soft', 'advercio-news-portal-theme' ), 'medium' => __( 'Medium', 'advercio-news-portal-theme' ) ), array( 'soft' => array( '.anp-card--grid, .anp-card--row' => 'box-shadow:var(--anp-shadow)' ), 'medium' => array( '.anp-card--grid, .anp-card--row' => 'box-shadow:0 4px 14px rgba(20,43,69,.12)' ) ) );
	$s['card_hover']      = $select( 'cards_style', __( 'Hover effect', 'advercio-news-portal-theme' ), array( 'lift' => __( 'Lift', 'advercio-news-portal-theme' ), 'zoom' => __( 'Zoom image', 'advercio-news-portal-theme' ), 'none' => __( 'None', 'advercio-news-portal-theme' ) ), array( 'lift' => array( '.anp-card--grid, .anp-card--row' => 'transition:transform .2s, box-shadow .2s', '.anp-card--grid:hover, .anp-card--row:hover' => 'transform:translateY(-2px);box-shadow:0 6px 18px rgba(20,43,69,.12)' ), 'zoom' => array( '.anp-card .anp-card__media .anp-img' => 'transition:transform .35s', '.anp-card:hover .anp-card__media .anp-img' => 'transform:scale(1.05)' ), 'none' => array( '.anp-card__title a:hover' => 'color:inherit', '.anp-card--overlay .anp-card__link:hover .anp-img' => 'transform:none' ) ) );
	$s['card_title_weight'] = $select( 'cards_content', __( 'Headline weight', 'advercio-news-portal-theme' ), array( '600' => __( 'Semi-bold', 'advercio-news-portal-theme' ), '700' => __( 'Bold', 'advercio-news-portal-theme' ), '800' => __( 'Extra bold (original)', 'advercio-news-portal-theme' ) ), array( '600' => array( '.anp-card__title' => 'font-weight:600' ), '700' => array( '.anp-card__title' => 'font-weight:700' ), '800' => array() ) );
	$s['card_lines']      = array( 'section' => 'cards_content', 'label' => __( 'Headline line limit', 'advercio-news-portal-theme' ), 'type' => 'number', 'unit' => '', 'min' => 1, 'max' => 5, 'step' => 1, 'responsive' => true, 'rules' => array( array( '.anp-card--row .anp-card__title, .anp-card--grid .anp-card__title, .anp-card--video .anp-card__title, .anp-card--bullet .anp-card__title, .anp-card--lead .anp-card__title', '-webkit-line-clamp' ) ), 'original' => '2 (lead: 3)' );
	$s['card_date']       = $toggle( 'cards_content', __( 'Date', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '.anp-card .anp-meta__date, .anp-slide .anp-meta__date' => 'display:none', '.anp-card .anp-views::before' => 'display:none' ) ) );
	$s['card_author']     = $toggle( 'cards_content', __( 'Author name', 'advercio-news-portal-theme' ), array( 'show' => __( 'Show', 'advercio-news-portal-theme' ) ), array(), array( 'markup' => true, 'description' => __( 'Theme default: hidden on cards (shown on articles).', 'advercio-news-portal-theme' ) ) );
	$s['card_badge']      = $toggle( 'cards_content', __( 'Category badge', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '.anp-card .anp-badge, .anp-slide .anp-badge' => 'display:none' ) ) );
	$s['card_excerpt']    = $toggle( 'cards_content', __( 'Excerpt', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '.anp-card__excerpt, .anp-slide__excerpt' => 'display:none' ) ) );
	$s['card_meta']       = $toggle( 'cards_content', __( 'Whole metadata line', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '.anp-card .anp-meta, .anp-slide .anp-meta' => 'display:none' ) ) );
	$s['card_views']      = $toggle( 'cards_content', __( 'View counts (when a counter is configured)', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '.anp-views' => 'display:none' ) ) );

	/* ----------------------------------------------------------------- Media */
	$s['ratio_featured']   = $select( 'media_ratios', __( 'Featured slider image', 'advercio-news-portal-theme' ), array_diff_key( advercio_np_ap_ratio_choices(), array( '' => '' ) ), advercio_np_ap_ratio_css( '.anp-slide', false, true ), array( 'description' => __( 'Theme default: 695 : 370 (phones 25 : 12).', 'advercio-news-portal-theme' ) ) );
	$s['ratio_supporting'] = $select( 'media_ratios', __( 'Supporting story thumbnails', 'advercio-news-portal-theme' ), array_diff_key( advercio_np_ap_ratio_choices(), array( '' => '' ) ), advercio_np_ap_ratio_css( '.anp-featured__side .anp-card__media' ), array( 'description' => __( 'Theme default: 15 : 8.', 'advercio-news-portal-theme' ) ) );
	$s['ratio_lead']       = $select( 'media_ratios', __( 'Category lead image', 'advercio-news-portal-theme' ), array_diff_key( advercio_np_ap_ratio_choices(), array( '' => '' ) ), advercio_np_ap_ratio_css( '.anp-card--lead .anp-card__media, .anp-card--lead-compact .anp-card__media' ), array( 'description' => __( 'Theme default: 16 : 9 (compact lead 5 : 2).', 'advercio-news-portal-theme' ) ) );
	$s['ratio_thumb']      = $select( 'media_ratios', __( 'Category list & grid thumbnails', 'advercio-news-portal-theme' ), array_diff_key( advercio_np_ap_ratio_choices(), array( '' => '' ) ), advercio_np_ap_ratio_css( '.anp-block .anp-card--row .anp-card__media, .anp-card--grid .anp-card__media, .anp-card--bullet .anp-card__media' ), array( 'description' => __( 'Theme default: 15 : 8 (lists), 16 : 9 (grids).', 'advercio-news-portal-theme' ) ) );
	$s['ratio_gallery']    = $select( 'media_ratios', __( 'Gallery tiles', 'advercio-news-portal-theme' ), array( '4/3' => '4 : 3', '1/1' => '1 : 1', '3/2' => '3 : 2' ), array( '4/3' => array( '.anp-gallery__grid' => 'grid-auto-rows:calc((100cqi - 36px) / 4 * 3 / 4)', '@mobile .anp-gallery__grid' => 'grid-auto-rows:calc((100cqi - 8px) / 2 * 3 / 4)' ), '1/1' => array( '.anp-gallery__grid' => 'grid-auto-rows:calc((100cqi - 36px) / 4)', '@mobile .anp-gallery__grid' => 'grid-auto-rows:calc((100cqi - 8px) / 2)' ), '3/2' => array( '.anp-gallery__grid' => 'grid-auto-rows:calc((100cqi - 36px) / 4 * 2 / 3)', '@mobile .anp-gallery__grid' => 'grid-auto-rows:calc((100cqi - 8px) / 2 * 2 / 3)' ) ), array( 'description' => __( 'Theme default: 16 : 9.', 'advercio-news-portal-theme' ) ) );
	$s['media_fit']        = $select( 'media_style', __( 'Editorial thumbnails: fit', 'advercio-news-portal-theme' ), array( 'contain' => __( 'Show the complete image (may leave bars)', 'advercio-news-portal-theme' ) ), array( 'contain' => array( '.anp-card__media > .anp-img:not(.anp-img--yt-frame), .anp-slide__media > .anp-img' => 'object-fit:contain', '.anp-card__media, .anp-slide__media' => 'background:#E9ECF0' ) ), array( 'description' => __( 'Theme default: fill the card (a deliberate editorial crop). Complete media — YouTube and Facebook — always stays complete.', 'advercio-news-portal-theme' ) ) );
	$s['media_position']   = $select( 'media_style', __( 'Editorial thumbnails: focus point', 'advercio-news-portal-theme' ), array( 'top' => __( 'Top (keeps faces)', 'advercio-news-portal-theme' ), 'bottom' => __( 'Bottom', 'advercio-news-portal-theme' ), 'left' => __( 'Left', 'advercio-news-portal-theme' ), 'right' => __( 'Right', 'advercio-news-portal-theme' ) ), array( 'top' => array( '.anp-img' => 'object-position:50% 20%' ), 'bottom' => array( '.anp-img' => 'object-position:50% 100%' ), 'left' => array( '.anp-img' => 'object-position:0 50%' ), 'right' => array( '.anp-img' => 'object-position:100% 50%' ) ), array( 'description' => __( 'Theme default: centre.', 'advercio-news-portal-theme' ) ) );
	$s['media_radius']     = $size( 'media_style', __( 'Image corner radius', 'advercio-news-portal-theme' ), 0, 24, array( array( '.anp-card__media, .anp-slider, .anp-player', 'border-radius' ) ), array( 'responsive' => false, 'original' => '6' ) );
	$s['media_border']     = $select( 'media_style', __( 'Image border', 'advercio-news-portal-theme' ), array( 'thin' => __( 'Thin grey', 'advercio-news-portal-theme' ), 'accent' => __( 'Accent colour', 'advercio-news-portal-theme' ) ), array( 'thin' => array( '.anp-card__media' => 'box-shadow:inset 0 0 0 1px rgba(0,0,0,.1)', '.anp-card__media::after' => 'content:"";position:absolute;inset:0;border:1px solid rgba(0,0,0,.1);border-radius:inherit;pointer-events:none;z-index:2' ), 'accent' => array( '.anp-card__media::after' => 'content:"";position:absolute;inset:0;border:2px solid var(--anp-saffron);border-radius:inherit;pointer-events:none;z-index:2' ) ) );
	$s['media_hover']      = $select( 'media_style', __( 'Image hover effect', 'advercio-news-portal-theme' ), array( 'zoom' => __( 'Zoom', 'advercio-news-portal-theme' ), 'brighten' => __( 'Brighten', 'advercio-news-portal-theme' ), 'none' => __( 'None', 'advercio-news-portal-theme' ) ), array( 'zoom' => array( '.anp-card__media .anp-img' => 'transition:transform .35s', 'a.anp-card__media:hover .anp-img, .anp-card:hover a.anp-card__media .anp-img' => 'transform:scale(1.05)' ), 'brighten' => array( '.anp-card__media .anp-img' => 'transition:filter .25s', '.anp-card:hover .anp-card__media .anp-img' => 'filter:brightness(1.1)' ), 'none' => array( '.anp-card--overlay .anp-card__link:hover .anp-img' => 'transform:none' ) ) );
	$s['media_overlay']    = $select( 'media_style', __( 'Text overlay on images (slider, gallery, video)', 'advercio-news-portal-theme' ), array( 'light' => __( 'Lighter', 'advercio-news-portal-theme' ), 'strong' => __( 'Stronger', 'advercio-news-portal-theme' ) ), array( 'light' => array( '.anp-slide__media::after' => 'opacity:.7', '.anp-player__caption, .anp-card--overlay .anp-card__overlay' => 'opacity:.85' ), 'strong' => array( '.anp-slide__media::after' => 'background:linear-gradient(to top, rgba(8,12,20,.95) 0%, rgba(8,12,20,.75) 45%, rgba(8,12,20,.1) 75%)' ) ), array( 'description' => __( 'A lighter overlay can reduce the contrast of white headlines.', 'advercio-news-portal-theme' ) ) );
	$s['media_lazy']       = $select( 'media_style', __( 'Lazy loading', 'advercio-news-portal-theme' ), array( 'off' => __( 'Load all images immediately', 'advercio-news-portal-theme' ) ), array(), array( 'markup' => true, 'description' => __( 'Theme default: WordPress lazy-loads images further down the page, which is faster for visitors.', 'advercio-news-portal-theme' ), 'warn' => array( 'value' => 'off', 'message' => __( 'Loading every image immediately makes the homepage slower on phones.', 'advercio-news-portal-theme' ) ) ) );

	/* --------------------------------------------------------------- Sidebar */
	// v1.2.0 sidebar design (assets/css/sidebar.css). Widget settings set the
	// --anp-sb-* variables, so they apply to every kind of widget at once.
	$sb_titles = '.anp-sidebar .anp-widget__title, .anp-sidebar .anp-widget > .wp-block-group > .wp-block-heading:first-child, .anp-sidebar .anp-widget > .wp-block-heading:first-child, .anp-sidebar .anp-widget > .wp-block-group > h2:first-child, .anp-sidebar .anp-widget > .wp-block-group > h3:first-child, .anp-sidebar .wp-block-search__label';
	$sb_pseudo = static function ( $pseudo ) use ( $sb_titles ) {
		$out = array();
		foreach ( explode( ',', $sb_titles ) as $sel ) {
			$out[] = trim( $sel ) . '::' . $pseudo;
		}
		return implode( ', ', $out );
	};
	$sb_var    = static function ( $property ) {
		return array( array( '.anp-sidebar', $property ) );
	};
	$s['sidebar_style']    = $select( 'sidebar_layout', __( 'Sidebar design', 'advercio-news-portal-theme' ), array( 'classic' => __( 'Classic (plain widgets, as in v1.1.1)', 'advercio-news-portal-theme' ) ), array(), array( 'markup' => true, 'description' => __( 'Theme default: editorial widget cards with matching headings, search, video and link lists. The widget settings below apply to this design.', 'advercio-news-portal-theme' ) ) );
	$s['sidebar_visible']  = $select( 'sidebar_layout', __( 'Sidebar', 'advercio-news-portal-theme' ), array( 'hide-single' => __( 'Hide on articles', 'advercio-news-portal-theme' ), 'hide-archive' => __( 'Hide on category & archive pages', 'advercio-news-portal-theme' ), 'hide' => __( 'Hide everywhere', 'advercio-news-portal-theme' ) ), array( 'hide-single' => array( '.single .anp-layout--sidebar' => 'grid-template-columns:minmax(0,1fr)', '.single .anp-sidebar' => 'display:none' ), 'hide-archive' => array( '.archive .anp-layout--sidebar, .search .anp-layout--sidebar, .blog .anp-layout--sidebar' => 'grid-template-columns:minmax(0,1fr)', '.archive .anp-sidebar, .search .anp-sidebar, .blog .anp-sidebar' => 'display:none' ), 'hide' => array( '.anp-layout--sidebar' => 'grid-template-columns:minmax(0,1fr)', '.anp-sidebar' => 'display:none' ) ), array( 'description' => __( 'Theme default: shown when it contains widgets.', 'advercio-news-portal-theme' ) ) );
	$s['sidebar_small']    = $select( 'sidebar_layout', __( 'Sidebar on smaller screens', 'advercio-news-portal-theme' ), array( 'hide-mobile' => __( 'Hide on phones', 'advercio-news-portal-theme' ), 'hide-small' => __( 'Hide on tablets and phones', 'advercio-news-portal-theme' ) ), array( 'hide-mobile' => array( '@mobile .anp-sidebar' => 'display:none !important' ), 'hide-small' => array( '@tablet .anp-sidebar' => 'display:none !important', '@mobile .anp-sidebar' => 'display:none !important' ) ), array( 'description' => __( 'Theme default: after the article (two columns on tablets, one on phones).', 'advercio-news-portal-theme' ) ) );
	$s['sidebar_position'] = $select( 'sidebar_layout', __( 'Sidebar position', 'advercio-news-portal-theme' ), array( 'left' => __( 'Left', 'advercio-news-portal-theme' ) ), array( 'left' => array( '@desktop .anp-layout--sidebar' => 'grid-template-columns:var(--anp-sidebar-w,320px) minmax(0,1fr)', '@desktop .anp-layout--sidebar > .anp-sidebar' => 'order:-1' ) ), array( 'description' => __( 'Theme default: right.', 'advercio-news-portal-theme' ) ) );
	$s['sidebar_width']    = array( 'section' => 'sidebar_layout', 'label' => __( 'Sidebar width', 'advercio-news-portal-theme' ), 'type' => 'size', 'unit' => 'px', 'min' => 260, 'max' => 400, 'step' => 10, 'device' => 'desktop', 'rules' => array( array( ':root', '--anp-sidebar-w' ), array( '.anp-layout--sidebar', 'grid-template-columns', 'minmax(0,1fr) {v}' ) ), 'original' => '320' );
	$s['sidebar_gap']      = array( 'section' => 'sidebar_layout', 'label' => __( 'Gap between content and sidebar', 'advercio-news-portal-theme' ), 'type' => 'size', 'unit' => 'px', 'min' => 16, 'max' => 64, 'step' => 2, 'device' => 'desktop', 'rules' => array( array( '.anp-layout--sidebar', 'column-gap' ) ), 'original' => '36' );
	$s['sidebar_sticky']   = $select( 'sidebar_layout', __( 'Sticky sidebar', 'advercio-news-portal-theme' ), array( 'off' => __( 'Off: scrolls with the page', 'advercio-news-portal-theme' ) ), array( 'off' => array( '.anp-sidebar' => 'position:static' ) ), array( 'description' => __( 'Theme default: stays in view on computers through the whole article, previous/next links, related news and comments. A sidebar taller than the screen scrolls until its last widget is visible, then stays. It never covers the footer.', 'advercio-news-portal-theme' ) ) );
	$s['sidebar_sticky_gap'] = $size( 'sidebar_layout', __( 'Sticky sidebar: space below the menu bar', 'advercio-news-portal-theme' ), 0, 48, array( array( '.anp-sidebar', '--anp-sb-sticky-gap' ) ), array( 'responsive' => false, 'device' => 'desktop', 'original' => '16', 'description' => __( 'Also the space kept below a tall sidebar. The menu bar and the WordPress toolbar are measured automatically.', 'advercio-news-portal-theme' ) ) );
	$s['sidebar_bg']       = $color( 'sidebar_layout', __( 'Sidebar background', 'advercio-news-portal-theme' ), array( array( '.anp-sidebar', 'background' ), array( '.anp-sidebar', 'padding', '12px' ), array( '.anp-sidebar', 'border-radius', 'var(--anp-radius)' ) ), '' );
	$s['sidebar_youtube']  = $select( 'sidebar_layout', __( 'YouTube videos in the sidebar', 'advercio-news-portal-theme' ), array( 'player' => __( 'Standard YouTube player', 'advercio-news-portal-theme' ) ), array(), array( 'markup' => true, 'description' => __( 'Theme default: the video’s thumbnail with a play button and its title; the player loads when a visitor presses play.', 'advercio-news-portal-theme' ) ) );

	$s['widget_spacing']   = $size( 'sidebar_widgets', __( 'Space between widgets', 'advercio-news-portal-theme' ), 0, 48, $sb_var( '--anp-sb-gap' ), array( 'responsive' => false, 'original' => '20' ) );
	$s['widget_padding']   = $size( 'sidebar_widgets', __( 'Widget padding', 'advercio-news-portal-theme' ), 0, 32, $sb_var( '--anp-sb-pad' ), array( 'responsive' => false, 'original' => '16' ) );
	$s['widget_radius']    = $size( 'sidebar_widgets', __( 'Widget corner radius', 'advercio-news-portal-theme' ), 0, 20, $sb_var( '--anp-sb-radius' ), array( 'responsive' => false, 'original' => '6' ) );
	$s['widget_border']    = $select( 'sidebar_widgets', __( 'Widget frame', 'advercio-news-portal-theme' ), array( 'none' => __( 'None (flat, no padding)', 'advercio-news-portal-theme' ), 'shadow' => __( 'Soft shadow', 'advercio-news-portal-theme' ), 'top' => __( 'Navy top line', 'advercio-news-portal-theme' ) ), array( 'none' => array( '.anp-sidebar > .anp-widget' => 'border:0;padding:0;background:transparent;border-radius:0' ), 'shadow' => array( '.anp-sidebar > .anp-widget' => 'border-color:transparent;box-shadow:0 1px 3px rgba(20,43,69,.08),0 4px 14px rgba(20,43,69,.06)' ), 'top' => array( '.anp-sidebar > .anp-widget' => 'border-top:3px solid var(--anp-navy)' ) ), array( 'description' => __( 'Theme default: thin border.', 'advercio-news-portal-theme' ) ) );
	$s['widget_bg']        = $color( 'sidebar_widgets', __( 'Widget background', 'advercio-news-portal-theme' ), $sb_var( '--anp-sb-widget-bg' ), '#FFFFFF' );
	$s['widget_border_color'] = $color( 'sidebar_widgets', __( 'Widget border colour', 'advercio-news-portal-theme' ), $sb_var( '--anp-sb-border' ), '#E3E6EA' );
	$s['widget_title_style'] = $select( 'sidebar_widgets', __( 'Widget heading style', 'advercio-news-portal-theme' ), array( 'line' => __( 'Navy line with saffron underline (v1.1.1)', 'advercio-news-portal-theme' ), 'boxed' => __( 'Navy box', 'advercio-news-portal-theme' ), 'simple' => __( 'Simple (no lines)', 'advercio-news-portal-theme' ) ), array( 'line' => array( $sb_titles => 'border-bottom:2px solid var(--anp-navy);padding-bottom:6px', $sb_pseudo( 'after' ) => 'height:3px;bottom:-2px;width:64px' ), 'boxed' => array( $sb_titles => 'background:var(--anp-navy);color:#fff;border:0;padding:8px 12px;border-radius:var(--anp-sb-radius)', $sb_pseudo( 'after' ) => 'display:none' ), 'simple' => array( $sb_titles => 'border:0;padding-bottom:0', $sb_pseudo( 'after' ) => 'display:none' ) ), array( 'description' => __( 'Theme default: saffron marker, thin line and a short saffron underline.', 'advercio-news-portal-theme' ) ) );
	$s['widget_title_mark'] = $select( 'sidebar_widgets', __( 'Heading marker', 'advercio-news-portal-theme' ), array( 'none' => __( 'None', 'advercio-news-portal-theme' ) ), array( 'none' => array( $sb_pseudo( 'before' ) => 'display:none' ) ), array( 'description' => __( 'Theme default: a short saffron bar before the heading.', 'advercio-news-portal-theme' ) ) );
	$s['widget_title_size'] = $size( 'sidebar_widgets', __( 'Widget heading size', 'advercio-news-portal-theme' ), 13, 26, $sb_var( '--anp-sb-title-size' ), array( 'responsive' => false, 'original' => '17' ) );
	$s['widget_title_color'] = $color( 'sidebar_widgets', __( 'Widget heading colour', 'advercio-news-portal-theme' ), $sb_var( '--anp-sb-title' ), '#142B45' );
	$s['widget_text_color'] = $color( 'sidebar_widgets', __( 'Widget text colour', 'advercio-news-portal-theme' ), $sb_var( '--anp-sb-text' ), '#17212B' );
	$s['widget_link_color'] = $color( 'sidebar_widgets', __( 'Widget link colour', 'advercio-news-portal-theme' ), $sb_var( '--anp-sb-link' ), '#17212B' );
	$s['widget_accent']    = $color( 'sidebar_widgets', __( 'Widget accent colour', 'advercio-news-portal-theme' ), $sb_var( '--anp-sb-accent' ), '#ED7015', array( 'description' => __( 'Heading marker, underline and list arrows.', 'advercio-news-portal-theme' ) ) );
	$s['widget_list_icon'] = $select( 'sidebar_widgets', __( 'Arrows before links in lists', 'advercio-news-portal-theme' ), array( 'none' => __( 'None', 'advercio-news-portal-theme' ) ), array( 'none' => array( '.anp-sidebar li > a::before, .anp-sidebar .wp-block-navigation-item > a::before' => 'display:none' ) ), array( 'description' => __( 'Theme default: a small saffron arrow before menu, page and category links.', 'advercio-news-portal-theme' ) ) );

	/* --------------------------------------------------------------- Buttons */
	$btn = '.anp-button, .anp-banner__button, .anp-newsletter__form button';
	$s['button_shape']    = $select( 'buttons_style', __( 'Button shape', 'advercio-news-portal-theme' ), array( 'square' => __( 'Square', 'advercio-news-portal-theme' ), 'rounded' => __( 'Slightly rounded', 'advercio-news-portal-theme' ), 'pill' => __( 'Pill-shaped', 'advercio-news-portal-theme' ) ), array( 'square' => array( $btn => 'border-radius:0' ), 'rounded' => array( $btn => 'border-radius:6px' ), 'pill' => array( $btn => 'border-radius:999px' ) ) );
	$s['button_height']   = $size( 'buttons_style', __( 'Button height', 'advercio-news-portal-theme' ), 28, 64, array( array( $btn, 'min-height' ) ), array( 'responsive' => false, 'warn' => array( 'below' => 32, 'message' => __( 'Buttons lower than 32px are hard to tap.', 'advercio-news-portal-theme' ) ) ) );
	$s['button_padding']  = $size( 'buttons_style', __( 'Button padding (left & right)', 'advercio-news-portal-theme' ), 6, 48, array( array( $btn, 'padding-left' ), array( $btn, 'padding-right' ) ), array( 'responsive' => false, 'original' => '14–20' ) );
	$s['button_border']   = $size( 'buttons_style', __( 'Button border width', 'advercio-news-portal-theme' ), 0, 4, array( array( $btn, 'border', '{v} solid var(--anp-btn-border, currentColor)' ) ), array( 'responsive' => false, 'original' => '0' ) );
	$s['button_border_color'] = $color( 'buttons_style', __( 'Button border colour', 'advercio-news-portal-theme' ), array( array( ':root', '--anp-btn-border' ) ), '' );
	$s['button_size']     = $size( 'buttons_style', __( 'Button font size', 'advercio-news-portal-theme' ), 11, 22, array( array( $btn, 'font-size' ) ), array( 'responsive' => false, 'original' => '13–16' ) );
	$s['button_weight']   = $select( 'buttons_style', __( 'Button font weight', 'advercio-news-portal-theme' ), array( '400' => __( 'Regular', 'advercio-news-portal-theme' ), '600' => __( 'Semi-bold', 'advercio-news-portal-theme' ), '800' => __( 'Extra bold', 'advercio-news-portal-theme' ) ), array( '400' => array( $btn => 'font-weight:400' ), '600' => array( $btn => 'font-weight:600' ), '800' => array( $btn => 'font-weight:800' ) ) );
	$s['button_bg']       = $color( 'buttons_style', __( 'Button background', 'advercio-news-portal-theme' ), array( array( $btn, 'background' ) ), '#B95710' );
	$s['button_text']     = $color( 'buttons_style', __( 'Button text', 'advercio-news-portal-theme' ), array( array( $btn, 'color' ) ), '#FFFFFF' );
	$s['button_hover_bg'] = $color( 'buttons_style', __( 'Button hover background', 'advercio-news-portal-theme' ), array( array( '.anp-button:hover, .anp-banner__link:hover .anp-banner__button, .anp-newsletter__form button:hover', 'background' ) ), '#A51D16' );
	$s['button_hover_text'] = $color( 'buttons_style', __( 'Button hover text', 'advercio-news-portal-theme' ), array( array( '.anp-button:hover, .anp-banner__link:hover .anp-banner__button, .anp-newsletter__form button:hover', 'color' ) ), '#FFFFFF' );
	$s['button_transition'] = array( 'section' => 'buttons_style', 'label' => __( 'Transition duration', 'advercio-news-portal-theme' ), 'type' => 'size', 'unit' => 'ms', 'min' => 0, 'max' => 800, 'step' => 50, 'rules' => array( array( $btn, 'transition', 'background-color {v}, color {v}, border-color {v}' ) ), 'original' => '0' );
	$s['button_icon_size'] = $size( 'buttons_style', __( 'Button icon size', 'advercio-news-portal-theme' ), 10, 28, array( array( '.anp-button .anp-icon, .anp-banner__button .anp-icon', 'width' ), array( '.anp-button .anp-icon, .anp-banner__button .anp-icon', 'height' ) ), array( 'responsive' => false, 'original' => '14' ) );
	$s['button_icon_pos'] = $select( 'buttons_style', __( 'Button icon position', 'advercio-news-portal-theme' ), array( 'before' => __( 'Before the text', 'advercio-news-portal-theme' ) ), array( 'before' => array( '.anp-button, .anp-banner__button' => 'flex-direction:row-reverse' ) ), array( 'description' => __( 'Theme default: after the text.', 'advercio-news-portal-theme' ) ) );
	$s['link_underline']  = $select( 'buttons_links', __( 'Links in article text', 'advercio-news-portal-theme' ), array( 'hover' => __( 'Underline on hover only', 'advercio-news-portal-theme' ), 'none' => __( 'Never underlined', 'advercio-news-portal-theme' ) ), array( 'hover' => array( '.entry-content a' => 'text-decoration:none', '.entry-content a:hover' => 'text-decoration:underline' ), 'none' => array( '.entry-content a' => 'text-decoration:none' ) ), array( 'description' => __( 'Theme default: always underlined (recommended for accessibility).', 'advercio-news-portal-theme' ), 'warn' => array( 'value' => 'none', 'message' => __( 'Links without underline are hard to spot for colour-blind visitors.', 'advercio-news-portal-theme' ) ) ) );
	$s['link_color_btn']  = $color( 'buttons_links', __( 'Link colour (article text)', 'advercio-news-portal-theme' ), array(), '', array( 'alias' => 'color_link' ) );
	$s['link_hover_btn']  = $color( 'buttons_links', __( 'Link hover colour', 'advercio-news-portal-theme' ), array(), '', array( 'alias' => 'color_link_hover' ) );

	/* ---------------------------------------------------------------- Footer */
	$s['footer_preset']   = $select( 'footer_layout', __( 'Footer layout', 'advercio-news-portal-theme' ), array( 'stacked' => __( 'Stacked & centred', 'advercio-news-portal-theme' ), 'spacious' => __( 'Spacious row', 'advercio-news-portal-theme' ) ), array( 'stacked' => array( '.anp-footer__main' => 'flex-direction:column;justify-content:center;text-align:center;gap:14px', '.anp-footer__bottom-inner' => 'justify-content:center;text-align:center', '.anp-footer__menu--inline' => 'justify-content:center' ), 'spacious' => array( '.anp-footer__main' => 'padding-top:28px;padding-bottom:28px;gap:24px 48px' ) ), array( 'description' => __( 'Theme default: compact navy row.', 'advercio-news-portal-theme' ) ) );
	$s['footer_padding']  = $size( 'footer_layout', __( 'Footer padding (top & bottom)', 'advercio-news-portal-theme' ), 0, 80, array( array( '.anp-footer__main', 'padding-top' ), array( '.anp-footer__main', 'padding-bottom' ) ), array( 'original' => '8 / 8 / 18' ) );
	$s['footer_margin']   = $size( 'footer_layout', __( 'Space above the footer', 'advercio-news-portal-theme' ), 0, 80, array( array( '.anp-footer', 'margin-top' ) ), array( 'responsive' => false, 'original' => '18' ) );
	$s['footer_logo']     = $size( 'footer_layout', __( 'Footer logo height', 'advercio-news-portal-theme' ), 20, 120, array( array( '.anp-footer__logo-img', 'height' ) ), array( 'responsive' => false, 'original' => '46' ) );
	$s['footer_social']   = $size( 'footer_layout', __( 'Social icon size', 'advercio-news-portal-theme' ), 16, 48, array( array( '.anp-social--footer a', 'width' ), array( '.anp-social--footer a', 'height' ), array( '.anp-social--footer .anp-icon', 'width', 'calc({v} * .75)' ), array( '.anp-social--footer .anp-icon', 'height', 'calc({v} * .75)' ) ), array( 'responsive' => false, 'original' => '24' ) );
	$s['footer_columns']  = $select( 'footer_layout', __( 'Columns in the extended footer', 'advercio-news-portal-theme' ), array( '2' => '2', '3' => '3', '4' => '4' ), array( '2' => array( '@desktop .anp-footer__grid' => 'grid-template-columns:repeat(2,minmax(0,1fr))' ), '3' => array( '@desktop .anp-footer__grid' => 'grid-template-columns:repeat(3,minmax(0,1fr))' ), '4' => array( '@desktop .anp-footer__grid' => 'grid-template-columns:repeat(4,minmax(0,1fr))' ) ), array( 'description' => __( 'Theme default: automatic.', 'advercio-news-portal-theme' ) ) );
	$s['footer_text_size'] = $size( 'footer_layout', __( 'Footer text size', 'advercio-news-portal-theme' ), 11, 20, array( array( '.anp-footer', 'font-size' ) ), array( 'responsive' => false, 'original' => '14', 'warn' => $small_text ) );
	$s['footer_bg']        = $color( 'footer_colors', __( 'Footer background', 'advercio-news-portal-theme' ), array(), '', array( 'alias' => 'color_footer_bg' ) );
	$s['footer_text']      = $color( 'footer_colors', __( 'Footer text', 'advercio-news-portal-theme' ), array(), '', array( 'alias' => 'color_footer_text' ) );
	$s['footer_heading']   = $color( 'footer_colors', __( 'Footer headings', 'advercio-news-portal-theme' ), array(), '', array( 'alias' => 'color_footer_heading' ) );
	$s['footer_link']      = $color( 'footer_colors', __( 'Footer links', 'advercio-news-portal-theme' ), array(), '', array( 'alias' => 'color_footer_link' ) );
	$s['footer_strip_bg']  = $color( 'footer_colors', __( 'Copyright strip background', 'advercio-news-portal-theme' ), array(), '', array( 'alias' => 'color_footer_strip_bg' ) );
	$s['footer_strip']     = $color( 'footer_colors', __( 'Copyright strip text', 'advercio-news-portal-theme' ), array(), '', array( 'alias' => 'color_footer_strip' ) );

	/* ---------------------------------------------------------------- Mobile */
	$s['m_header_height'] = array( 'section' => 'mobile_header', 'label' => __( 'Mobile header height', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'header_height', 'alias_device' => 'mobile' );
	$s['m_logo_height']   = array( 'section' => 'mobile_header', 'label' => __( 'Mobile logo height', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'logo_height', 'alias_device' => 'mobile' );
	$s['m_brand_size']    = array( 'section' => 'mobile_header', 'label' => __( 'Mobile branding title size', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'brand_title_size', 'alias_device' => 'mobile' );
	$s['m_menu_style']    = array( 'section' => 'mobile_header', 'label' => __( 'Mobile menu style', 'advercio-news-portal-theme' ), 'type' => 'select', 'alias' => 'mobile_menu_style' );
	$s['m_catbar_height'] = array( 'section' => 'mobile_header', 'label' => __( 'Category bar height', 'advercio-news-portal-theme' ), 'type' => 'size', 'unit' => 'px', 'min' => 28, 'max' => 56, 'step' => 1, 'device' => 'mobile', 'rules' => array( array( '.anp-catbar__menu a', 'min-height' ) ), 'original' => '34' );
	$s['m_body_size']     = array( 'section' => 'mobile_content', 'label' => __( 'Mobile body text size', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'body_size', 'alias_device' => 'mobile' );
	$s['m_card_size']     = array( 'section' => 'mobile_content', 'label' => __( 'Mobile card headline size', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'card_size', 'alias_device' => 'mobile' );
	$s['m_body_line']     = array( 'section' => 'mobile_content', 'label' => __( 'Mobile line height', 'advercio-news-portal-theme' ), 'type' => 'number', 'alias' => 'body_line', 'alias_device' => 'mobile' );
	$s['m_section_gap']   = array( 'section' => 'mobile_content', 'label' => __( 'Mobile space between sections', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'home_section_gap', 'alias_device' => 'mobile' );
	$s['m_card_padding']  = array( 'section' => 'mobile_content', 'label' => __( 'Mobile card padding', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'card_padding', 'alias_device' => 'mobile' );
	$s['m_thumb_width']   = array( 'section' => 'mobile_content', 'label' => __( 'Mobile thumbnail width', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'card_image_width', 'alias_device' => 'mobile' );
	$s['m_image_ratio']   = $select( 'mobile_content', __( 'Mobile list thumbnail ratio', 'advercio-news-portal-theme' ), array_diff_key( advercio_np_ap_ratio_choices(), array( '' => '' ) ), advercio_np_ap_ratio_css( '.anp-card--row .anp-card__media, .anp-card--lead-compact .anp-card__media, .anp-card--bullet .anp-card__media', false, false, '@mobile ' ), array( 'description' => __( 'Theme default: 5 : 2 rows.', 'advercio-news-portal-theme' ) ) );
	$s['m_gutter']        = array( 'section' => 'mobile_content', 'label' => __( 'Mobile side margin', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'container_padding', 'alias_device' => 'mobile' );
	$s['m_footer_pad']    = array( 'section' => 'mobile_content', 'label' => __( 'Mobile footer padding', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'footer_padding', 'alias_device' => 'mobile' );
	$s['m_bnav_height']   = array( 'section' => 'mobile_nav', 'label' => __( 'Bottom navigation height', 'advercio-news-portal-theme' ), 'type' => 'size', 'unit' => 'px', 'min' => 48, 'max' => 80, 'step' => 1, 'device' => 'mobile', 'rules' => array( array( ':root', '--anp-bottom-nav-h' ) ), 'original' => '56', 'warn' => array( 'below' => 52, 'message' => __( 'A bottom bar lower than 52px leaves little room for labels.', 'advercio-news-portal-theme' ) ) );
	$s['m_bnav_icon']     = array( 'section' => 'mobile_nav', 'label' => __( 'Bottom navigation icon size', 'advercio-news-portal-theme' ), 'type' => 'size', 'unit' => 'px', 'min' => 16, 'max' => 32, 'step' => 1, 'device' => 'mobile', 'rules' => array( array( '.anp-bottom-nav__link .anp-icon', 'width' ), array( '.anp-bottom-nav__link .anp-icon', 'height' ) ), 'original' => '22' );
	$s['m_bnav_label']    = array( 'section' => 'mobile_nav', 'label' => __( 'Bottom navigation label size', 'advercio-news-portal-theme' ), 'type' => 'size', 'unit' => 'px', 'min' => 9, 'max' => 16, 'step' => 1, 'device' => 'mobile', 'rules' => array( array( '.anp-bottom-nav__link', 'font-size' ) ), 'original' => '13 (11 on very narrow phones)', 'warn' => array( 'below' => 11, 'message' => __( 'Labels below 11px are hard to read.', 'advercio-news-portal-theme' ) ) );
	$s['m_hide_ticker']   = $toggle( 'mobile_visible', __( 'Breaking-news ticker on phones', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '@mobile .anp-ticker' => 'display:none' ) ) );
	$s['m_hide_shortcuts'] = $toggle( 'mobile_visible', __( 'Category shortcut tiles on phones', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '@mobile .anp-shortcuts' => 'display:none' ) ) );
	$s['m_hide_catbar']   = $toggle( 'mobile_visible', __( 'Category bar on phones', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '@mobile .anp-catbar' => 'display:none' ) ), array( 'description' => __( 'The menu button still opens the full menu.', 'advercio-news-portal-theme' ) ) );
	$s['m_hide_gallery']  = $toggle( 'mobile_visible', __( 'Photo gallery on phones', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '@mobile .anp-gallery, @mobile .anp-band--gallery' => 'display:none' ) ) );
	$s['m_hide_banner']   = $toggle( 'mobile_visible', __( 'Campaign banner on phones', 'advercio-news-portal-theme' ), $hide_only, array( 'hide' => array( '@mobile .anp-banner' => 'display:none' ) ) );
	$s['m_hide_skyline']  = array( 'section' => 'mobile_visible', 'label' => __( 'Skyline decoration on phones', 'advercio-news-portal-theme' ), 'type' => 'select', 'alias' => 'skyline_mobile' );
	$s['m_hide_tagline']  = array( 'section' => 'mobile_visible', 'label' => __( 'Tagline', 'advercio-news-portal-theme' ), 'type' => 'select', 'alias' => 'tagline_visible' );

	/* ----------------------------------------------------------- Backgrounds */
	$s['bg_color']        = $color( 'bg_page', __( 'Website background colour', 'advercio-news-portal-theme' ), array( array( ':root', '--anp-page-bg' ) ), '#FFFFFF' );
	$s['bg_image']        = array( 'section' => 'bg_page', 'label' => __( 'Background image', 'advercio-news-portal-theme' ), 'type' => 'url', 'rules' => array( array( 'body', 'background-image', 'url("{v}")' ) ), 'description' => __( 'Optional. An image from this site’s Media Library. Content areas stay white unless you change their colour.', 'advercio-news-portal-theme' ) );
	$s['bg_position']     = $select( 'bg_page', __( 'Background position', 'advercio-news-portal-theme' ), array( 'top' => __( 'Top', 'advercio-news-portal-theme' ), 'center' => __( 'Centre', 'advercio-news-portal-theme' ), 'bottom' => __( 'Bottom', 'advercio-news-portal-theme' ) ), array( 'top' => array( 'body' => 'background-position:50% 0' ), 'center' => array( 'body' => 'background-position:50% 50%' ), 'bottom' => array( 'body' => 'background-position:50% 100%' ) ) );
	$s['bg_repeat']       = $select( 'bg_page', __( 'Background repeat', 'advercio-news-portal-theme' ), array( 'no-repeat' => __( 'No repeat', 'advercio-news-portal-theme' ), 'repeat' => __( 'Tile', 'advercio-news-portal-theme' ), 'repeat-x' => __( 'Repeat across', 'advercio-news-portal-theme' ) ), array( 'no-repeat' => array( 'body' => 'background-repeat:no-repeat' ), 'repeat' => array( 'body' => 'background-repeat:repeat' ), 'repeat-x' => array( 'body' => 'background-repeat:repeat-x' ) ) );
	$s['bg_size']         = $select( 'bg_page', __( 'Background size', 'advercio-news-portal-theme' ), array( 'cover' => __( 'Cover the page', 'advercio-news-portal-theme' ), 'contain' => __( 'Fit', 'advercio-news-portal-theme' ), 'auto' => __( 'Original size', 'advercio-news-portal-theme' ) ), array( 'cover' => array( 'body' => 'background-size:cover;background-attachment:fixed' ), 'contain' => array( 'body' => 'background-size:contain' ), 'auto' => array( 'body' => 'background-size:auto' ) ) );
	$s['bg_gradient']     = $select( 'bg_page', __( 'Subtle gradient', 'advercio-news-portal-theme' ), array( 'warm' => __( 'Warm (peach) from the top', 'advercio-news-portal-theme' ), 'cool' => __( 'Cool (grey-blue) from the top', 'advercio-news-portal-theme' ) ), array( 'warm' => array( 'body' => 'background-image:linear-gradient(#FCEFE4, rgba(252,239,228,0) 480px)' ), 'cool' => array( 'body' => 'background-image:linear-gradient(#EEF2F6, rgba(238,242,246,0) 480px)' ) ), array( 'description' => __( 'Ignored when a background image is set.', 'advercio-news-portal-theme' ) ) );
	$s['bg_content']      = $color( 'bg_page', __( 'Content area background (with a page background)', 'advercio-news-portal-theme' ), array( array( '.anp-main', 'background' ) ), '' );
	$s['bg_band_light']   = $color( 'bg_sections', __( '“Light grey band” sections', 'advercio-news-portal-theme' ), array(), '', array( 'alias' => 'color_band_light' ) );
	$s['bg_band_navy']    = $color( 'bg_sections', __( '“Navy band” sections', 'advercio-news-portal-theme' ), array(), '', array( 'alias' => 'color_band_navy' ) );
	$s['bg_pattern']      = $select( 'bg_sections', __( 'Pattern on band sections', 'advercio-news-portal-theme' ), array( 'dots' => __( 'Fine dots', 'advercio-news-portal-theme' ), 'lines' => __( 'Diagonal lines', 'advercio-news-portal-theme' ) ), array( 'dots' => array( '.anp-band.anp-bg--light, .anp-band.anp-bg--navy' => 'background-image:radial-gradient(rgba(20,43,69,.07) 1px, transparent 1px);background-size:14px 14px' ), 'lines' => array( '.anp-band.anp-bg--light, .anp-band.anp-bg--navy' => 'background-image:repeating-linear-gradient(135deg, rgba(20,43,69,.05) 0 1px, transparent 1px 12px)' ) ) );
	$s['deco_border']     = $select( 'bg_sections', __( 'Decorative border', 'advercio-news-portal-theme' ), array( 'top' => __( 'Accent bar at the top of the page', 'advercio-news-portal-theme' ), 'tricolour' => __( 'Saffron–white–green bar at the top', 'advercio-news-portal-theme' ) ), array( 'top' => array( 'body' => 'border-top:4px solid var(--anp-saffron)' ), 'tricolour' => array( 'body' => 'border-top:5px solid;border-image:linear-gradient(90deg,#FF9933 33.3%,#FFFFFF 33.3% 66.6%,#138808 66.6%) 1' ) ) );
	$s['deco_divider']    = $select( 'bg_sections', __( 'Divider style (section rules & column dividers)', 'advercio-news-portal-theme' ), array( 'dashed' => __( 'Dashed', 'advercio-news-portal-theme' ), 'dotted' => __( 'Dotted', 'advercio-news-portal-theme' ), 'accent' => __( 'Accent colour', 'advercio-news-portal-theme' ) ), array( 'dashed' => array( '.anp-section-head' => 'border-bottom-style:dashed', '.anp-home-grid > .anp-has-divider::before' => 'background:repeating-linear-gradient(#D5D9DE 0 6px, transparent 6px 10px)' ), 'dotted' => array( '.anp-section-head' => 'border-bottom-style:dotted', '.anp-home-grid > .anp-has-divider::before' => 'background:repeating-linear-gradient(#C9CED4 0 2px, transparent 2px 5px)' ), 'accent' => array( '.anp-section-head' => 'border-bottom-color:var(--anp-saffron)', '.anp-home-grid > .anp-has-divider::before' => 'background:color-mix(in srgb, var(--anp-saffron) 45%, #fff)' ) ) );
	$s['bg_skyline_mobile'] = array( 'section' => 'bg_sections', 'label' => __( 'Skyline decoration on phones', 'advercio-news-portal-theme' ), 'type' => 'select', 'alias' => 'skyline_mobile' );

	/* ---------------------------------------------------------------- Layout */
	/*
	 * v1.2.6 boxed layout (computers only): the page outside is a light colour and the whole site
	 * (header, content, footer) sits in a centred white box. <html> paints the outside, <body> is the box,
	 * so no template change is needed. Full-width article blocks stay inside the box.
	 */
	$s['site_layout'] = $select(
		'layout_site',
		__( 'Site layout on computers', 'advercio-news-portal-theme' ),
		array( 'boxed' => __( 'Boxed: the site in a centred white box', 'advercio-news-portal-theme' ) ),
		array(
			'boxed' => array(
				'@desktop html'                       => 'background-color:var(--anp-outer-bg, #EEF0F3)',
				'@desktop body'                       => 'max-width:var(--anp-box-width, 1220px);margin:var(--anp-box-gap, 24px) auto;box-shadow:var(--anp-box-edge, 0 1px 3px rgba(20,43,69,.06), 0 6px 24px rgba(20,43,69,.08))',
				'@desktop .entry-content .alignfull' => 'margin-left:0;margin-right:0;width:100%;max-width:100%',
			),
		),
		array( 'description' => __( 'Theme default: full width. Tablets and phones always use the full screen width.', 'advercio-news-portal-theme' ) )
	);
	$s['box_width']    = $size( 'layout_site', __( 'Box width', 'advercio-news-portal-theme' ), 1000, 1600, array( array( ':root', '--anp-box-width' ) ), array( 'responsive' => false, 'device' => 'desktop', 'original' => '1220' ) );
	$s['box_outer_bg'] = $color( 'layout_site', __( 'Colour outside the box', 'advercio-news-portal-theme' ), array( array( ':root', '--anp-outer-bg' ) ), '#EEF0F3' );
	$s['box_gap']      = $size( 'layout_site', __( 'Space above and below the box', 'advercio-news-portal-theme' ), 0, 80, array( array( ':root', '--anp-box-gap' ) ), array( 'responsive' => false, 'device' => 'desktop', 'original' => '24' ) );
	$s['box_edge']     = $select(
		'layout_site',
		__( 'Box edge', 'advercio-news-portal-theme' ),
		array(
			'border' => __( 'Thin border', 'advercio-news-portal-theme' ),
			'none'   => __( 'None', 'advercio-news-portal-theme' ),
		),
		array(
			'border' => array( ':root' => '--anp-box-edge:0 0 0 1px var(--anp-border)' ),
			'none'   => array( ':root' => '--anp-box-edge:none' ),
		),
		array( 'description' => __( 'Theme default: a soft shadow.', 'advercio-news-portal-theme' ) )
	);

	$s['content_width']   = $size( 'layout_widths', __( 'Article text width (without sidebar)', 'advercio-news-portal-theme' ), 560, 1100, array( array( '.anp-article', 'max-width' ) ), array( 'responsive' => false, 'device' => 'desktop', 'original' => '820' ) );
	$s['container_padding'] = $size( 'layout_widths', __( 'Side padding of the page', 'advercio-news-portal-theme' ), 4, 48, array( array( ':root', '--anp-gutter' ) ), array( 'original' => '16 / 16 / 6', 'warn' => array( 'below' => 6, 'message' => __( 'Less than 6px lets text touch the screen edge on phones.', 'advercio-news-portal-theme' ) ) ) );
	$s['layout_section_gap'] = array( 'section' => 'layout_spacing', 'label' => __( 'Section gap (homepage rows)', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'home_section_gap' );
	$s['layout_column_gap']  = array( 'section' => 'layout_spacing', 'label' => __( 'Column gap (homepage)', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'home_column_gap' );
	$s['layout_row_gap']     = $size( 'layout_spacing', __( 'Row gap inside card grids', 'advercio-news-portal-theme' ), 0, 48, array( array( '.anp-block__list--grid, .anp-special__grid, .anp-related__grid, .anp-gallery__grid', 'row-gap' ) ), array( 'original' => '12–20' ) );
	$s['layout_band_pad']    = array( 'section' => 'layout_spacing', 'label' => __( 'Section padding (full-width bands)', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'home_band_pad' );
	$s['layout_header_pad']  = array( 'section' => 'layout_spacing', 'label' => __( 'Header spacing', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'header_padding' );
	$s['layout_footer_pad']  = array( 'section' => 'layout_spacing', 'label' => __( 'Footer spacing', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'footer_padding' );
	$s['layout_card_gap']    = array( 'section' => 'layout_spacing', 'label' => __( 'Card spacing', 'advercio-news-portal-theme' ), 'type' => 'size', 'alias' => 'card_gap' );
	$s['layout_page_pad']    = $size( 'layout_spacing', __( 'Space above & below page content', 'advercio-news-portal-theme' ), 0, 80, array( array( '.anp-layout', 'padding-top' ), array( '.anp-layout', 'padding-bottom', 'calc({v} * 1.6)' ) ), array( 'original' => '24' ) );

	/**
	 * Filter the appearance schema (add settings for child themes / plugins).
	 *
	 * @param array $s Schema.
	 */
	$s = apply_filters( 'advercio_np_appearance_schema', $s );

	// Resolve aliases: an alias control edits another setting (same stored value).
	foreach ( $s as $k => $d ) {
		$s[ $k ]['panel'] = advercio_np_ap_panel_of( $d['section'] );
		if ( ! empty( $d['alias'] ) && isset( $s[ $d['alias'] ] ) ) {
			$target = $s[ $d['alias'] ];
			$s[ $k ] = array_merge( $target, array( 'section' => $d['section'], 'label' => $d['label'], 'alias' => $d['alias'], 'alias_device' => isset( $d['alias_device'] ) ? $d['alias_device'] : '', 'panel' => $s[ $k ]['panel'] ) );
		}
	}
	return $s;
}

/**
 * Panel id of a section id.
 *
 * @param string $section Section id.
 * @return string
 */
function advercio_np_ap_panel_of( $section ) {
	foreach ( advercio_np_ap_panels() as $panel => $p ) {
		if ( isset( $p['sections'][ $section ] ) ) {
			return $panel;
		}
	}
	return '';
}

/**
 * Icon choices (labels from the theme icon library).
 *
 * @return array<string,string>
 */
function advercio_np_ap_icon_choices() {
	$out = array();
	foreach ( advercio_np_icon_library() as $name => $icon ) {
		$out[ $name ] = isset( $icon['label'] ) ? $icon['label'] : $name;
	}
	return $out;
}

/**
 * CSS blocks for the section heading styles, scoped by a selector prefix.
 *
 * @param string $scope Prefix ('' = all sections, '.anp-video ' …).
 * @return array
 */
function advercio_np_ap_heading_css( $scope ) {
	$h = $scope . '.anp-section-head';
	$t = $scope . '.anp-section-head__title';
	return array(
		'original'   => array(),
		'underlined' => array( $h => 'border-bottom-color:transparent', $t => 'box-shadow:inset 0 -3px 0 var(--anp-saffron)' ),
		'accent'     => array( $h => 'border-bottom:0;border-left:4px solid var(--anp-saffron);padding-left:10px;background:linear-gradient(90deg, var(--anp-bg), transparent)', $t => 'color:var(--anp-navy)' ),
		'minimal'    => array( $h => 'border-bottom:0', $scope . '.anp-section-head__icon' => 'display:none', $t => 'font-weight:700' ),
	);
}

/**
 * CSS blocks for aspect-ratio choices.
 *
 * @param string $selector Target selector.
 * @param bool   $natural  Support "natural".
 * @param bool   $slide    Featured slide (uses aspect-ratio on the slide itself).
 * @param string $device   Optional '@mobile ' prefix.
 * @return array
 */
function advercio_np_ap_ratio_css( $selector, $natural = false, $slide = false, $device = '' ) {
	$out = array();
	foreach ( array_keys( advercio_np_ap_ratio_choices( $natural ) ) as $ratio ) {
		if ( '' === $ratio ) {
			continue;
		}
		if ( 'natural' === $ratio ) {
			$out[ $ratio ] = array(
				$device . $selector                         => 'aspect-ratio:auto;height:auto',
				$device . $selector . ' > .anp-img:not(.anp-img--backdrop)' => 'height:auto',
			);
			continue;
		}
		$out[ $ratio ] = array( $device . $selector => 'aspect-ratio:' . $ratio . ( $slide ? '' : ';height:auto' ) );
	}
	return $out;
}

/**
 * Settings of the existing News Portal option shown in the Customizer as well
 * (bound to the same stored value — never duplicated).
 *
 * @return array<string,array{path:string,section:string,label:string,type:string,choices?:array}>
 */
function advercio_np_ap_bound_settings() {
	return array(
		'design.navy'             => array( 'section' => 'colors_brand', 'label' => __( 'Navy (primary)', 'advercio-news-portal-theme' ), 'type' => 'color' ),
		'design.saffron'          => array( 'section' => 'colors_brand', 'label' => __( 'Saffron (accent)', 'advercio-news-portal-theme' ), 'type' => 'color' ),
		'design.red'              => array( 'section' => 'colors_brand', 'label' => __( 'Deep red (titles, breaking)', 'advercio-news-portal-theme' ), 'type' => 'color' ),
		'design.bg'               => array( 'section' => 'colors_brand', 'label' => __( 'Light background', 'advercio-news-portal-theme' ), 'type' => 'color' ),
		'design.text'             => array( 'section' => 'colors_brand', 'label' => __( 'Primary text', 'advercio-news-portal-theme' ), 'type' => 'color' ),
		'design.muted'            => array( 'section' => 'colors_brand', 'label' => __( 'Secondary text', 'advercio-news-portal-theme' ), 'type' => 'color' ),
		'design.container'        => array( 'section' => 'layout_widths', 'label' => __( 'Website maximum content width (px)', 'advercio-news-portal-theme' ), 'type' => 'number' ),
		'general.topbar_enabled'  => array( 'section' => 'header_elements', 'label' => __( 'Show the top information bar', 'advercio-news-portal-theme' ), 'type' => 'checkbox' ),
		'general.search_enabled'  => array( 'section' => 'header_elements', 'label' => __( 'Show the search button', 'advercio-news-portal-theme' ), 'type' => 'checkbox' ),
		'general.skyline_enabled' => array( 'section' => 'header_elements', 'label' => __( 'Show the heritage skyline decoration', 'advercio-news-portal-theme' ), 'type' => 'checkbox' ),
		'ticker.enabled'          => array( 'section' => 'ticker_motion', 'label' => __( 'Show the breaking-news ticker', 'advercio-news-portal-theme' ), 'type' => 'checkbox' ),
		'ticker.duration'         => array( 'section' => 'ticker_motion', 'label' => __( 'Seconds per headline (scrolling speed)', 'advercio-news-portal-theme' ), 'type' => 'number' ),
		'ticker.controls'         => array( 'section' => 'ticker_motion', 'label' => __( 'Show previous / next arrows', 'advercio-news-portal-theme' ), 'type' => 'checkbox' ),
		'ticker.label'            => array( 'section' => 'ticker_style', 'label' => __( 'Ticker label text', 'advercio-news-portal-theme' ), 'type' => 'text' ),
		'media.video_title'       => array( 'section' => 'sections_video', 'label' => __( 'Video section title', 'advercio-news-portal-theme' ), 'type' => 'text' ),
		'media.video_count'       => array( 'section' => 'sections_video', 'label' => __( 'Number of videos (full-width layout)', 'advercio-news-portal-theme' ), 'type' => 'number' ),
		'media.special_title'     => array( 'section' => 'sections_special', 'label' => __( 'Vishesh section title', 'advercio-news-portal-theme' ), 'type' => 'text' ),
		'media.special_count'     => array( 'section' => 'sections_special', 'label' => __( 'Number of posts (full-width layout)', 'advercio-news-portal-theme' ), 'type' => 'number' ),
		'footer.newsletter_enabled' => array( 'section' => 'footer_layout', 'label' => __( 'Show the newsletter form', 'advercio-news-portal-theme' ), 'type' => 'checkbox' ),
		'footer.rss'              => array( 'section' => 'footer_layout', 'label' => __( 'Show the RSS icon', 'advercio-news-portal-theme' ), 'type' => 'checkbox' ),
		'footer.powered_by'       => array( 'section' => 'footer_layout', 'label' => __( 'Show “Powered by Advercio”', 'advercio-news-portal-theme' ), 'type' => 'checkbox' ),
		'mobile.bottom_nav'       => array( 'section' => 'mobile_nav', 'label' => __( 'Show the bottom navigation on phones', 'advercio-news-portal-theme' ), 'type' => 'checkbox' ),
	);
}

/**
 * Component presets. Each lists only the settings it changes; applying one
 * never touches other settings.
 *
 * @return array<string,array{label:string,choices:array<string,array{label:string,values:array}>}>
 */
function advercio_np_ap_presets() {
	return array(
		'header'   => array(
			'label'   => __( 'Header', 'advercio-news-portal-theme' ),
			'choices' => array(
				'original' => array( 'label' => __( 'Original VSK Awadh', 'advercio-news-portal-theme' ), 'values' => array( 'header_preset' => '', 'header_height' => '', 'header_padding' => '', 'logo_height' => '', 'header_border' => '', 'header_shadow' => '' ) ),
				'compact'  => array( 'label' => __( 'Compact', 'advercio-news-portal-theme' ), 'values' => array( 'header_preset' => 'compact', 'header_height' => '', 'header_padding' => '', 'logo_height' => '', 'header_border' => 'thin', 'header_shadow' => '' ) ),
				'spacious' => array( 'label' => __( 'Spacious', 'advercio-news-portal-theme' ), 'values' => array( 'header_preset' => 'spacious', 'header_height' => '', 'header_padding' => '', 'logo_height' => '', 'header_border' => '', 'header_shadow' => 'soft' ) ),
			),
		),
		'nav'      => array(
			'label'   => __( 'Navigation', 'advercio-news-portal-theme' ),
			'choices' => array(
				'original' => array( 'label' => __( 'Original', 'advercio-news-portal-theme' ), 'values' => array( 'nav_preset' => '', 'nav_height' => '', 'nav_align' => '', 'nav_hover' => '', 'nav_active' => '', 'nav_border' => '' ) ),
				'standard' => array( 'label' => __( 'Standard', 'advercio-news-portal-theme' ), 'values' => array( 'nav_preset' => 'standard', 'nav_height' => '', 'nav_align' => '', 'nav_hover' => 'underline', 'nav_active' => 'underline', 'nav_border' => '' ) ),
				'compact'  => array( 'label' => __( 'Compact', 'advercio-news-portal-theme' ), 'values' => array( 'nav_preset' => 'compact', 'nav_height' => '', 'nav_align' => '', 'nav_hover' => '', 'nav_active' => '', 'nav_border' => '' ) ),
				'centered' => array( 'label' => __( 'Centred', 'advercio-news-portal-theme' ), 'values' => array( 'nav_preset' => 'centered', 'nav_height' => '', 'nav_align' => '', 'nav_hover' => 'underline', 'nav_active' => 'underline', 'nav_border' => 'bottom' ) ),
			),
		),
		'cards'    => array(
			'label'   => __( 'News cards', 'advercio-news-portal-theme' ),
			'choices' => array(
				'original' => array( 'label' => __( 'Original editorial', 'advercio-news-portal-theme' ), 'values' => array( 'card_preset' => '', 'card_border' => '', 'card_shadow' => '', 'card_hover' => '', 'card_padding' => '' ) ),
				'compact'  => array( 'label' => __( 'Compact', 'advercio-news-portal-theme' ), 'values' => array( 'card_preset' => 'compact', 'card_border' => '', 'card_shadow' => '', 'card_hover' => '', 'card_padding' => '' ) ),
				'image'    => array( 'label' => __( 'Image-focused', 'advercio-news-portal-theme' ), 'values' => array( 'card_preset' => 'image', 'card_border' => '', 'card_shadow' => '', 'card_hover' => 'zoom', 'card_padding' => '' ) ),
				'minimal'  => array( 'label' => __( 'Minimal', 'advercio-news-portal-theme' ), 'values' => array( 'card_preset' => 'minimal', 'card_border' => 'none', 'card_shadow' => '', 'card_hover' => 'none', 'card_padding' => '' ) ),
			),
		),
		'headings' => array(
			'label'   => __( 'Section headings', 'advercio-news-portal-theme' ),
			'choices' => array(
				'original'   => array( 'label' => __( 'Original', 'advercio-news-portal-theme' ), 'values' => array( 'heading_preset' => '', 'heading_icons' => '', 'heading_rule_width' => '' ) ),
				'underlined' => array( 'label' => __( 'Underlined', 'advercio-news-portal-theme' ), 'values' => array( 'heading_preset' => 'underlined', 'heading_icons' => '', 'heading_rule_width' => '' ) ),
				'accent'     => array( 'label' => __( 'Accent border', 'advercio-news-portal-theme' ), 'values' => array( 'heading_preset' => 'accent', 'heading_icons' => '', 'heading_rule_width' => '' ) ),
				'minimal'    => array( 'label' => __( 'Minimal', 'advercio-news-portal-theme' ), 'values' => array( 'heading_preset' => 'minimal', 'heading_icons' => 'hide', 'heading_rule_width' => '' ) ),
			),
		),
		'buttons'  => array(
			'label'   => __( 'Buttons', 'advercio-news-portal-theme' ),
			'choices' => array(
				'square'  => array( 'label' => __( 'Square', 'advercio-news-portal-theme' ), 'values' => array( 'button_shape' => 'square' ) ),
				'rounded' => array( 'label' => __( 'Slightly rounded', 'advercio-news-portal-theme' ), 'values' => array( 'button_shape' => 'rounded' ) ),
				'pill'    => array( 'label' => __( 'Pill', 'advercio-news-portal-theme' ), 'values' => array( 'button_shape' => 'pill' ) ),
			),
		),
	);
}

/**
 * Pairs checked for colour contrast: foreground key, background key,
 * description, minimum ratio. Keys may be appearance settings or
 * 'design.*' tokens; empty values fall back to the original colour.
 *
 * @return array
 */
function advercio_np_ap_contrast_pairs() {
	return array(
		array( 'color_nav_text', 'color_nav_bg', __( 'Menu text on the menu bar', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'color_topbar_text', 'color_topbar_bg', __( 'Top bar text', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'color_brand_title', 'color_header_bg', __( 'Branding title on the header', 'advercio-news-portal-theme' ), 3 ),
		array( 'color_dropdown_text', 'color_dropdown_bg', __( 'Dropdown text', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'color_ticker_label', 'color_ticker_label_bg', __( 'Ticker label', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'color_ticker_text', 'color_ticker_bg', __( 'Ticker headlines', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'color_section_title', 'bg_color', __( 'Section titles on the page background', 'advercio-news-portal-theme' ), 3 ),
		array( 'color_heading', 'bg_color', __( 'Headlines on the page background', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'color_bullet_title', 'bg_color', __( 'News list points on the page background', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'color_meta', 'bg_color', __( 'Dates and metadata', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'color_link', 'bg_color', __( 'Links in articles', 'advercio-news-portal-theme' ), 3 ),
		array( 'color_shortcut_text', 'color_shortcut_bg', __( 'Shortcut tile labels', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'button_text', 'button_bg', __( 'Button text', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'button_hover_text', 'button_hover_bg', __( 'Button text on hover', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'color_footer_text', 'color_footer_bg', __( 'Footer text', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'color_footer_link', 'color_footer_bg', __( 'Footer links', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'color_footer_strip', 'color_footer_strip_bg', __( 'Copyright strip text', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'color_bottom_nav', 'color_bottom_nav_bg', __( 'Bottom navigation labels', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'design.text', 'bg_color', __( 'Body text on the page background', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'widget_title_color', 'widget_bg', __( 'Widget headings', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'widget_text_color', 'widget_bg', __( 'Widget text', 'advercio-news-portal-theme' ), 4.5 ),
		array( 'widget_link_color', 'widget_bg', __( 'Widget links', 'advercio-news-portal-theme' ), 4.5 ),
	);
}
