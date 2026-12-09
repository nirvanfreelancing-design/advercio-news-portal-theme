<?php
/**
 * Advercio News Portal Theme bootstrap.
 *
 * Loads the theme's modules. Each module in inc/ owns a single responsibility;
 * see ARCHITECTURE.md for the map.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

define( 'ADVERCIO_NP_VERSION', '1.2.1' );
define( 'ADVERCIO_NP_DIR', get_template_directory() );
define( 'ADVERCIO_NP_URI', get_template_directory_uri() );
define( 'ADVERCIO_NP_OPTION', 'advercio_np_settings' );

$advercio_np_modules = array(
	'icons',
	'settings-schema',
	'setup',
	'enqueue',
	'template-functions',
	'content-queries',
	'post-meta',
	'navigation',
	'ads',
	'integrations',
	'performance',
	'social-feeds',
	'social-youtube',
	'social-facebook',
	'appearance-schema',
	'appearance',
	'appearance-customizer',
	'sidebar',
);

foreach ( $advercio_np_modules as $advercio_np_module ) {
	require_once ADVERCIO_NP_DIR . '/inc/' . $advercio_np_module . '.php';
}

if ( is_admin() ) {
	require_once ADVERCIO_NP_DIR . '/inc/theme-settings.php';
	require_once ADVERCIO_NP_DIR . '/inc/social-admin.php';
	require_once ADVERCIO_NP_DIR . '/inc/appearance-admin.php';
}

unset( $advercio_np_modules, $advercio_np_module );
