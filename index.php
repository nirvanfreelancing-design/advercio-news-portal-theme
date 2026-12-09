<?php
/**
 * Fallback template and posts index (blog page / paged home).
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
			<h1 class="anp-archive__title">
				<?php
				if ( is_home() && get_option( 'page_for_posts' ) ) {
					echo esc_html( get_the_title( (int) get_option( 'page_for_posts' ) ) );
				} else {
					esc_html_e( 'ताज़ा ख़बरें', 'advercio-news-portal-theme' );
				}
				?>
			</h1>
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
