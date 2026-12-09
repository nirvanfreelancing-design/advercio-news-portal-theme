<?php
/**
 * Search form.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_uid   = wp_unique_id( 'anp-search-' );
$advercio_np_label = ! empty( $args['aria_label'] ) ? $args['aria_label'] : __( 'Search', 'advercio-news-portal-theme' );
?>
<form role="search" method="get" class="anp-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( $advercio_np_label ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $advercio_np_uid ); ?>"><?php esc_html_e( 'Search for:', 'advercio-news-portal-theme' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $advercio_np_uid ); ?>" class="anp-search-form__input" placeholder="<?php esc_attr_e( 'समाचार खोजें…', 'advercio-news-portal-theme' ); ?>" value="<?php echo get_search_query(); ?>" name="s">
	<button type="submit" class="anp-search-form__submit">
		<?php advercio_np_icon( 'search', array( 'size' => 18 ) ); ?>
		<span class="screen-reader-text"><?php esc_html_e( 'Search', 'advercio-news-portal-theme' ); ?></span>
	</button>
</form>
