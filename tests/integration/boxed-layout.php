<?php
/**
 * Integration tests for v1.2.6: the boxed site layout (the site in a centred
 * white box on computers, full width on tablets and phones).
 *
 * Usage (staging):
 *   ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/boxed-layout.php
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
function anp_bx_assert( $name, $cond, $detail = '' ) {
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
function anp_bx_get( $url ) {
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
anp_bx_assert( 'BX1 site layout: boxed only (full width is the default)', isset( $schema['site_layout'] ) && array( '', 'boxed' ) === array_keys( $schema['site_layout']['choices'] ) );
anp_bx_assert( 'BX1 box width 1000–1600, original 1220', isset( $schema['box_width'] ) && '1220' === (string) $schema['box_width']['original'] );
anp_bx_assert( 'BX1 outside colour, original #EEF0F3', isset( $schema['box_outer_bg'] ) && '#EEF0F3' === $schema['box_outer_bg']['original'] );
anp_bx_assert( 'BX1 space above and below, original 24', isset( $schema['box_gap'] ) && '24' === (string) $schema['box_gap']['original'] );
anp_bx_assert( 'BX1 box edge: border, none', isset( $schema['box_edge'] ) && array( '', 'border', 'none' ) === array_keys( $schema['box_edge']['choices'] ) );
anp_bx_assert( 'BX1 all in the Site layout (boxed) section', 1 === count( array_unique( array( $schema['site_layout']['section'], $schema['box_width']['section'], $schema['box_outer_bg']['section'], $schema['box_gap']['section'], $schema['box_edge']['section'] ) ) ) );

/* 2 Generated CSS. */
$c       = $css( array( 'site_layout' => 'boxed' ) );
$desktop = strpos( $c, '@media (min-width: 1024px){' );
anp_bx_assert( 'BX2 boxed rules sit inside the computer media query', false !== $desktop && false !== strpos( $c, 'html{background-color:var(--anp-outer-bg, #EEF0F3)}', $desktop ) && false !== strpos( $c, 'body{max-width:var(--anp-box-width, 1220px);margin:var(--anp-box-gap, 24px) auto;', $desktop ), $c );
anp_bx_assert( 'BX2 no boxed rule outside the media query', false === strpos( substr( $c, 0, (int) $desktop ), 'max-width:var(--anp-box-width' ), $c );
anp_bx_assert( 'BX2 full-width blocks stay inside the box', false !== strpos( $c, '.entry-content .alignfull{margin-left:0;margin-right:0;width:100%;max-width:100%}', $desktop ) );
$o = $css( array( 'site_layout' => 'boxed', 'box_width' => '1300', 'box_outer_bg' => '#E2E6EA', 'box_gap' => '40', 'box_edge' => 'border' ) );
anp_bx_assert( 'BX2 outside colour and edge variables', false !== strpos( $o, '--anp-outer-bg:#E2E6EA' ) && false !== strpos( $o, '--anp-box-edge:0 0 0 1px var(--anp-border)' ), $o );
anp_bx_assert( 'BX2 width and space variables for computers', false !== strpos( $o, '@media (min-width: 1024px){' ) && false !== strpos( $o, '--anp-box-width:1300px' ) && false !== strpos( $o, '--anp-box-gap:40px' ), $o );
anp_bx_assert( 'BX2 edge none', false !== strpos( $css( array( 'box_edge' => 'none' ) ), '--anp-box-edge:none' ) );
anp_bx_assert( 'BX2 box settings alone do not box the site', false === strpos( $css( array( 'box_width' => '1300', 'box_gap' => '40' ) ), 'max-width:var(--anp-box-width' ) );
anp_bx_assert( 'BX2 theme default emits nothing', '' === $css( array() ) );

/* 3 Sanitising. */
$clean = advercio_np_ap_sanitize( array( 'site_layout' => 'wide', 'box_outer_bg' => 'red;}', 'box_edge' => 'x' ) );
anp_bx_assert( 'BX3 invalid layout, colour and edge dropped', array() === $clean, wp_json_encode( $clean ) );
$clamp = advercio_np_ap_sanitize( array( 'box_width' => '5000', 'box_gap' => '-3' ) );
anp_bx_assert( 'BX3 sizes held to their range', array( 'box_gap' => '0', 'box_width' => '1600' ) == $clamp, wp_json_encode( $clamp ) ); // phpcs:ignore Universal.Operators.StrictComparisons

/* 4 Rendered pages. */
update_option( ADVERCIO_NP_APPEARANCE_OPTION, advercio_np_ap_sanitize( array( 'site_layout' => 'boxed', 'box_outer_bg' => '#E2E6EA' ) ) );
advercio_np_appearance_values( true );
advercio_np_ap_flush_css();
$html = anp_bx_get( $base . '/' );
anp_bx_assert( 'BX4 homepage carries the boxed rules', false !== strpos( $html, 'max-width:var(--anp-box-width, 1220px)' ) && false !== strpos( $html, '--anp-outer-bg:#E2E6EA' ) );
anp_bx_assert( 'BX4 page keeps the light colour scheme meta', false !== strpos( $html, 'name="color-scheme" content="only light"' ) );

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
