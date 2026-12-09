<?php
/**
 * Plugin Name: ANP test — local images for fixture social items
 * Description: Staging only. The recorded YouTube/Facebook fixtures point to
 * images that do not exist; this swaps them for the seeded test images
 * (test-image-r1 16:9, test-image-r2 3:2) so screenshots show real pixels.
 * Never install on a production site.
 */

/**
 * URL of a seeded test image by attachment slug.
 *
 * @param string $slug Attachment slug.
 * @return string
 */
function anp_test_social_image( $slug ) {
	$ids = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'name' => $slug, 'fields' => 'ids', 'posts_per_page' => 1 ) );
	return $ids ? (string) wp_get_attachment_image_url( $ids[0], 'large' ) : '';
}

add_filter(
	'advercio_np_social_latest',
	static function ( $item, $source ) {
		if ( 'youtube' === $source && 0 === strpos( $item['id'], 'TEST' ) ) {
			$item['thumbnail'] = anp_test_social_image( 'test-image-r1' ) ?: $item['thumbnail'];
		}
		if ( 'facebook' === $source && 0 === strpos( $item['id'], '102938475610293_' ) && '' !== $item['image'] ) {
			$item['image'] = anp_test_social_image( 'test-image-r2' ) ?: $item['image'];
		}
		return $item;
	},
	10,
	2
);
