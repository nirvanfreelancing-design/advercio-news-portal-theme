<?php
/**
 * Mobile horizontal category bar. Scrolls horizontally inside its own box so
 * the page never overflows. Uses the "mobile" menu, else the primary menu
 * (top level), else live categories.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_location = has_nav_menu( 'mobile' ) ? 'mobile' : 'primary';
?>
<nav class="anp-catbar" aria-label="<?php esc_attr_e( 'Categories', 'advercio-news-portal-theme' ); ?>">
	<?php
	wp_nav_menu(
		array(
			'theme_location' => $advercio_np_location,
			'container'      => false,
			'menu_class'     => 'anp-catbar__menu',
			'menu_id'        => 'anp-catbar-menu',
			'depth'          => 1,
			'fallback_cb'    => 'advercio_np_menu_fallback',
		)
	);
	?>
</nav>
