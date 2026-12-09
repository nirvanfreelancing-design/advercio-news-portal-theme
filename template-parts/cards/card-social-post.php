<?php
/**
 * Card for the newest Facebook Page post (v1.1.0).
 *
 * Uses the markup and classes of card-row.php / card-grid.php so the v1.0.0
 * styling applies unchanged. Links go to the original post on Facebook.
 *
 * Args: item (see advercio_np_facebook_normalise_post()), variant
 * (row|grid|feature), heading, badge, excerpt.
 *
 * “feature” (v1.2.1, Vishesh in the homepage grid): the complete image across
 * the column in a 16:9 box (never cropped or stretched), then the headline,
 * a short excerpt, the date, the Facebook source and a “Facebook पर देखें”
 * link. A text-only post becomes a text card instead of an empty image box.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_item    = $args['item'];
$advercio_np_variant = isset( $args['variant'] ) && in_array( $args['variant'], array( 'grid', 'feature' ), true ) ? $args['variant'] : 'row';
$advercio_np_h       = isset( $args['heading'] ) && in_array( $args['heading'], array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';
$advercio_np_url     = $advercio_np_item['url'];

if ( 'feature' === $advercio_np_variant ) :
	$advercio_np_message = trim( (string) $advercio_np_item['message'] );
	$advercio_np_excerpt = ( '' !== $advercio_np_message && $advercio_np_message !== $advercio_np_item['title'] ) ? wp_trim_words( $advercio_np_message, $advercio_np_item['image'] ? 22 : 45, '…' ) : '';
	?>
<article class="anp-card anp-card--feature anp-card--facebook anp-card--fb-<?php echo esc_attr( $advercio_np_item['type'] ); ?><?php echo $advercio_np_item['image'] ? '' : ' anp-card--fb-textonly'; ?>" data-anp-source="facebook">
	<?php if ( $advercio_np_item['image'] ) : ?>
		<a class="anp-card__media anp-card__media--contain" href="<?php echo esc_url( $advercio_np_url ); ?>" tabindex="-1" aria-hidden="true" target="_blank" rel="noopener">
			<?php // The whole image over a blurred copy of itself (same URL, one download): nothing is cropped or stretched. ?>
			<img class="anp-img anp-img--backdrop" src="<?php echo esc_url( $advercio_np_item['image'] ); ?>" alt=""<?php advercio_np_lazy_attr(); ?> decoding="async">
			<img class="anp-img" src="<?php echo esc_url( $advercio_np_item['image'] ); ?>" alt=""<?php advercio_np_lazy_attr(); ?> decoding="async">
		</a>
	<?php endif; ?>
	<div class="anp-card__body">
		<?php if ( ! $advercio_np_item['image'] ) : ?>
			<span class="anp-card__fb-mark" aria-hidden="true"><?php advercio_np_icon( 'facebook', array( 'size' => 22 ) ); ?></span>
		<?php endif; ?>
		<<?php echo esc_html( $advercio_np_h ); ?> class="anp-card__title"><a href="<?php echo esc_url( $advercio_np_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $advercio_np_item['title'] ); ?><span class="screen-reader-text"> (Facebook)</span></a></<?php echo esc_html( $advercio_np_h ); ?>>
		<?php if ( '' !== $advercio_np_excerpt ) : ?>
			<p class="anp-card__excerpt"><?php echo esc_html( $advercio_np_excerpt ); ?></p>
		<?php endif; ?>
		<div class="anp-card__foot">
			<?php advercio_np_social_meta( $advercio_np_item['published'], 'facebook' ); ?>
			<a class="anp-card__fb-link" href="<?php echo esc_url( $advercio_np_url ); ?>" target="_blank" rel="noopener">
				<?php esc_html_e( 'Facebook पर देखें', 'advercio-news-portal-theme' ); ?>
				<?php advercio_np_icon( 'arrow-right', array( 'size' => 14 ) ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'advercio-news-portal-theme' ); ?></span>
			</a>
		</div>
	</div>
</article>
	<?php
	return;
endif;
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
