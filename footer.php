<?php
/**
 * Site footer.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<?php advercio_np_hook( 'after_main' ); ?>
</main>

<?php advercio_np_hook( 'before_footer' ); ?>
<?php get_template_part( 'template-parts/footer/site-footer' ); ?>
<?php advercio_np_hook( 'after_footer' ); ?>

<?php
if ( advercio_np_get_setting( 'mobile.bottom_nav' ) ) {
	get_template_part( 'template-parts/navigation/bottom-nav' );
}
wp_footer();
?>
</body>
</html>
