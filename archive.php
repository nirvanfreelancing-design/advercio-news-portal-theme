<?php
/**
 * Archives: category, tag, author, date, post format, custom taxonomy.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="anp-container anp-layout<?php echo is_active_sidebar( 'sidebar-1' ) ? ' anp-layout--sidebar' : ''; ?>">
	<div class="anp-archive">
		<header class="anp-archive__header">
			<?php advercio_np_breadcrumbs(); ?>
			<?php if ( is_author() ) : ?>
				<div class="anp-archive__author">
					<?php echo get_avatar( get_queried_object_id(), 80 ); ?>
					<div>
						<h1 class="anp-archive__title"><?php echo esc_html( get_the_archive_title() ); ?></h1>
						<?php if ( get_the_author_meta( 'description', get_queried_object_id() ) ) : ?>
							<p class="anp-archive__desc"><?php echo esc_html( get_the_author_meta( 'description', get_queried_object_id() ) ); ?></p>
						<?php endif; ?>
					</div>
				</div>
			<?php else : ?>
				<h1 class="anp-archive__title"><?php echo esc_html( wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
				<?php the_archive_description( '<div class="anp-archive__desc">', '</div>' ); ?>
			<?php endif; ?>
			<?php
			if ( is_category() ) {
				$advercio_np_children = get_categories( array( 'parent' => get_queried_object_id(), 'hide_empty' => true ) );
				if ( $advercio_np_children ) {
					echo '<ul class="anp-archive__subcats">';
					foreach ( $advercio_np_children as $advercio_np_child ) {
						printf( '<li><a href="%1$s">%2$s</a></li>', esc_url( get_category_link( $advercio_np_child ) ), esc_html( $advercio_np_child->name ) );
					}
					echo '</ul>';
				}
			}
			?>
		</header>

		<?php get_template_part( 'template-parts/archive/loop' ); ?>
	</div>
	<?php
	if ( is_active_sidebar( 'sidebar-1' ) ) {
		get_sidebar();
	}
	?>
</div>
<?php
get_footer();
