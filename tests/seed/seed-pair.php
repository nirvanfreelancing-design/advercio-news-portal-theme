<?php
/**
 * Staging only: put the homepage Video and Vishesh sections alone in one
 * row (as reported for v1.2.1: Vishesh showing one post, banner off), for
 * tests/e2e/homepage-pair.test.js and screenshots.
 *
 *   wp eval-file tests/seed/seed-pair.php       # set up (keeps a backup)
 *   wp eval-file tests/seed/seed-pair.php off   # restore the backup
 *
 * @package Advercio_News_Portal_Theme
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

$anp_backup = 'advercio_np_settings_pair_backup';
if ( in_array( 'off', isset( $args ) ? (array) $args : array(), true ) ) {
	$anp_saved = get_option( $anp_backup, null );
	if ( null === $anp_saved ) {
		WP_CLI::error( 'No backup to restore.' );
	}
	update_option( ADVERCIO_NP_OPTION, $anp_saved );
	delete_option( $anp_backup );
	WP_CLI::success( 'Homepage settings restored.' );
	return;
}

$anp_settings = get_option( ADVERCIO_NP_OPTION, array() );
if ( null === get_option( $anp_backup, null ) ) {
	add_option( $anp_backup, $anp_settings, '', false );
}
$anp_items = isset( $anp_settings['sections']['items'] ) ? $anp_settings['sections']['items'] : array();
$anp_types = wp_list_pluck( $anp_items, 'type' );
$anp_v     = array_search( 'video', $anp_types, true );
$anp_s     = array_search( 'special', $anp_types, true );
if ( false === $anp_v || false === $anp_s || $anp_s !== $anp_v + 1 ) {
	WP_CLI::error( 'Expected a Vishesh section directly after the Video section (tests/seed/seed.php layout).' );
}
$anp_items[ $anp_s ]['limit']          = 1;
$anp_settings['sections']['items']     = $anp_items;
$anp_settings['banner']['enabled']     = false;
update_option( ADVERCIO_NP_OPTION, $anp_settings );
WP_CLI::success( 'Video and Vishesh now share a row on their own.' );
