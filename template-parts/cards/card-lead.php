<?php
/**
 * Lead card: large image, headline, excerpt, meta. Args: post, excerpt, badge, heading.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_post = $args['post'];
$advercio_np_h    = isset( $args['heading'] ) && in_array( $args['heading'], array( 'h2', 'h3' ), true ) ? $args['heading'] : 'h3';
?>
<article class="anp-card anp-card--lead<?php echo ! empty( $args['compact'] ) ? ' anp-card--lead-compact' : ''; ?>">
	<a class="anp-card__media" href="<?php the_permalink( $advercio_np_post ); ?>" tabindex="-1" aria-hidden="true">
		<?php advercio_np_post_image( $advercio_np_post, 'anp-card', array( 'sizes' => ! empty( $args['compact'] ) ? '(max-width: 767px) 40vw, 300px' : '(max-width: 767px) 100vw, 400px' ) ); ?>
	</a>
	<div class="anp-card__body">
		<?php if ( ! empty( $args['badge'] ) ) : ?>
			<?php advercio_np_category_badge( $advercio_np_post, 'anp-badge--text' ); ?>
		<?php endif; ?>
		<<?php echo esc_html( $advercio_np_h ); ?> class="anp-card__title"><a href="<?php the_permalink( $advercio_np_post ); ?>"><?php echo esc_html( get_the_title( $advercio_np_post ) ); ?></a></<?php echo esc_html( $advercio_np_h ); ?>>
		<?php if ( ! empty( $args['excerpt'] ) ) : ?>
			<p class="anp-card__excerpt"><?php echo esc_html( advercio_np_excerpt( $advercio_np_post, 22 ) ); ?></p>
		<?php endif; ?>
		<?php advercio_np_card_meta( $advercio_np_post ); ?>
	</div>
</article>
