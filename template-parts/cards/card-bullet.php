<?php
/**
 * Bullet headline (desktop) that becomes a thumbnail row card on mobile, as
 * in the mobile reference. Args: post, heading.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_post = $args['post'];
$advercio_np_h    = isset( $args['heading'] ) && in_array( $args['heading'], array( 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';
?>
<article class="anp-card anp-card--bullet">
	<a class="anp-card__media" href="<?php the_permalink( $advercio_np_post ); ?>" tabindex="-1" aria-hidden="true">
		<?php advercio_np_post_image( $advercio_np_post, 'anp-thumb', array( 'sizes' => '(max-width: 767px) 40vw, 1px' ) ); ?>
	</a>
	<div class="anp-card__body">
		<<?php echo esc_html( $advercio_np_h ); ?> class="anp-card__title"><a href="<?php the_permalink( $advercio_np_post ); ?>"><?php echo esc_html( get_the_title( $advercio_np_post ) ); ?></a></<?php echo esc_html( $advercio_np_h ); ?>>
		<?php advercio_np_card_meta( $advercio_np_post ); ?>
	</div>
</article>
