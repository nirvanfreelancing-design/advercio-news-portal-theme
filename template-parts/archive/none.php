<?php
/**
 * Empty state for archives and search.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="anp-none">
	<h2 class="anp-none__title">
		<?php
		if ( is_search() ) {
			esc_html_e( 'कोई परिणाम नहीं मिला', 'advercio-news-portal-theme' );
		} else {
			esc_html_e( 'अभी यहाँ कोई समाचार नहीं है', 'advercio-news-portal-theme' );
		}
		?>
	</h2>
	<p>
		<?php
		if ( is_search() ) {
			esc_html_e( 'कृपया अन्य शब्दों से खोजें।', 'advercio-news-portal-theme' );
		} else {
			esc_html_e( 'नई ख़बरें प्रकाशित होते ही यहाँ दिखाई देंगी।', 'advercio-news-portal-theme' );
		}
		?>
	</p>
	<?php get_search_form(); ?>
	<p><a class="anp-button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'मुखपृष्ठ पर जाएं', 'advercio-news-portal-theme' ); ?></a></p>
</section>
