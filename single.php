<?php
/**
 * Single article.
 *
 * Posts that use an Advercio Story Studio immersive layout render their
 * content without theme chrome inside the article (no ads, sidebar, related).
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$advercio_np_immersive = advercio_np_is_story_studio( get_the_ID() );
	$advercio_np_sidebar   = ! $advercio_np_immersive && is_active_sidebar( 'sidebar-1' );
	?>
	<div class="anp-container anp-layout<?php echo $advercio_np_sidebar ? ' anp-layout--sidebar' : ''; ?><?php echo $advercio_np_immersive ? ' anp-layout--immersive' : ''; ?>">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'anp-article' ); ?>>
			<?php if ( ! $advercio_np_immersive ) : ?>
				<?php get_template_part( 'template-parts/article/header' ); ?>
				<?php advercio_np_ad( 'article_top' ); ?>
			<?php endif; ?>

			<?php advercio_np_hook( 'article_before_content', get_the_ID() ); ?>
			<div class="anp-article__content entry-content">
				<?php
				the_content();
				wp_link_pages(
					array(
						'before' => '<nav class="anp-page-links" aria-label="' . esc_attr__( 'Article pages', 'advercio-news-portal-theme' ) . '">',
						'after'  => '</nav>',
					)
				);
				?>
			</div>
			<?php advercio_np_hook( 'article_after_content', get_the_ID() ); ?>

			<?php if ( ! $advercio_np_immersive ) : ?>
				<?php get_template_part( 'template-parts/article/footer' ); ?>
				<?php advercio_np_ad( 'article_bottom' ); ?>
				<?php get_template_part( 'template-parts/article/author' ); ?>
				<?php get_template_part( 'template-parts/article/post-nav' ); ?>
				<?php get_template_part( 'template-parts/article/related' ); ?>
				<?php
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
				?>
			<?php endif; ?>
		</article>
		<?php
		if ( $advercio_np_sidebar ) {
			get_sidebar();
		}
		?>
	</div>
	<?php
endwhile;

get_footer();
