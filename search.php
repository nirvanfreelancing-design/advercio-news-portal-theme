<?php
/**
 * Search results.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
global $wp_query;
?>
<div class="anp-container anp-layout">
	<div class="anp-archive">
		<header class="anp-archive__header">
			<?php advercio_np_breadcrumbs(); ?>
			<h1 class="anp-archive__title">
				<?php
				/* translators: %s: search query. */
				echo esc_html( sprintf( __( '“%s” के लिए खोज परिणाम', 'advercio-news-portal-theme' ), get_search_query() ) );
				?>
			</h1>
			<?php if ( have_posts() ) : ?>
				<p class="anp-archive__desc">
					<?php
					/* translators: %s: number of results. */
					echo esc_html( sprintf( _n( '%s परिणाम', '%s परिणाम', (int) $wp_query->found_posts, 'advercio-news-portal-theme' ), number_format_i18n( (int) $wp_query->found_posts ) ) );
					?>
				</p>
			<?php endif; ?>
			<?php get_search_form(); ?>
		</header>
		<?php get_template_part( 'template-parts/archive/loop' ); ?>
	</div>
</div>
<?php
get_footer();
