<?php
/**
 * Video card. The play control always performs a real action: it plays the
 * video inline (YouTube / file / oEmbed) or, when inline playback is not
 * possible or disabled, opens the article. Args: post, size, lead.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_post   = $args['post'];
$advercio_np_video  = advercio_np_video_data( $advercio_np_post );
$advercio_np_inline = 'inline' === advercio_np_get_setting( 'media.video_play' ) && '' !== $advercio_np_video['embed'];
$advercio_np_size   = ! empty( $args['size'] ) ? $args['size'] : 'anp-card';
$advercio_np_title  = get_the_title( $advercio_np_post );
$advercio_np_has_img = has_post_thumbnail( $advercio_np_post );
$advercio_np_overlay = ! empty( $args['overlay'] );
?>
<article class="anp-card anp-card--video<?php echo ! empty( $args['lead'] ) ? ' anp-card--video-lead' : ''; ?><?php echo $advercio_np_overlay ? ' anp-card--video-overlay' : ''; ?>">
	<div class="anp-card__media anp-player" data-anp-player>
		<?php if ( $advercio_np_has_img ) : ?>
			<?php advercio_np_post_image( $advercio_np_post, $advercio_np_size, array( 'sizes' => ! empty( $args['lead'] ) ? '(max-width: 767px) 100vw, 800px' : '(max-width: 767px) 40vw, 240px' ) ); ?>
		<?php elseif ( $advercio_np_video['youtube_id'] ) : ?>
			<img class="anp-img anp-img--yt-frame" src="<?php echo esc_url( 'https://i.ytimg.com/vi/' . $advercio_np_video['youtube_id'] . '/hqdefault.jpg' ); ?>" alt=""<?php advercio_np_lazy_attr(); ?> decoding="async" width="480" height="360">
		<?php else : ?>
			<?php advercio_np_post_image( $advercio_np_post, $advercio_np_size ); ?>
		<?php endif; ?>

		<?php if ( $advercio_np_inline ) : ?>
			<button type="button" class="anp-player__play" data-anp-play>
				<?php advercio_np_icon( 'play', array( 'size' => ! empty( $args['lead'] ) ? 30 : 20 ) ); ?>
				<span class="screen-reader-text">
					<?php
					/* translators: %s: video title. */
					echo esc_html( sprintf( __( 'Play video: %s', 'advercio-news-portal-theme' ), $advercio_np_title ) );
					?>
				</span>
			</button>
			<template data-anp-embed><?php echo $advercio_np_video['embed']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_url/esc_attr or WP_Embed output. ?></template>
		<?php else : ?>
			<a class="anp-player__play" href="<?php the_permalink( $advercio_np_post ); ?>">
				<?php advercio_np_icon( 'play', array( 'size' => ! empty( $args['lead'] ) ? 30 : 20 ) ); ?>
				<span class="screen-reader-text">
					<?php
					/* translators: %s: video title. */
					echo esc_html( sprintf( __( 'Watch video: %s', 'advercio-news-portal-theme' ), $advercio_np_title ) );
					?>
				</span>
			</a>
		<?php endif; ?>

		<?php if ( $advercio_np_overlay ) : ?>
			<div class="anp-player__caption">
				<h3 class="anp-card__title"><a href="<?php the_permalink( $advercio_np_post ); ?>"><?php echo esc_html( $advercio_np_title ); ?></a></h3>
			</div>
		<?php endif; ?>
		<?php if ( $advercio_np_video['duration'] ) : ?>
			<span class="anp-player__duration"><?php echo esc_html( $advercio_np_video['duration'] ); ?></span>
		<?php endif; ?>
	</div>
	<?php if ( ! $advercio_np_overlay ) : ?>
		<div class="anp-card__body">
			<h3 class="anp-card__title"><a href="<?php the_permalink( $advercio_np_post ); ?>"><?php echo esc_html( $advercio_np_title ); ?></a></h3>
			<?php advercio_np_card_meta( $advercio_np_post ); ?>
		</div>
	<?php endif; ?>
</article>
