<?php
/**
 * 404 Not Found.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="anp-container anp-layout">
	<section class="anp-404">
		<p class="anp-404__code" aria-hidden="true">404</p>
		<h1 class="anp-404__title"><?php esc_html_e( 'पृष्ठ नहीं मिला', 'advercio-news-portal-theme' ); ?></h1>
		<p><?php esc_html_e( 'आप जिस पृष्ठ को खोज रहे हैं वह हटाया गया है या उपलब्ध नहीं है।', 'advercio-news-portal-theme' ); ?></p>
		<?php get_search_form(); ?>
		<p><a class="anp-button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'मुखपृष्ठ पर जाएं', 'advercio-news-portal-theme' ); ?></a></p>
		<?php
		$advercio_np_latest = advercio_np_query_posts( array( 'source' => 'latest', 'count' => 4, 'context' => '404' ) );
		if ( $advercio_np_latest ) :
			?>
			<div class="anp-404__latest">
				<?php advercio_np_section_heading( __( 'ताज़ा ख़बरें', 'advercio-news-portal-theme' ), 'news' ); ?>
				<div class="anp-related__grid">
					<?php
					foreach ( $advercio_np_latest as $advercio_np_post ) {
						advercio_np_card( $advercio_np_post, 'grid', array( 'heading' => 'h2' ) );
					}
					?>
				</div>
			</div>
		<?php endif; ?>
	</section>
</div>
<?php
get_footer();
