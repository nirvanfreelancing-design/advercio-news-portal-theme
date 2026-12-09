<?php
/**
 * Video section.
 *
 * Full width: a featured video plus a list of further videos on a band.
 * Partial width (inside the homepage grid, as in the reference): one video
 * card with the headline over the image.
 *
 * Args: section, index, partial.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_posts = advercio_np_media_posts( 'video' );
$advercio_np_s     = $args['section'];
$advercio_np_title = '' !== $advercio_np_s['title'] ? $advercio_np_s['title'] : advercio_np_get_setting( 'media.video_title' );
$advercio_np_id    = 'anp-sec-' . (int) $args['index'];
$advercio_np_icon  = $advercio_np_s['icon'] ? $advercio_np_s['icon'] : 'play-circle';
$advercio_np_more  = '' !== $advercio_np_s['more_label'] ? $advercio_np_s['more_label'] : __( 'सभी देखें', 'advercio-news-portal-theme' );

if ( ! empty( $args['partial'] ) ) :
	?>
	<section class="anp-block anp-block--video anp-col--<?php echo esc_attr( $advercio_np_s['width'] ); ?><?php echo ! empty( $args['divider'] ) ? ' anp-has-divider' : ''; ?> anp-video" aria-labelledby="<?php echo esc_attr( $advercio_np_id ); ?>">
		<?php advercio_np_section_heading( $advercio_np_title, $advercio_np_icon, advercio_np_media_archive_url( 'video' ), $advercio_np_more, $advercio_np_id ); ?>
		<?php if ( $advercio_np_posts ) : ?>
			<?php advercio_np_card( $advercio_np_posts[0], 'video', array( 'size' => 'anp-card', 'lead' => true, 'overlay' => true ) ); ?>
		<?php else : ?>
			<p class="anp-empty"><?php esc_html_e( 'अभी कोई वीडियो उपलब्ध नहीं है।', 'advercio-news-portal-theme' ); ?></p>
		<?php endif; ?>
	</section>
	<?php
	return;
endif;

if ( ! $advercio_np_posts ) {
	return;
}
$advercio_np_lead = array_shift( $advercio_np_posts );
?>
<div class="anp-band anp-band--video anp-bg--<?php echo esc_attr( 'default' === $advercio_np_s['background'] ? 'navy' : $advercio_np_s['background'] ); ?>">
	<section class="anp-container anp-video" aria-labelledby="<?php echo esc_attr( $advercio_np_id ); ?>">
		<?php advercio_np_section_heading( $advercio_np_title, $advercio_np_icon, advercio_np_media_archive_url( 'video' ), $advercio_np_more, $advercio_np_id ); ?>
		<div class="anp-video__grid<?php echo $advercio_np_posts ? '' : ' anp-video__grid--solo'; ?>">
			<?php advercio_np_card( $advercio_np_lead, 'video', array( 'size' => 'anp-hero', 'lead' => true, 'overlay' => true ) ); ?>
			<?php if ( $advercio_np_posts ) : ?>
				<div class="anp-video__list">
					<?php
					foreach ( $advercio_np_posts as $advercio_np_post ) {
						advercio_np_card( $advercio_np_post, 'video', array( 'size' => 'anp-thumb' ) );
					}
					?>
				</div>
			<?php endif; ?>
		</div>
	</section>
</div>
