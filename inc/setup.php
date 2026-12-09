<?php
/**
 * Theme setup: supports, menus, image sizes and widget areas.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register theme supports, menus and image sizes.
 */
function advercio_np_setup() {
	load_theme_textdomain( 'advercio-news-portal-theme', ADVERCIO_NP_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'post-formats', array( 'video', 'gallery', 'image', 'audio', 'quote' ) );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 160,
			'width'       => 160,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	// Advercio ecosystem capability declarations (see ARCHITECTURE.md §Integrations).
	add_theme_support( 'advercio-design-tokens' );
	add_theme_support( 'advercio-visual-builder' );
	add_theme_support( 'advercio-story-studio' );

	add_editor_style( 'assets/css/editor.css' );

	register_nav_menus(
		array(
			'primary'   => __( 'Primary navigation', 'advercio-news-portal-theme' ),
			'topbar'    => __( 'Top bar links (About, Contact, Media Kit…)', 'advercio-news-portal-theme' ),
			'mobile'    => __( 'Mobile horizontal category bar', 'advercio-news-portal-theme' ),
			'footer'    => __( 'Footer: quick links', 'advercio-news-portal-theme' ),
			'footer-2'  => __( 'Footer: important links', 'advercio-news-portal-theme' ),
			'legal'     => __( 'Footer bottom: privacy, terms', 'advercio-news-portal-theme' ),
		)
	);

	// Image sizes. Ratios are provisional until measured against the design
	// references (see DEVELOPMENT_STATUS.md → Blockers).
	add_image_size( 'anp-hero', 1200, 675, true );     // 16:9 featured slide.
	add_image_size( 'anp-card', 640, 360, true );      // 16:9 lead / grid card.
	add_image_size( 'anp-thumb', 300, 200, true );     // 3:2 list thumbnail.
	add_image_size( 'anp-square', 240, 240, true );    // 1:1 compact thumbnail.
}
add_action( 'after_setup_theme', 'advercio_np_setup' );

/**
 * Content width for embeds.
 */
function advercio_np_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'advercio_np_content_width', 820 );
}
add_action( 'after_setup_theme', 'advercio_np_content_width', 0 );

/**
 * Register widget areas.
 */
function advercio_np_widgets_init() {
	$common = array(
		'before_widget' => '<section id="%1$s" class="anp-widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="anp-widget__title"><span>',
		'after_title'   => '</span></h2>',
	);

	register_sidebar(
		array_merge(
			$common,
			array(
				'name'        => __( 'Article & archive sidebar', 'advercio-news-portal-theme' ),
				'id'          => 'sidebar-1',
				'description' => __( 'Shown beside articles and archives when it contains widgets.', 'advercio-news-portal-theme' ),
			)
		)
	);

	register_sidebar(
		array_merge(
			$common,
			array(
				'name'        => __( 'Footer extra column', 'advercio-news-portal-theme' ),
				'id'          => 'footer-1',
				'description' => __( 'Optional extra footer column.', 'advercio-news-portal-theme' ),
			)
		)
	);
}
add_action( 'widgets_init', 'advercio_np_widgets_init' );

/**
 * Body classes for layout state.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function advercio_np_body_classes( $classes ) {
	if ( advercio_np_get_setting( 'mobile.bottom_nav' ) ) {
		$classes[] = 'anp-has-bottom-nav';
	}
	if ( is_singular() && is_active_sidebar( 'sidebar-1' ) ) {
		$classes[] = 'anp-has-sidebar';
	}
	return $classes;
}
add_filter( 'body_class', 'advercio_np_body_classes' );
