<?php
/**
 * Staging only: set Customizer appearance values from the command line, for
 * browser tests and screenshots. Keeps a backup of the values on first use.
 *
 *   wp eval-file tests/seed/seed-appearance.php key=value [key=value …]   # replaces the values (others empty)
 *   wp eval-file tests/seed/seed-appearance.php off                       # restore the backup
 *
 * Values go through the theme's own sanitising, so unknown keys and invalid
 * values are dropped.
 *
 * @package Advercio_News_Portal_Theme
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

$anp_args   = isset( $args ) ? array_values( (array) $args ) : array();
$anp_backup = 'advercio_np_appearance_seed_backup';

if ( isset( $anp_args[0] ) && 'off' === $anp_args[0] ) {
	$anp_saved = get_option( $anp_backup, null );
	if ( null === $anp_saved ) {
		WP_CLI::error( 'No backup to restore.' );
	}
	if ( array() === $anp_saved ) {
		delete_option( ADVERCIO_NP_APPEARANCE_OPTION );
	} else {
		update_option( ADVERCIO_NP_APPEARANCE_OPTION, $anp_saved );
	}
	delete_option( $anp_backup );
	advercio_np_appearance_values( true );
	advercio_np_ap_flush_css();
	WP_CLI::success( 'Appearance values restored.' );
	return;
}

if ( null === get_option( $anp_backup, null ) ) {
	$anp_current = get_option( ADVERCIO_NP_APPEARANCE_OPTION, array() );
	add_option( $anp_backup, is_array( $anp_current ) ? $anp_current : array(), '', false );
}
$anp_values = array();
foreach ( $anp_args as $anp_pair ) {
	if ( false === strpos( $anp_pair, '=' ) ) {
		WP_CLI::error( 'Expected key=value, got: ' . $anp_pair );
	}
	list( $anp_k, $anp_v ) = explode( '=', $anp_pair, 2 );
	$anp_values[ $anp_k ]  = $anp_v;
}
$anp_clean = advercio_np_ap_sanitize( $anp_values );
update_option( ADVERCIO_NP_APPEARANCE_OPTION, $anp_clean );
advercio_np_appearance_values( true );
advercio_np_ap_flush_css();
$anp_dropped = array_diff( array_keys( $anp_values ), array_keys( $anp_clean ) );
WP_CLI::success( 'Appearance values set: ' . ( $anp_clean ? implode( ', ', array_keys( $anp_clean ) ) : 'none' ) . ( $anp_dropped ? '; dropped: ' . implode( ', ', $anp_dropped ) : '' ) );
