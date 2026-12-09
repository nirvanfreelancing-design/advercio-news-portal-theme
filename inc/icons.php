<?php
/**
 * Inline SVG icon library.
 *
 * Icons are simple 24×24 stroke glyphs drawn for this theme. They are output
 * inline so they inherit currentColor and need no extra HTTP requests.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Raw SVG inner markup keyed by icon name.
 *
 * @return array<string,array{label:string,svg:string,fill?:bool}>
 */
function advercio_np_icon_library() {
	static $icons = null;
	if ( null !== $icons ) {
		return $icons;
	}

	$icons = array(
		// Editorial / category icons.
		'flag'      => array( 'label' => __( 'Flag (Nation)', 'advercio-news-portal-theme' ), 'svg' => '<path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/>' ),
		'people'    => array( 'label' => __( 'People (Society)', 'advercio-news-portal-theme' ), 'svg' => '<circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><path d="M15 14.2c.6-.1 1.3-.2 2-.2 2.8 0 4 2 4 5"/>' ),
		'diya'      => array( 'label' => __( 'Lamp (Culture)', 'advercio-news-portal-theme' ), 'svg' => '<path d="M12 3c1.5 2 2 3.3 2 4.5a2 2 0 0 1-4 0C10 6.3 10.5 5 12 3z"/><path d="M3 13h18c0 3.9-4 6-9 6s-9-2.1-9-6z"/><path d="M9 21h6"/>' ),
		'book'      => array( 'label' => __( 'Book (Education)', 'advercio-news-portal-theme' ), 'svg' => '<path d="M3 5c3-1 6-1 9 1v14c-3-2-6-2-9-1z"/><path d="M21 5c-3-1-6-1-9 1v14c3-2 6-2 9-1z"/>' ),
		'temple'    => array( 'label' => __( 'Temple (Religion)', 'advercio-news-portal-theme' ), 'svg' => '<path d="M12 2v3"/><path d="M8 10l4-5 4 5"/><path d="M6 10h12"/><path d="M5 21V13h14v8"/><path d="M4 21h16"/><path d="M10 21v-4h4v4"/>' ),
		'map'       => array( 'label' => __( 'Map pin (State)', 'advercio-news-portal-theme' ), 'svg' => '<path d="M12 21s-7-6.1-7-11a7 7 0 0 1 14 0c0 4.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>' ),
		'bulb'      => array( 'label' => __( 'Bulb (Opinion)', 'advercio-news-portal-theme' ), 'svg' => '<path d="M9 18h6"/><path d="M10 21h4"/><path d="M8.5 14.5A6 6 0 1 1 15.5 14.5c-.9.8-1.5 1.8-1.5 3h-4c0-1.2-.6-2.2-1.5-3z"/>' ),
		'star'      => array( 'label' => __( 'Star (Special)', 'advercio-news-portal-theme' ), 'svg' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>' ),
		'mic'       => array( 'label' => __( 'Microphone (Media)', 'advercio-news-portal-theme' ), 'svg' => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0"/><path d="M12 18v3"/>' ),
		'video'     => array( 'label' => __( 'Video', 'advercio-news-portal-theme' ), 'svg' => '<rect x="3" y="6" width="13" height="12" rx="1.5"/><path d="M16 10l5-3v10l-5-3z"/>' ),
		'camera'    => array( 'label' => __( 'Camera (Gallery)', 'advercio-news-portal-theme' ), 'svg' => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>' ),
		'news'      => array( 'label' => __( 'Newspaper', 'advercio-news-portal-theme' ), 'svg' => '<path d="M4 5h13v14H6a2 2 0 0 1-2-2z"/><path d="M17 9h3v8a2 2 0 0 1-2 2"/><path d="M7 9h7M7 12h7M7 15h4"/>' ),
		'heart'     => array( 'label' => __( 'Heart (Service)', 'advercio-news-portal-theme' ), 'svg' => '<path d="M12 20s-8-4.6-8-10a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 5.4-8 10-8 10z"/>' ),
		'leaf'      => array( 'label' => __( 'Leaf (Environment)', 'advercio-news-portal-theme' ), 'svg' => '<path d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15"/><path d="M5 19l7-7"/>' ),
		'globe'     => array( 'label' => __( 'Globe (World)', 'advercio-news-portal-theme' ), 'svg' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3c2.5 2.7 3.8 5.7 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3z"/>' ),
		'calendar'  => array( 'label' => __( 'Calendar (Events)', 'advercio-news-portal-theme' ), 'svg' => '<rect x="3" y="5" width="18" height="16" rx="1.5"/><path d="M3 10h18M8 3v4M16 3v4"/>' ),
		// Solid editorial icons (reference style: filled saffron glyphs).
		'flag-solid'   => array( 'label' => __( 'Flag, solid (Nation)', 'advercio-news-portal-theme' ), 'fill' => true, 'svg' => '<rect x="4" y="2.5" width="2" height="19" rx="1"/><path d="M6 3.5c3.5-1.6 6.5 1.7 10.5.2 1.1-.4 2.6-.3 3.5.2-1.5 1.7-2.3 3.3-2 5.3-1.4.7-3.2.8-4.8.4C10.7 9 8.9 8 6 9.3z"/>' ),
		'people-solid' => array( 'label' => __( 'People, solid (Society)', 'advercio-news-portal-theme' ), 'fill' => true, 'svg' => '<circle cx="12" cy="7" r="3.2"/><circle cx="5.5" cy="9" r="2.4"/><circle cx="18.5" cy="9" r="2.4"/><path d="M6.5 19.5c0-3.6 2.4-6.3 5.5-6.3s5.5 2.7 5.5 6.3z"/><path d="M1 19c0-2.8 1.8-5 4.5-5 1 0 1.8.3 2.5.8-1.2 1.2-2 2.7-2.3 4.2z"/><path d="M23 19c0-2.8-1.8-5-4.5-5-1 0-1.8.3-2.5.8 1.2 1.2 2 2.7 2.3 4.2z"/>' ),
		'temple-solid' => array( 'label' => __( 'Temple, solid (Culture)', 'advercio-news-portal-theme' ), 'fill' => true, 'svg' => '<path d="M11.4 1h1.2v2.2l2.6 1-2.6.8V5.5c1.6 1.4 2.7 3.6 3 6H8.4c.3-2.4 1.4-4.6 3-6z"/><path d="M4.5 11.2c.5-1.4 1.3-2.4 2.3-3 .6 1 .9 2 1 3z"/><path d="M19.5 11.2c-.5-1.4-1.3-2.4-2.3-3-.6 1-.9 2-1 3z"/><path d="M3 12.5h18v1.6H3z"/><path d="M4 15h16v6.5h-5.5v-4a2.5 2.5 0 0 0-5 0v4H4z"/><path d="M1.5 22h21v1.3h-21z"/>' ),
		'mortarboard'  => array( 'label' => __( 'Graduation cap (Education)', 'advercio-news-portal-theme' ), 'fill' => true, 'svg' => '<path d="M12 3L1 8.5 12 14l9-4.5V16h1.6V8.5z"/><path d="M5.5 12.6v4.2c0 1.8 3 3.7 6.5 3.7s6.5-1.9 6.5-3.7v-4.2L12 16z"/>' ),
		'om'           => array( 'label' => __( 'Om (Religion)', 'advercio-news-portal-theme' ), 'fill' => true, 'svg' => '<text x="12" y="20" font-size="21" text-anchor="middle" font-weight="700">ॐ</text>' ),
		'state-map'    => array( 'label' => __( 'State map, solid (State)', 'advercio-news-portal-theme' ), 'fill' => true, 'svg' => '<path d="M2 9.5l3-2.2 2.6.7 1.8-2.3 2.7 1.1 1.7-.9 2.4 1.9 2.9.3 1.5 2.3 2.4 1.2-1.2 2.3-2.6.4-1.5 2.4-3.2.6-1.8 1.9-2.7-.8-1.4-2.1-3-.6L5.1 13 2.6 12z"/>' ),
		'book-solid'   => array( 'label' => __( 'Open book, solid (Opinion)', 'advercio-news-portal-theme' ), 'fill' => true, 'svg' => '<path d="M2 4.5c3.3-.8 6.5-.4 9 1.4v14.5c-2.5-1.6-5.7-2-9-1.2z"/><path d="M22 4.5c-3.3-.8-6.5-.4-9 1.4v14.5c2.5-1.6 5.7-2 9-1.2z"/><path d="M4 8.5h5M4 11h5M4 13.5h5M15 8.5h5M15 11h5M15 13.5h5" stroke="#fff" stroke-width="1"/>' ),
		'image-solid'  => array( 'label' => __( 'Picture, solid (Gallery / Special)', 'advercio-news-portal-theme' ), 'fill' => true, 'svg' => '<path d="M2 4h20v16H2zM4 6v9.5l4.5-4.5 3.5 3.5 2.5-2.5L20 17.5V6z" fill-rule="evenodd"/><circle cx="15.5" cy="9" r="1.8"/>' ),
		'play-circle'  => array( 'label' => __( 'Play button, solid (Video)', 'advercio-news-portal-theme' ), 'fill' => true, 'svg' => '<circle cx="12" cy="12" r="10.5"/><path d="M9.6 7.5v9l7.2-4.5z" fill="#fff"/>' ),
		'home-solid'   => array( 'label' => __( 'Home, solid', 'advercio-news-portal-theme' ), 'fill' => true, 'svg' => '<path d="M12 2.5L1.5 11h3v10h6v-6.5h3V21h6V11h3z"/>' ),
		'video-solid'  => array( 'label' => __( 'Video, solid', 'advercio-news-portal-theme' ), 'fill' => true, 'svg' => '<path d="M4.5 4h15A2.5 2.5 0 0 1 22 6.5v11a2.5 2.5 0 0 1-2.5 2.5h-15A2.5 2.5 0 0 1 2 17.5v-11A2.5 2.5 0 0 1 4.5 4zm5.2 4.2v7.6L16 12z" fill-rule="evenodd"/>' ),
		'image'        => array( 'label' => __( 'Picture (Gallery)', 'advercio-news-portal-theme' ), 'svg' => '<rect x="3" y="4.5" width="18" height="15" rx="1.5"/><path d="M3 16l5-5 4 4 3-3 6 6"/><circle cx="15.5" cy="9" r="1.5"/>' ),
		'circle-play'  => array( 'label' => __( 'Play button (Video)', 'advercio-news-portal-theme' ), 'svg' => '<circle cx="12" cy="12" r="9"/><path d="M10 8.5v7l5.5-3.5z"/>' ),
		'rss'          => array( 'label' => __( 'RSS feed', 'advercio-news-portal-theme' ), 'svg' => '<path d="M5 11a8 8 0 0 1 8 8M5 5a14 14 0 0 1 14 14"/><circle cx="6" cy="18" r="1.3"/>' ),
		// Interface icons.
		'home'      => array( 'label' => __( 'Home', 'advercio-news-portal-theme' ), 'svg' => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h5v-6h4v6h5V10"/>' ),
		'bell'      => array( 'label' => __( 'Bell (Updates)', 'advercio-news-portal-theme' ), 'svg' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/>' ),
		'search'    => array( 'label' => __( 'Search', 'advercio-news-portal-theme' ), 'svg' => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>' ),
		'menu'      => array( 'label' => __( 'Menu', 'advercio-news-portal-theme' ), 'svg' => '<path d="M4 6h16M4 12h16M4 18h16"/>' ),
		'close'     => array( 'label' => __( 'Close', 'advercio-news-portal-theme' ), 'svg' => '<path d="M6 6l12 12M18 6L6 18"/>' ),
		'play'      => array( 'label' => __( 'Play', 'advercio-news-portal-theme' ), 'svg' => '<path d="M8 5v14l11-7z"/>', 'fill' => true ),
		'chevron-left'  => array( 'label' => __( 'Previous', 'advercio-news-portal-theme' ), 'svg' => '<path d="M15 5l-7 7 7 7"/>' ),
		'chevron-right' => array( 'label' => __( 'Next', 'advercio-news-portal-theme' ), 'svg' => '<path d="M9 5l7 7-7 7"/>' ),
		'chevron-down'  => array( 'label' => __( 'Expand', 'advercio-news-portal-theme' ), 'svg' => '<path d="M5 9l7 7 7-7"/>' ),
		'clock'     => array( 'label' => __( 'Clock', 'advercio-news-portal-theme' ), 'svg' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>' ),
		'eye'       => array( 'label' => __( 'Views', 'advercio-news-portal-theme' ), 'svg' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>' ),
		'user'      => array( 'label' => __( 'User', 'advercio-news-portal-theme' ), 'svg' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/>' ),
		'phone'     => array( 'label' => __( 'Phone', 'advercio-news-portal-theme' ), 'svg' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a1 1 0 0 1-1 1A16 16 0 0 1 4 5a1 1 0 0 1 1-1z"/>' ),
		'mail'      => array( 'label' => __( 'Email', 'advercio-news-portal-theme' ), 'svg' => '<rect x="3" y="5" width="18" height="14" rx="1.5"/><path d="M3 7l9 6 9-6"/>' ),
		'link'      => array( 'label' => __( 'Link', 'advercio-news-portal-theme' ), 'svg' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>' ),
		'arrow-right' => array( 'label' => __( 'Arrow', 'advercio-news-portal-theme' ), 'svg' => '<path d="M4 12h15M13 6l6 6-6 6"/>' ),
		// Brand-style solid social glyphs (top bar), coloured via CSS.
		'youtube-solid'   => array( 'label' => 'YouTube (solid)', 'fill' => true, 'svg' => '<rect x="1.5" y="4.5" width="21" height="15" rx="4.5"/><path d="M10 8.8v6.4l5.4-3.2z" fill="#fff"/>' ),
		'facebook-solid'  => array( 'label' => 'Facebook (solid)', 'fill' => true, 'svg' => '<circle cx="12" cy="12" r="10.5"/><path d="M13.2 22.4v-7.6h2.6l.4-3h-3V9.9c0-.9.3-1.5 1.5-1.5h1.6V5.7c-.3 0-1.2-.1-2.3-.1-2.3 0-3.8 1.4-3.8 3.9v2.3H7.6v3h2.6v7.4z" fill="#fff"/>' ),
		'x-solid'         => array( 'label' => 'X (solid)', 'fill' => true, 'svg' => '<path d="M17.8 2.5h3.3l-7.2 8.2 8.4 11.1h-6.6l-5.2-6.8-5.9 6.8H1.3l7.7-8.8L1 2.5h6.8l4.7 6.2zm-1.2 17.4h1.8L7 4.3H5z"/>' ),
		'instagram-solid' => array( 'label' => 'Instagram (solid)', 'fill' => true, 'svg' => '<rect x="2" y="2" width="20" height="20" rx="5.5"/><rect x="5.5" y="5.5" width="13" height="13" rx="4" fill="none" stroke="#fff" stroke-width="1.8"/><circle cx="12" cy="12" r="3" fill="none" stroke="#fff" stroke-width="1.8"/><circle cx="17.2" cy="6.8" r="1" fill="#fff"/>' ),
		// Social glyphs (simplified, monochrome).
		'facebook'  => array( 'label' => 'Facebook', 'svg' => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z"/>' ),
		'x'         => array( 'label' => 'X', 'svg' => '<path d="M4 4l16 16M20 4L4 20"/>' ),
		'youtube'   => array( 'label' => 'YouTube', 'svg' => '<rect x="2.5" y="5.5" width="19" height="13" rx="3.5"/><path d="M10 9v6l5-3z"/>' ),
		'instagram' => array( 'label' => 'Instagram', 'svg' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r=".6"/>' ),
		'whatsapp'  => array( 'label' => 'WhatsApp', 'svg' => '<path d="M4 20l1.3-4A8.5 8.5 0 1 1 8.4 19z"/><path d="M9 9c0 3 2.5 5.7 6 6l1-1.6-2-1-1 .8c-1-.4-2-1.4-2.4-2.4l.8-1-1-2z"/>' ),
		'telegram'  => array( 'label' => 'Telegram', 'svg' => '<path d="M21 4L3 11l6 2 2 6 3-4 5 4z"/><path d="M9 13l8-6"/>' ),
		'linkedin'  => array( 'label' => 'LinkedIn', 'svg' => '<rect x="3.5" y="3.5" width="17" height="17" rx="2"/><path d="M8 10v7M8 7v.01M12 17v-4a2 2 0 0 1 4 0v4M12 10v7"/>' ),
		'koo'       => array( 'label' => 'Koo', 'svg' => '<circle cx="12" cy="12" r="8.5"/><path d="M10 8v8M14 8l-4 4 4 4"/>' ),
	);

	/**
	 * Filter the theme icon library. Add entries as
	 * name => [ 'label' => string, 'svg' => '<path …/>' ].
	 *
	 * @param array $icons Icon library.
	 */
	$icons = apply_filters( 'advercio_np_icons', $icons );

	return $icons;
}

/**
 * Return an inline SVG icon.
 *
 * @param string $name  Icon name.
 * @param array  $args  { size:int, class:string, title:string }.
 * @return string Safe SVG markup (or empty string).
 */
function advercio_np_get_icon( $name, $args = array() ) {
	$icons = advercio_np_icon_library();
	if ( empty( $icons[ $name ] ) ) {
		return '';
	}

	$args  = wp_parse_args(
		$args,
		array(
			'size'  => 20,
			'class' => '',
			'title' => '',
		)
	);
	$icon  = $icons[ $name ];
	$fill  = ! empty( $icon['fill'] );
	$size  = absint( $args['size'] );
	$class = trim( 'anp-icon anp-icon--' . sanitize_html_class( $name ) . ' ' . $args['class'] );

	$a11y = '' === $args['title']
		? ' aria-hidden="true" focusable="false"'
		: ' role="img" aria-label="' . esc_attr( $args['title'] ) . '"';

	$svg = sprintf(
		'<svg class="%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="%3$s" stroke="%4$s" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"%5$s>%6$s</svg>',
		esc_attr( $class ),
		$size,
		$fill ? 'currentColor' : 'none',
		$fill ? 'none' : 'currentColor',
		$a11y,
		$icon['svg']
	);

	return wp_kses( $svg, advercio_np_svg_kses() );
}

/**
 * Echo an icon.
 *
 * @param string $name Icon name.
 * @param array  $args Arguments for advercio_np_get_icon().
 */
function advercio_np_icon( $name, $args = array() ) {
	echo advercio_np_get_icon( $name, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitised via wp_kses in advercio_np_get_icon().
}

/**
 * Allowed SVG elements for wp_kses.
 *
 * @return array
 */
function advercio_np_svg_kses() {
	$shape = array(
		'd'  => true,
		'cx' => true,
		'cy' => true,
		'r'  => true,
		'x'  => true,
		'y'  => true,
		'rx' => true,
		'width'  => true,
		'height' => true,
		'points' => true,
		'fill'   => true,
		'stroke' => true,
		'stroke-width' => true,
		'fill-rule'    => true,
		'opacity'      => true,
	);
	return array(
		'svg'      => array(
			'class'           => true,
			'width'           => true,
			'height'          => true,
			'viewbox'         => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'aria-hidden'     => true,
			'aria-label'      => true,
			'role'            => true,
			'focusable'       => true,
		),
		'path'     => $shape,
		'circle'   => $shape,
		'rect'     => $shape,
		'polygon'  => $shape,
		'polyline' => $shape,
		'text'     => array(
			'x'           => true,
			'y'           => true,
			'font-size'   => true,
			'font-weight' => true,
			'text-anchor' => true,
		),
	);
}

/**
 * Icon choices for admin selects.
 *
 * @return array<string,string> name => label.
 */
function advercio_np_icon_choices() {
	$choices = array( '' => __( '— No icon —', 'advercio-news-portal-theme' ) );
	foreach ( advercio_np_icon_library() as $name => $icon ) {
		$choices[ $name ] = $icon['label'];
	}
	return $choices;
}
