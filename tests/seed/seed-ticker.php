<?php
/**
 * Staging only: choose the breaking-ticker animation and label effect, for
 * tests/e2e/ticker.test.js and screenshots. Keeps a backup of the appearance
 * values on first use.
 *
 *   wp eval-file tests/seed/seed-ticker.php <animation> [label-effect] [speed]
 *       animation:    default | down | left | right | fade | zoom | flip | blur | bounce | wipe | marquee | none
 *       label-effect: none | dot | pulse
 *       speed:        continuous scroll speed in px per second
 *   wp eval-file tests/seed/seed-ticker.php off   # restore the backup
 *
 * @package Advercio_News_Portal_Theme
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

$anp_args   = isset( $args ) ? array_values( (array) $args ) : array();
$anp_backup = 'advercio_np_appearance_ticker_backup';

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

$anp_schema = advercio_np_ap_schema();
$anp_mode   = isset( $anp_args[0] ) ? $anp_args[0] : 'default';
$anp_fx     = isset( $anp_args[1] ) ? $anp_args[1] : 'none';
if ( 'default' !== $anp_mode && ! isset( $anp_schema['ticker_direction']['choices'][ $anp_mode ] ) ) {
	WP_CLI::error( 'Unknown animation: ' . $anp_mode );
}
if ( 'none' !== $anp_fx && ! isset( $anp_schema['ticker_label_fx']['choices'][ $anp_fx ] ) ) {
	WP_CLI::error( 'Unknown label effect: ' . $anp_fx );
}

$anp_values = get_option( ADVERCIO_NP_APPEARANCE_OPTION, array() );
$anp_values = is_array( $anp_values ) ? $anp_values : array();
if ( null === get_option( $anp_backup, null ) ) {
	add_option( $anp_backup, $anp_values, '', false );
}
$anp_values['ticker_direction']    = 'default' === $anp_mode ? '' : $anp_mode;
$anp_values['ticker_label_fx']     = 'none' === $anp_fx ? '' : $anp_fx;
$anp_values['ticker_scroll_speed'] = isset( $anp_args[2] ) ? (string) (int) $anp_args[2] : '';
update_option( ADVERCIO_NP_APPEARANCE_OPTION, advercio_np_ap_sanitize( $anp_values ) );
advercio_np_appearance_values( true );
advercio_np_ap_flush_css();
WP_CLI::success( sprintf( 'Ticker animation: %s; label effect: %s.', $anp_mode, $anp_fx ) );
