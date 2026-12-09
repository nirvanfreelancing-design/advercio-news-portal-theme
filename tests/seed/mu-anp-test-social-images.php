<?php
/**
 * Plugin Name: ANP test — local images for fixture social items
 * Description: Staging only. The recorded YouTube/Facebook fixtures point to
 * images that do not exist; this swaps them for local marker images from
 * tests/fixtures/social/media (magenta edge, green corners) so screenshots
 * and the media tests can check that the whole image is visible.
 * Never install on a production site.
 *
 * Query parameters (staging only):
 *   anp_test_yt = hq (default: 480×360 file with a letterboxed 16:9 frame,
 *                 like YouTube's hqdefault.jpg) | short (pillarboxed vertical frame)
 *   anp_test_fb = landscape (default, 1200×630) | square | portrait (4:5)
 *                 | tall (9:16) | wide (10:3) | none (text-only post)
 */

/**
 * URL of a marker image.
 *
 * @param string $name File name without extension.
 * @return string
 */
function anp_test_social_media_url( $name ) {
	return get_theme_root_uri() . '/advercio-news-portal-theme/tests/fixtures/social/media/' . $name . '.jpg';
}

add_filter(
	'advercio_np_social_latest',
	static function ( $item, $source ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only staging switch.
		$yt = isset( $_GET['anp_test_yt'] ) ? sanitize_key( $_GET['anp_test_yt'] ) : 'hq';
		$fb = isset( $_GET['anp_test_fb'] ) ? sanitize_key( $_GET['anp_test_fb'] ) : 'landscape';
		// phpcs:enable
		if ( 'youtube' === $source && 0 === strpos( $item['id'], 'TEST' ) ) {
			$item['thumbnail'] = anp_test_social_media_url( 'short' === $yt ? 'yt-short-hqdefault' : 'yt-hqdefault' );
			$item['is_short']  = 'short' === $yt;
		}
		if ( 'facebook' === $source && 0 === strpos( $item['id'], '102938475610293_' ) ) {
			if ( 'none' === $fb ) {
				$item['image'] = '';
				$item['type']  = 'text';
			} elseif ( in_array( $fb, array( 'landscape', 'square', 'portrait', 'tall', 'wide' ), true ) ) {
				$item['image'] = anp_test_social_media_url( 'fb-' . $fb );
			}
		}
		return $item;
	},
	10,
	2
);
