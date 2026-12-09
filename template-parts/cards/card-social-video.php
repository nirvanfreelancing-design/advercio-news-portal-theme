<?php
/**
 * Video card for the newest YouTube video from the channel feed (v1.1.0).
 *
 * Same markup and classes as card-video.php, so the v1.0.0 styling applies
 * unchanged. The play control plays the video inline (youtube-nocookie) or,
 * when inline playback is off, opens the video on YouTube.
 *
 * Args: item (see advercio_np_youtube_parse_feed()), size, lead, overlay.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_item    = $args['item'];
$advercio_np_lead    = ! empty( $args['lead'] );
$advercio_np_overlay = ! empty( $args['overlay'] );
$advercio_np_inline  = 'inline' === advercio_np_get_setting( 'media.video_play' );
$advercio_np_title   = $advercio_np_item['title'];
?>
<article class="anp-card anp-card--video anp-card--youtube<?php echo $advercio_np_lead ? ' anp-card--video-lead' : ''; ?><?php echo $advercio_np_overlay ? ' anp-card--video-overlay' : ''; ?>" data-anp-source="youtube">
	<div class="anp-card__media anp-player" data-anp-player>
		<?php // Feed thumbnails are hqdefault.jpg: a 16:9 frame letterboxed in a 4:3 file (Shorts: a pillarboxed vertical frame). ?>
		<img class="anp-img<?php echo empty( $advercio_np_item['is_short'] ) ? ' anp-img--yt-frame' : ''; ?>" src="<?php echo esc_url( $advercio_np_item['thumbnail'] ); ?>" alt=""<?php advercio_np_lazy_attr(); ?> decoding="async" width="480" height="360">

		<?php if ( $advercio_np_inline ) : ?>
			<button type="button" class="anp-player__play" data-anp-play>
				<?php advercio_np_icon( 'play', array( 'size' => $advercio_np_lead ? 30 : 20 ) ); ?>
				<span class="screen-reader-text">
					<?php
					/* translators: %s: video title. */
					echo esc_html( sprintf( __( 'Play video: %s', 'advercio-news-portal-theme' ), $advercio_np_title ) );
					?>
				</span>
			</button>
			<template data-anp-embed>
				<?php
				printf(
					'<iframe src="%1$s" title="%2$s" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>',
					esc_url( 'https://www.youtube-nocookie.com/embed/' . rawurlencode( $advercio_np_item['id'] ) . '?autoplay=1&rel=0' ),
					esc_attr( $advercio_np_title )
				);
				?>
			</template>
		<?php else : ?>
			<a class="anp-player__play" href="<?php echo esc_url( $advercio_np_item['url'] ); ?>">
				<?php advercio_np_icon( 'play', array( 'size' => $advercio_np_lead ? 30 : 20 ) ); ?>
				<span class="screen-reader-text">
					<?php
					/* translators: %s: video title. */
					echo esc_html( sprintf( __( 'Watch video: %s', 'advercio-news-portal-theme' ), $advercio_np_title ) );
					?>
					(YouTube)
				</span>
			</a>
		<?php endif; ?>

		<?php if ( $advercio_np_overlay ) : ?>
			<div class="anp-player__caption">
				<h3 class="anp-card__title"><a href="<?php echo esc_url( $advercio_np_item['url'] ); ?>"><?php echo esc_html( $advercio_np_title ); ?><span class="screen-reader-text"> (YouTube)</span></a></h3>
			</div>
		<?php endif; ?>
	</div>
	<?php if ( ! $advercio_np_overlay ) : ?>
		<div class="anp-card__body">
			<h3 class="anp-card__title"><a href="<?php echo esc_url( $advercio_np_item['url'] ); ?>"><?php echo esc_html( $advercio_np_title ); ?><span class="screen-reader-text"> (YouTube)</span></a></h3>
			<?php if ( ! empty( $advercio_np_item['published'] ) ) : ?>
				<?php advercio_np_social_meta( $advercio_np_item['published'] ); ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</article>
