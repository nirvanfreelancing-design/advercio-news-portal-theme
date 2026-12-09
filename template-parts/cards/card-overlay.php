<?php
/**
 * Overlay card: image tile with headline over a gradient. Args: post, size.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_post = $args['post'];
$advercio_np_size = ! empty( $args['size'] ) ? $args['size'] : 'anp-card';
?>
<article class="anp-card anp-card--overlay">
	<a class="anp-card__link" href="<?php the_permalink( $advercio_np_post ); ?>">
		<span class="anp-card__media"><?php advercio_np_post_image( $advercio_np_post, $advercio_np_size, array( 'sizes' => '(max-width: 767px) 100vw, 600px' ) ); ?></span>
		<span class="anp-card__overlay">
			<span class="anp-card__icon" aria-hidden="true"><?php advercio_np_icon( 'camera', array( 'size' => 16 ) ); ?></span>
			<span class="anp-card__title"><?php echo esc_html( get_the_title( $advercio_np_post ) ); ?></span>
		</span>
	</a>
</article>
