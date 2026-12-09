<?php
/**
 * Video section.
 *
 * Full width: a featured video plus a list of further videos on a band.
 * Partial width (inside the homepage grid, as in the reference): one video
 * card with the headline over the image.
 *
 * v1.1.0: when YouTube fetching is on (Appearance → Social Media Feeds), the
 * newest channel video takes the lead slot; otherwise, or until the first
 * successful sync, the section behaves exactly as in v1.0.0.
 *
 * Args: section, index, partial.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_posts = advercio_np_media_posts( 'video' );
$advercio_np_yt    = advercio_np_social_latest( 'youtube' );
if ( $advercio_np_yt ) {
	// Don't show the same YouTube video twice.
	$advercio_np_posts = array_values(
		array_filter(
			$advercio_np_posts,
			static function ( $p ) use ( $advercio_np_yt ) {
				return advercio_np_youtube_id( advercio_np_video_url( $p ) ) !== $advercio_np_yt['id'];
			}
		)
	);
}
$advercio_np_s     = $args['section'];
$advercio_np_title = '' !== $advercio_np_s['title'] ? $advercio_np_s['title'] : advercio_np_get_setting( 'media.video_title' );
$advercio_np_id    = 'anp-sec-' . (int) $args['index'];
$advercio_np_icon  = $advercio_np_s['icon'] ? $advercio_np_s['icon'] : 'play-circle';
$advercio_np_more  = '' !== $advercio_np_s['more_label'] ? $advercio_np_s['more_label'] : __( 'सभी देखें', 'advercio-news-portal-theme' );

if ( ! empty( $args['partial'] ) ) :
	?>
	<?php $advercio_np_overlay = advercio_np_ap_video_overlay( ! empty( $args['pair'] ) ); ?>
	<section class="anp-block anp-block--video anp-col--<?php echo esc_attr( $advercio_np_s['width'] ); ?><?php echo ! empty( $args['divider'] ) ? ' anp-has-divider' : ''; ?><?php echo ! empty( $args['pair'] ) ? ' anp-pair anp-pair--video' : ''; ?> anp-video" aria-labelledby="<?php echo esc_attr( $advercio_np_id ); ?>">
		<?php advercio_np_section_heading( $advercio_np_title, $advercio_np_icon, advercio_np_media_archive_url( 'video' ), $advercio_np_more, $advercio_np_id ); ?>
		<?php if ( $advercio_np_yt ) : ?>
			<?php get_template_part( 'template-parts/cards/card-social-video', null, array( 'item' => $advercio_np_yt, 'lead' => true, 'overlay' => $advercio_np_overlay ) ); ?>
		<?php elseif ( $advercio_np_posts ) : ?>
			<?php advercio_np_card( $advercio_np_posts[0], 'video', array( 'size' => 'anp-card', 'lead' => true, 'overlay' => $advercio_np_overlay ) ); ?>
		<?php else : ?>
			<p class="anp-empty"><?php esc_html_e( 'अभी कोई वीडियो उपलब्ध नहीं है।', 'advercio-news-portal-theme' ); ?></p>
		<?php endif; ?>
	</section>
	<?php
	return;
endif;

if ( ! $advercio_np_posts && ! $advercio_np_yt ) {
	return;
}
if ( $advercio_np_yt ) {
	$advercio_np_lead  = null;
	$advercio_np_posts = array_slice( $advercio_np_posts, 0, max( 0, (int) advercio_np_get_setting( 'media.video_count' ) - 1 ) );
} else {
	$advercio_np_lead = array_shift( $advercio_np_posts );
}
?>
<div class="anp-band anp-band--video anp-bg--<?php echo esc_attr( 'default' === $advercio_np_s['background'] ? 'navy' : $advercio_np_s['background'] ); ?>">
	<section class="anp-container anp-video" aria-labelledby="<?php echo esc_attr( $advercio_np_id ); ?>">
		<?php advercio_np_section_heading( $advercio_np_title, $advercio_np_icon, advercio_np_media_archive_url( 'video' ), $advercio_np_more, $advercio_np_id ); ?>
		<div class="anp-video__grid<?php echo $advercio_np_posts ? '' : ' anp-video__grid--solo'; ?>">
			<?php
			if ( $advercio_np_yt ) {
				get_template_part( 'template-parts/cards/card-social-video', null, array( 'item' => $advercio_np_yt, 'lead' => true, 'overlay' => advercio_np_ap_video_overlay() ) );
			} else {
				advercio_np_card( $advercio_np_lead, 'video', array( 'size' => 'anp-hero', 'lead' => true, 'overlay' => advercio_np_ap_video_overlay() ) );
			}
			?>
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
