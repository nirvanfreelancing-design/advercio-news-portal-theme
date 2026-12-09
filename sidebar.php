<?php
/**
 * Sidebar.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<aside class="anp-sidebar" aria-label="<?php esc_attr_e( 'Sidebar', 'advercio-news-portal-theme' ); ?>">
	<?php advercio_np_ad( 'sidebar' ); ?>
	<?php dynamic_sidebar( 'sidebar-1' ); ?>
</aside>
