<?php
/**
 * Article footer: tags and share.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<footer class="anp-article__footer">
	<?php
	$advercio_np_tags = get_the_tags();
	if ( $advercio_np_tags ) :
		?>
		<div class="anp-tags">
			<span class="anp-tags__label"><?php esc_html_e( 'टैग:', 'advercio-news-portal-theme' ); ?></span>
			<?php foreach ( $advercio_np_tags as $advercio_np_tag ) : ?>
				<a class="anp-tags__tag" href="<?php echo esc_url( get_tag_link( $advercio_np_tag ) ); ?>" rel="tag">#<?php echo esc_html( $advercio_np_tag->name ); ?></a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php get_template_part( 'template-parts/article/share' ); ?>
</footer>
