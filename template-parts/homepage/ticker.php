<?php
/**
 * Breaking-news ticker. Headlines are real published posts only; renders
 * nothing when the source returns no posts.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_posts = advercio_np_ticker_posts();
if ( ! $advercio_np_posts ) {
	return;
}
$advercio_np_t = advercio_np_get_setting( 'ticker' );
?>
<section class="anp-ticker" aria-label="<?php echo esc_attr( $advercio_np_t['label'] ); ?>" data-anp-ticker data-duration="<?php echo (int) $advercio_np_t['duration']; ?>">
	<div class="anp-container anp-ticker__inner">
		<h2 class="anp-ticker__label"><?php echo esc_html( $advercio_np_t['label'] ); ?></h2>
		<span class="anp-ticker__chevron" aria-hidden="true"><?php advercio_np_icon( 'chevron-right', array( 'size' => 18 ) ); ?></span>
		<div class="anp-ticker__viewport">
			<ul class="anp-ticker__list" aria-live="off">
				<?php foreach ( $advercio_np_posts as $advercio_np_i => $advercio_np_post ) : ?>
					<li class="anp-ticker__item<?php echo 0 === $advercio_np_i ? ' is-active' : ''; ?>"<?php echo 0 === $advercio_np_i ? '' : ' aria-hidden="true"'; ?>>
						<a href="<?php echo esc_url( get_permalink( $advercio_np_post ) ); ?>"<?php echo 0 === $advercio_np_i ? '' : ' tabindex="-1"'; ?>><?php echo esc_html( get_the_title( $advercio_np_post ) ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php if ( $advercio_np_t['controls'] && count( $advercio_np_posts ) > 1 ) : ?>
			<div class="anp-ticker__controls">
				<button type="button" class="anp-ticker__btn" data-anp-ticker-prev><?php advercio_np_icon( 'chevron-left', array( 'size' => 16 ) ); ?><span class="screen-reader-text"><?php esc_html_e( 'Previous headline', 'advercio-news-portal-theme' ); ?></span></button>
				<button type="button" class="anp-ticker__btn anp-ticker__btn--pause" data-anp-ticker-pause aria-pressed="false"><span class="anp-ticker__pause-icon" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Pause headlines', 'advercio-news-portal-theme' ); ?></span></button>
				<button type="button" class="anp-ticker__btn" data-anp-ticker-next><?php advercio_np_icon( 'chevron-right', array( 'size' => 16 ) ); ?><span class="screen-reader-text"><?php esc_html_e( 'Next headline', 'advercio-news-portal-theme' ); ?></span></button>
			</div>
		<?php endif; ?>
	</div>
</section>
