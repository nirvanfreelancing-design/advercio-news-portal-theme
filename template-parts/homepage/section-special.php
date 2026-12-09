<?php
/**
 * Special content (special reports, editorials, campaigns).
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_posts = advercio_np_media_posts( 'special' );
if ( ! $advercio_np_posts ) {
	return;
}
$advercio_np_s     = $args['section'];
$advercio_np_title = '' !== $advercio_np_s['title'] ? $advercio_np_s['title'] : advercio_np_get_setting( 'media.special_title' );
$advercio_np_id    = 'anp-sec-' . (int) $args['index'];
?>
<div class="anp-band anp-bg--<?php echo esc_attr( 'default' === $advercio_np_s['background'] ? 'light' : $advercio_np_s['background'] ); ?>">
	<section class="anp-container anp-special" aria-labelledby="<?php echo esc_attr( $advercio_np_id ); ?>">
		<?php advercio_np_section_heading( $advercio_np_title, 'star', advercio_np_media_archive_url( 'special' ), '', $advercio_np_id ); ?>
		<div class="anp-special__grid" style="--anp-items:<?php echo (int) count( $advercio_np_posts ); ?>">
			<?php
			foreach ( $advercio_np_posts as $advercio_np_post ) {
				advercio_np_card( $advercio_np_post, 'grid', array( 'heading' => 'h3', 'badge' => true, 'excerpt' => true ) );
			}
			?>
		</div>
	</section>
</div>
