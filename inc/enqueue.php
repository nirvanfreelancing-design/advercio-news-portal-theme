<?php
/**
 * Asset loading. Homepage-only assets load only on the front page.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Version string for an asset: file mtime in debug mode, theme version otherwise.
 *
 * @param string $relative Path relative to the theme root.
 * @return string
 */
function advercio_np_asset_version( $relative ) {
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		$file = ADVERCIO_NP_DIR . '/' . $relative;
		if ( file_exists( $file ) ) {
			return (string) filemtime( $file );
		}
	}
	return ADVERCIO_NP_VERSION;
}

/**
 * Whether the current request renders the managed homepage.
 *
 * @return bool
 */
function advercio_np_is_managed_home() {
	if ( ! is_front_page() || is_paged() ) {
		return false;
	}
	$managed = 'page' !== get_option( 'show_on_front' ) || advercio_np_front_page_uses_manager();

	/**
	 * Filter whether the theme's homepage manager renders the front page.
	 * Return false to let page content / a page builder render it instead.
	 *
	 * @param bool $managed Whether the manager renders the front page.
	 */
	return (bool) apply_filters( 'advercio_np_use_homepage_manager', $managed );
}

/**
 * Static front page uses the homepage manager unless a page template is set.
 *
 * @return bool
 */
function advercio_np_front_page_uses_manager() {
	$template = get_page_template_slug( get_queried_object_id() );
	return '' === $template || 'default' === $template;
}

/**
 * Enqueue front-end assets.
 */
function advercio_np_enqueue_assets() {
	wp_enqueue_style( 'advercio-np-main', ADVERCIO_NP_URI . '/assets/css/main.css', array(), advercio_np_asset_version( 'assets/css/main.css' ) );
	wp_add_inline_style( 'advercio-np-main', advercio_np_design_tokens_css() );

	wp_enqueue_script( 'advercio-np-theme', ADVERCIO_NP_URI . '/assets/js/theme.js', array(), advercio_np_asset_version( 'assets/js/theme.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script(
		'advercio-np-theme',
		'advercioNP',
		array(
			'i18n' => array(
				'openMenu'  => __( 'Open menu', 'advercio-news-portal-theme' ),
				'closeMenu' => __( 'Close menu', 'advercio-news-portal-theme' ),
				'expand'    => __( 'Show submenu', 'advercio-news-portal-theme' ),
				'copied'    => __( 'Link copied', 'advercio-news-portal-theme' ),
			),
		)
	);

	if ( advercio_np_is_managed_home() ) {
		wp_enqueue_style( 'advercio-np-home', ADVERCIO_NP_URI . '/assets/css/home.css', array( 'advercio-np-main' ), advercio_np_asset_version( 'assets/css/home.css' ) );
		wp_enqueue_script( 'advercio-np-home', ADVERCIO_NP_URI . '/assets/js/home.js', array(), advercio_np_asset_version( 'assets/js/home.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_localize_script(
			'advercio-np-home',
			'advercioNPHome',
			array(
				'i18n' => array(
					'pause'   => __( 'Pause', 'advercio-news-portal-theme' ),
					'play'    => __( 'Play', 'advercio-news-portal-theme' ),
					/* translators: %d: slide number. */
					'slide'   => __( 'Go to slide %d', 'advercio-news-portal-theme' ),
					'loading' => __( 'Loading video…', 'advercio-news-portal-theme' ),
				),
			)
		);
	}

	if ( is_singular() ) {
		wp_enqueue_style( 'advercio-np-single', ADVERCIO_NP_URI . '/assets/css/single.css', array( 'advercio-np-main' ), advercio_np_asset_version( 'assets/css/single.css' ) );
		if ( comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'advercio_np_enqueue_assets' );

/**
 * Preload the primary Devanagari font to reduce text reflow.
 */
function advercio_np_preload_fonts() {
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( ADVERCIO_NP_URI . '/assets/fonts/noto-sans-devanagari-devanagari-wght-normal.woff2' )
	);
}
add_action( 'wp_head', 'advercio_np_preload_fonts', 2 );

/**
 * Design tokens as CSS custom properties, from Design Tokens settings.
 *
 * @return string
 */
function advercio_np_design_tokens_css() {
	$tokens = advercio_np_design_tokens();
	$css    = ':root{';
	foreach ( $tokens as $name => $value ) {
		$css .= '--anp-' . sanitize_key( $name ) . ':' . $value . ';';
	}
	return $css . '}';
}

/**
 * Public design-token map. Consumed by CSS and by Advercio Visual Builder via
 * the advercio_np_design_tokens filter / advercio_np_get_design_tokens().
 *
 * @return array<string,string>
 */
function advercio_np_design_tokens() {
	$d      = advercio_np_get_setting( 'design', array() );
	$hex    = static function ( $key, $fallback ) use ( $d ) {
		$value = isset( $d[ $key ] ) ? sanitize_hex_color( $d[ $key ] ) : '';
		return $value ? $value : $fallback;
	};
	$tokens = array(
		'navy'      => $hex( 'navy', '#142B45' ),
		'saffron'   => $hex( 'saffron', '#ED7015' ),
		'red'       => $hex( 'red', '#A51D16' ),
		'white'     => '#FFFFFF',
		'bg'        => $hex( 'bg', '#F7F8FA' ),
		'text'      => $hex( 'text', '#17212B' ),
		'muted'     => $hex( 'muted', '#68717D' ),
		'container' => absint( isset( $d['container'] ) ? $d['container'] : 1120 ) . 'px',
	);

	/**
	 * Filter design tokens. Values must be valid CSS values.
	 *
	 * @param array $tokens name => value.
	 */
	return apply_filters( 'advercio_np_design_tokens', $tokens );
}

/**
 * Admin assets for the theme settings page.
 *
 * @param string $hook Admin page hook.
 */
function advercio_np_admin_assets( $hook ) {
	if ( 'appearance_page_advercio-np-social' === $hook ) {
		wp_enqueue_style( 'advercio-np-admin', ADVERCIO_NP_URI . '/assets/css/admin.css', array(), advercio_np_asset_version( 'assets/css/admin.css' ) );
		return;
	}
	if ( 'appearance_page_advercio-np-settings' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_style( 'advercio-np-admin', ADVERCIO_NP_URI . '/assets/css/admin.css', array(), advercio_np_asset_version( 'assets/css/admin.css' ) );
	wp_enqueue_script( 'advercio-np-admin', ADVERCIO_NP_URI . '/assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker', 'wp-api-fetch' ), advercio_np_asset_version( 'assets/js/admin.js' ), true );
	wp_localize_script(
		'advercio-np-admin',
		'advercioNPAdmin',
		array(
			'i18n' => array(
				'choose'    => __( 'Choose image', 'advercio-news-portal-theme' ),
				'use'       => __( 'Use this image', 'advercio-news-portal-theme' ),
				'remove'    => __( 'Remove', 'advercio-news-portal-theme' ),
				'confirm'   => __( 'Remove this row?', 'advercio-news-portal-theme' ),
				'noResults' => __( 'No posts found', 'advercio-news-portal-theme' ),
				'maxRows'   => __( 'Maximum number of rows reached.', 'advercio-news-portal-theme' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'advercio_np_admin_assets' );
