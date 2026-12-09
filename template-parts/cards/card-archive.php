<?php
/**
 * Archive card: thumbnail, headline, excerpt, meta. Args: post, badge.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_post = $args['post'];
?>
<article class="anp-card anp-card--archive">
	<a class="anp-card__media" href="<?php the_permalink( $advercio_np_post ); ?>" tabindex="-1" aria-hidden="true">
		<?php advercio_np_post_image( $advercio_np_post, 'anp-card', array( 'sizes' => '(max-width: 767px) 34vw, 260px' ) ); ?>
	</a>
	<div class="anp-card__body">
		<?php if ( ! empty( $args['badge'] ) ) : ?>
			<?php advercio_np_category_badge( $advercio_np_post, 'anp-badge--text' ); ?>
		<?php endif; ?>
		<h2 class="anp-card__title"><a href="<?php the_permalink( $advercio_np_post ); ?>"><?php echo esc_html( get_the_title( $advercio_np_post ) ); ?></a></h2>
		<p class="anp-card__excerpt"><?php echo esc_html( advercio_np_excerpt( $advercio_np_post, 28 ) ); ?></p>
		<?php advercio_np_card_meta( $advercio_np_post ); ?>
	</div>
</article>
