<?php
/**
 * Mobile off-canvas menu (opened by the hamburger).
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="anp-drawer" id="anp-drawer" hidden>
	<div class="anp-drawer__backdrop" data-anp-drawer-close></div>
	<div class="anp-drawer__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Menu', 'advercio-news-portal-theme' ); ?>">
		<div class="anp-drawer__head">
			<span class="anp-drawer__title"><?php echo esc_html( advercio_np_brand_title() ); ?></span>
			<button class="anp-icon-btn" type="button" data-anp-drawer-close>
				<?php advercio_np_icon( 'close', array( 'size' => 22 ) ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Close menu', 'advercio-news-portal-theme' ); ?></span>
			</button>
		</div>
		<div class="anp-drawer__search"><?php get_search_form( array( 'aria_label' => __( 'Mobile search', 'advercio-news-portal-theme' ) ) ); ?></div>
		<nav aria-label="<?php esc_attr_e( 'Mobile', 'advercio-news-portal-theme' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'anp-drawer__menu',
					'menu_id'        => 'anp-drawer-menu',
					'depth'          => 2,
					'fallback_cb'    => 'advercio_np_menu_fallback',
				)
			);
			if ( has_nav_menu( 'topbar' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'topbar',
						'container'      => false,
						'menu_class'     => 'anp-drawer__menu anp-drawer__menu--utility',
						'menu_id'        => 'anp-drawer-utility',
						'depth'          => 1,
						'fallback_cb'    => false,
					)
				);
			}
			?>
		</nav>
		<?php advercio_np_social_list( 'anp-social anp-social--drawer', 18 ); ?>
	</div>
</div>
