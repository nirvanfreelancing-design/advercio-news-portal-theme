<?php
/**
 * Site header.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php // Light-only site: stops browser "auto dark" modes from darkening it (see main.css :root). ?>
	<meta name="color-scheme" content="only light">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#anp-main"><?php esc_html_e( 'सामग्री पर जाएं', 'advercio-news-portal-theme' ); ?></a>

<?php advercio_np_hook( 'before_header' ); ?>

<header class="anp-header" id="anp-header">
	<?php
	if ( advercio_np_get_setting( 'general.topbar_enabled' ) ) {
		get_template_part( 'template-parts/header/topbar' );
	}
	get_template_part( 'template-parts/header/masthead' );
	get_template_part( 'template-parts/navigation/primary' );
	get_template_part( 'template-parts/navigation/catbar' );
	?>
</header>

<?php
get_template_part( 'template-parts/navigation/drawer' );

/**
 * Filter whether the breaking ticker shows on this request (default: homepage).
 *
 * @param bool $show Show ticker.
 */
if ( advercio_np_get_setting( 'ticker.enabled' ) && apply_filters( 'advercio_np_show_ticker', is_front_page() ) ) {
	get_template_part( 'template-parts/homepage/ticker' );
}

advercio_np_ad( 'mobile_top' );
advercio_np_hook( 'after_header' );
?>

<main id="anp-main" class="anp-main" tabindex="-1">
<?php advercio_np_hook( 'before_main' ); ?>
