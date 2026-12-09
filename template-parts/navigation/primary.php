<?php
/**
 * Desktop primary navigation (navy bar).
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<nav class="anp-primary-nav" aria-label="<?php esc_attr_e( 'Primary', 'advercio-news-portal-theme' ); ?>">
	<div class="anp-container">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'anp-menu',
				'menu_id'        => 'anp-primary-menu',
				'depth'          => 3,
				'fallback_cb'    => 'advercio_np_menu_fallback',
			)
		);
		?>
	</div>
</nav>
