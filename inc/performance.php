<?php
/**
 * Front-end performance tweaks. All are conservative and filterable.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Remove the emoji detection script and styles (modern platforms render
 * emoji natively). Disable with: add_filter( 'advercio_np_disable_emoji', '__return_false' ).
 */
function advercio_np_disable_emoji() {
	if ( ! apply_filters( 'advercio_np_disable_emoji', true ) ) {
		return;
	}
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
}
add_action( 'init', 'advercio_np_disable_emoji' );

/**
 * Preconnect to the YouTube thumbnail host on the homepage, where video
 * cards may use YouTube poster images.
 *
 * @param array  $urls          URLs.
 * @param string $relation_type Relation.
 * @return array
 */
function advercio_np_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type && function_exists( 'advercio_np_is_managed_home' ) && advercio_np_is_managed_home() ) {
		$urls[] = 'https://i.ytimg.com';
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'advercio_np_resource_hints', 10, 2 );

/**
 * Don't load block library CSS for blocks that never appear on the
 * homepage manager page (classic PHP templates). WordPress already loads
 * per-block CSS on demand for block themes; for classic themes we opt in.
 */
add_filter( 'should_load_separate_core_block_assets', '__return_true' );
