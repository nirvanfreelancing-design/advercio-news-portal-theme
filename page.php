<?php
/**
 * Standard page.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<div class="anp-container anp-layout">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'anp-article anp-article--page' ); ?>>
			<header class="anp-article__header">
				<?php advercio_np_breadcrumbs(); ?>
				<h1 class="anp-article__title"><?php the_title(); ?></h1>
			</header>
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="anp-article__figure"><?php the_post_thumbnail( 'anp-hero', array( 'class' => 'anp-article__image', 'loading' => 'eager' ) ); ?></figure>
			<?php endif; ?>
			<div class="anp-article__content entry-content">
				<?php
				the_content();
				wp_link_pages();
				?>
			</div>
			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</article>
	</div>
	<?php
endwhile;

get_footer();
