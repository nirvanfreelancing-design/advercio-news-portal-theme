<?php
/**
 * Featured slider + supporting stories.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_data = advercio_np_featured_data();
if ( ! $advercio_np_data['slides'] ) {
	return;
}
$advercio_np_f     = advercio_np_get_setting( 'featured' );
$advercio_np_count = count( $advercio_np_data['slides'] );
?>
<section class="anp-featured" aria-label="<?php esc_attr_e( 'प्रमुख समाचार', 'advercio-news-portal-theme' ); ?>">
	<div class="anp-container anp-featured__grid<?php echo $advercio_np_data['supporting'] ? '' : ' anp-featured__grid--solo'; ?>">
		<div class="anp-slider" data-anp-slider data-autoplay="<?php echo $advercio_np_f['autoplay'] ? '1' : '0'; ?>" data-interval="<?php echo (int) $advercio_np_f['interval']; ?>" aria-roledescription="carousel">
			<div class="anp-slider__track" tabindex="0" aria-label="<?php esc_attr_e( 'Featured stories', 'advercio-news-portal-theme' ); ?>">
				<?php foreach ( $advercio_np_data['slides'] as $advercio_np_i => $advercio_np_post ) : ?>
					<?php
					advercio_np_card(
						$advercio_np_post,
						'slide',
						array(
							'index'   => $advercio_np_i,
							'total'   => $advercio_np_count,
							'excerpt' => $advercio_np_f['show_excerpt'],
						)
					);
					?>
				<?php endforeach; ?>
			</div>
			<?php if ( $advercio_np_count > 1 ) : ?>
				<button type="button" class="anp-slider__arrow anp-slider__arrow--prev" data-anp-slider-prev><?php advercio_np_icon( 'chevron-left', array( 'size' => 22 ) ); ?><span class="screen-reader-text"><?php esc_html_e( 'Previous story', 'advercio-news-portal-theme' ); ?></span></button>
				<button type="button" class="anp-slider__arrow anp-slider__arrow--next" data-anp-slider-next><?php advercio_np_icon( 'chevron-right', array( 'size' => 22 ) ); ?><span class="screen-reader-text"><?php esc_html_e( 'Next story', 'advercio-news-portal-theme' ); ?></span></button>
				<div class="anp-slider__dots" role="group" aria-label="<?php esc_attr_e( 'Choose story', 'advercio-news-portal-theme' ); ?>">
					<?php for ( $advercio_np_d = 0; $advercio_np_d < $advercio_np_count; $advercio_np_d++ ) : ?>
						<button type="button" class="anp-slider__dot<?php echo 0 === $advercio_np_d ? ' is-active' : ''; ?>" data-anp-slider-dot="<?php echo (int) $advercio_np_d; ?>" aria-current="<?php echo 0 === $advercio_np_d ? 'true' : 'false'; ?>">
							<span class="screen-reader-text">
							<?php
							/* translators: %d: slide number. */
							echo esc_html( sprintf( __( 'Story %d', 'advercio-news-portal-theme' ), $advercio_np_d + 1 ) );
							?>
							</span>
						</button>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( $advercio_np_data['supporting'] ) : ?>
			<div class="anp-featured__side">
				<?php
				foreach ( $advercio_np_data['supporting'] as $advercio_np_post ) {
					advercio_np_card( $advercio_np_post, 'row', array( 'badge' => true, 'heading' => 'h3' ) );
				}
				?>
			</div>
		<?php endif; ?>
	</div>
</section>
