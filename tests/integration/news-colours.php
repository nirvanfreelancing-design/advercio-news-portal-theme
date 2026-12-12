<?php
/**
 * Integration tests for v1.2.5: separate colours for the bullet headlines
 * (points under a lead story) and the space around complete Facebook images.
 *
 * Usage (staging):
 *   ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/news-colours.php
 *
 * Appearance values are restored at the end.
 *
 * @package Advercio_News_Portal_Theme
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

global $anp_pass, $anp_fail, $anp_report;
$anp_pass   = 0;
$anp_fail   = 0;
$anp_report = array();

/** Record an assertion. */
function anp_nc_assert( $name, $cond, $detail = '' ) {
	global $anp_pass, $anp_fail, $anp_report;
	if ( $cond ) {
		++$anp_pass;
		$anp_report[] = "PASS  $name";
	} else {
		++$anp_fail;
		$anp_report[] = "FAIL  $name" . ( $detail ? " — $detail" : '' );
	}
}

/** Fetch a URL and return its body. */
function anp_nc_get( $url ) {
	wp_cache_delete( 'alloptions', 'options' );
	$ctx = stream_context_create( array( 'http' => array( 'ignore_errors' => true, 'timeout' => 30 ) ) );
	return (string) file_get_contents( add_query_arg( 'anp_nocache', wp_rand(), $url ), false, $ctx ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

$orig   = get_option( ADVERCIO_NP_APPEARANCE_OPTION, null );
$base   = getenv( 'ANP_BASE_URL' ) ? rtrim( getenv( 'ANP_BASE_URL' ), '/' ) : home_url();
$schema = advercio_np_ap_schema();
$guard  = advercio_np_ap_guard_css();
$css    = static function ( $values ) use ( $guard ) {
	$out = advercio_np_ap_generate_css( $values );
	return 0 === strpos( $out, $guard ) ? substr( $out, strlen( $guard ) ) : $out;
};

/* 1 Settings exist with the theme's original values. */
anp_nc_assert( 'NC1 bullet headline colour, original #17212B', isset( $schema['color_bullet_title'] ) && '#17212B' === $schema['color_bullet_title']['original'] );
anp_nc_assert( 'NC1 bullet marker colour, original saffron', isset( $schema['color_bullet_marker'] ) && '#ED7015' === $schema['color_bullet_marker']['original'] );
anp_nc_assert( 'NC1 Facebook image surround: white, dark', isset( $schema['special_backdrop'] ) && array( '', 'white', 'dark' ) === array_keys( $schema['special_backdrop']['choices'] ) );
$pairs = wp_list_pluck( advercio_np_ap_contrast_pairs(), 0 );
anp_nc_assert( 'NC1 bullet colour has a contrast check', in_array( 'color_bullet_title', $pairs, true ) );

/* 2 Generated CSS. */
$h = $css( array( 'color_heading' => '#1E4FA3' ) );
anp_nc_assert( 'NC2 headline colour still colours card and article titles', false !== strpos( $h, '.anp-card__title, .anp-article__title{color:#1E4FA3}' ), $h );
anp_nc_assert( 'NC2 headline colour keeps bullets on their own colour (text colour by default)', false !== strpos( $h, '.anp-card--bullet .anp-card__title{color:var(--anp-bullet-title, var(--anp-text))}' ), $h );
$b = $css( array( 'color_bullet_title' => '#A51D16' ) );
anp_nc_assert( 'NC2 bullet colour alone sets the variable and the rule', false !== strpos( $b, ':root{--anp-bullet-title:#A51D16}' ) && false !== strpos( $b, '.anp-card--bullet .anp-card__title{color:var(--anp-bullet-title)}' ), $b );
anp_nc_assert( 'NC2 marker colour', false !== strpos( $css( array( 'color_bullet_marker' => '#138808' ) ), '.anp-card--bullet::before{background:#138808}' ) );
$w = $css( array( 'special_backdrop' => 'white' ) );
anp_nc_assert( 'NC2 white surround hides the blurred copy', false !== strpos( $w, '.anp-card__media--contain{background:#FFFFFF' ) && false !== strpos( $w, '.anp-img--backdrop{display:none}' ), $w );
anp_nc_assert( 'NC2 dark surround hides the blurred copy only', false !== strpos( $css( array( 'special_backdrop' => 'dark' ) ), '.anp-img--backdrop{display:none}' ) && false === strpos( $css( array( 'special_backdrop' => 'dark' ) ), '#FFFFFF' ) );
anp_nc_assert( 'NC2 theme default emits nothing', '' === $css( array() ) );

/* 3 Sanitising. */
$clean = advercio_np_ap_sanitize( array( 'special_backdrop' => 'pink', 'color_bullet_title' => 'javascript:x', 'color_bullet_marker' => 'red;}' ) );
anp_nc_assert( 'NC3 invalid values dropped', array() === $clean, wp_json_encode( $clean ) );

/* 4 Rendered homepage. */
update_option( ADVERCIO_NP_APPEARANCE_OPTION, advercio_np_ap_sanitize( array( 'color_heading' => '#1E4FA3', 'special_backdrop' => 'white' ) ) );
advercio_np_appearance_values( true );
advercio_np_ap_flush_css();
$html = anp_nc_get( $base . '/' );
anp_nc_assert( 'NC4 homepage carries the bullet rule and the white surround', false !== strpos( $html, 'var(--anp-bullet-title, var(--anp-text))' ) && false !== strpos( $html, '.anp-card__media--contain{background:#FFFFFF' ) );

// Restore.
if ( null === $orig ) {
	delete_option( ADVERCIO_NP_APPEARANCE_OPTION );
} else {
	update_option( ADVERCIO_NP_APPEARANCE_OPTION, $orig );
}
advercio_np_appearance_values( true );
advercio_np_ap_flush_css();

WP_CLI::line( implode( "\n", $anp_report ) );
WP_CLI::line( sprintf( "\n%d passed, %d failed", $anp_pass, $anp_fail ) );
if ( $anp_fail ) {
	WP_CLI::halt( 1 );
}
