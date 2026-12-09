<?php
/**
 * Card for the newest Facebook Page post (v1.1.0).
 *
 * Uses the markup and classes of card-row.php / card-grid.php so the v1.0.0
 * styling applies unchanged. Links go to the original post on Facebook.
 *
 * Args: item (see advercio_np_facebook_normalise_post()), variant (row|grid),
 * heading, badge, excerpt.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_item    = $args['item'];
$advercio_np_variant = isset( $args['variant'] ) && 'grid' === $args['variant'] ? 'grid' : 'row';
$advercio_np_h       = isset( $args['heading'] ) && in_array( $args['heading'], array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';
$advercio_np_url     = $advercio_np_item['url'];
?>
<article class="anp-card anp-card--<?php echo esc_attr( $advercio_np_variant ); ?> anp-card--facebook anp-card--fb-<?php echo esc_attr( $advercio_np_item['type'] ); ?>" data-anp-source="facebook">
	<a class="anp-card__media<?php echo $advercio_np_item['image'] ? ' anp-card__media--contain' : ''; ?>" href="<?php echo esc_url( $advercio_np_url ); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( $advercio_np_item['image'] ) : ?>
			<?php // Complete-image mode: the whole Facebook image over a blurred copy of itself (same URL, one download). ?>
			<img class="anp-img anp-img--backdrop" src="<?php echo esc_url( $advercio_np_item['image'] ); ?>" alt=""<?php advercio_np_lazy_attr(); ?> decoding="async">
			<img class="anp-img" src="<?php echo esc_url( $advercio_np_item['image'] ); ?>" alt=""<?php advercio_np_lazy_attr(); ?> decoding="async">
		<?php else : ?>
			<span class="anp-img anp-img--placeholder" aria-hidden="true"><?php advercio_np_icon( 'facebook', array( 'size' => 32 ) ); ?></span>
		<?php endif; ?>
	</a>
	<div class="anp-card__body">
		<?php if ( ! empty( $args['badge'] ) ) : ?>
			<span class="anp-badge anp-badge--text">Facebook</span>
		<?php endif; ?>
		<<?php echo esc_html( $advercio_np_h ); ?> class="anp-card__title"><a href="<?php echo esc_url( $advercio_np_url ); ?>"><?php echo esc_html( $advercio_np_item['title'] ); ?><span class="screen-reader-text"> (Facebook)</span></a></<?php echo esc_html( $advercio_np_h ); ?>>
		<?php if ( ! empty( $args['excerpt'] ) && '' !== $advercio_np_item['message'] && $advercio_np_item['message'] !== $advercio_np_item['title'] ) : ?>
			<p class="anp-card__excerpt"><?php echo esc_html( wp_trim_words( $advercio_np_item['message'], 18, '…' ) ); ?></p>
		<?php endif; ?>
		<?php advercio_np_social_meta( $advercio_np_item['published'], 'facebook' ); ?>
	</div>
</article>
