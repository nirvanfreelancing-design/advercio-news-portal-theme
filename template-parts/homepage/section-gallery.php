<?php
/**
 * Photo gallery: gallery posts shown as image tiles with overlay titles.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_posts = advercio_np_media_posts( 'gallery' );
if ( ! $advercio_np_posts ) {
	return;
}
$advercio_np_s     = $args['section'];
$advercio_np_title = '' !== $advercio_np_s['title'] ? $advercio_np_s['title'] : advercio_np_get_setting( 'media.gallery_title' );
$advercio_np_id    = 'anp-sec-' . (int) $args['index'];
?>
<div class="anp-band anp-bg--<?php echo esc_attr( $advercio_np_s['background'] ); ?>">
	<section class="anp-container anp-gallery" aria-labelledby="<?php echo esc_attr( $advercio_np_id ); ?>">
		<?php advercio_np_section_heading( $advercio_np_title, 'camera', advercio_np_media_archive_url( 'gallery' ), '', $advercio_np_id ); ?>
		<div class="anp-gallery__grid" style="--anp-items:<?php echo (int) count( $advercio_np_posts ); ?>">
			<?php
			foreach ( $advercio_np_posts as $advercio_np_i => $advercio_np_post ) {
				advercio_np_card( $advercio_np_post, 'overlay', array( 'size' => 0 === $advercio_np_i ? 'anp-hero' : 'anp-card' ) );
			}
			?>
		</div>
	</section>
</div>
