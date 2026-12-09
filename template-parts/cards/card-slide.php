<?php
/**
 * Featured slide card. Args: post, index, total, excerpt.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_post  = $args['post'];
$advercio_np_first = 0 === (int) $args['index'];
?>
<article class="anp-slide<?php echo $advercio_np_first ? ' is-active' : ''; ?>" aria-roledescription="slide" aria-label="<?php echo esc_attr( sprintf( '%d / %d', $args['index'] + 1, $args['total'] ) ); ?>">
	<a class="anp-slide__media" href="<?php the_permalink( $advercio_np_post ); ?>" tabindex="-1" aria-hidden="true">
		<?php advercio_np_post_image( $advercio_np_post, 'anp-hero', array( 'eager' => $advercio_np_first, 'sizes' => '(max-width: 767px) 100vw, (max-width: 1280px) 64vw, 800px' ) ); ?>
	</a>
	<div class="anp-slide__body">
		<?php advercio_np_category_badge( $advercio_np_post, 'anp-badge--solid' ); ?>
		<h3 class="anp-slide__title"><a href="<?php the_permalink( $advercio_np_post ); ?>"><?php echo esc_html( get_the_title( $advercio_np_post ) ); ?></a></h3>
		<?php if ( ! empty( $args['excerpt'] ) ) : ?>
			<p class="anp-slide__excerpt"><?php echo esc_html( advercio_np_excerpt( $advercio_np_post, 26 ) ); ?></p>
		<?php endif; ?>
		<?php advercio_np_card_meta( $advercio_np_post ); ?>
	</div>
</article>
