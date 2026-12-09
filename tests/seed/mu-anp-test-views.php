<?php
/**
 * Staging-only must-use plugin: simulates a view-counter plugin for the test
 * fixture site so the "views" UI can be verified. NOT part of the theme
 * package. Install by copying into wp-content/mu-plugins/.
 *
 * The theme itself never invents counts: it shows views only when a provider
 * (Post Views Counter or this filter) returns a number.
 *
 * @package Advercio_News_Portal_Theme
 */

add_filter(
	'advercio_np_post_views',
	static function ( $views, $post_id ) {
		$stored = get_post_meta( $post_id, '_anp_test_views', true );
		return '' === $stored ? $views : (int) $stored;
	},
	10,
	2
);
