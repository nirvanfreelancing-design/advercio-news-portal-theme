<?php
/**
 * Integration tests for the v1.2.3 white page background and light-only
 * colour scheme (no browser auto-dark).
 *
 * Usage (staging):
 *   ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/background.php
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
function anp_bg_assert( $name, $cond, $detail = '' ) {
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
function anp_bg_get( $url ) {
	wp_cache_delete( 'alloptions', 'options' );
	$ctx = stream_context_create( array( 'http' => array( 'ignore_errors' => true, 'timeout' => 30 ) ) );
	return (string) file_get_contents( add_query_arg( 'anp_nocache', wp_rand(), $url ), false, $ctx ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/** Set appearance values (replace). */
function anp_bg_ap( $values ) {
	update_option( ADVERCIO_NP_APPEARANCE_OPTION, advercio_np_ap_sanitize( $values ) );
	advercio_np_appearance_values( true );
	advercio_np_ap_flush_css();
}

$orig = get_option( ADVERCIO_NP_APPEARANCE_OPTION, null );
$base = getenv( 'ANP_BASE_URL' ) ? rtrim( getenv( 'ANP_BASE_URL' ), '/' ) : home_url();
$dir  = get_template_directory();
$main = (string) file_get_contents( $dir . '/assets/css/main.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions

/* 1 Stylesheet: light-only scheme, white canvas on html and body through one variable. */
anp_bg_assert( 'BG1 :root declares color-scheme: only light', (bool) preg_match( '/:root\s*\{[^}]*color-scheme:\s*only light/', $main ) );
anp_bg_assert( 'BG1 --anp-page-bg defaults to #FFFFFF', (bool) preg_match( '/--anp-page-bg:\s*#FFFFFF/i', $main ) );
anp_bg_assert( 'BG1 html and body paint the page background', (bool) preg_match( '/\nhtml \{[^}]*background-color: var\(--anp-page-bg\)/', $main ) && (bool) preg_match( '/\nbody \{[^}]*background-color: var\(--anp-page-bg\)/', $main ) );

/* 2 No automatic dark theme anywhere in the public stylesheets or scripts. */
$found = array();
foreach ( array_merge( glob( $dir . '/assets/css/*.css' ), glob( $dir . '/assets/js/*.js' ), array( $dir . '/style.css' ) ) as $file ) {
	if ( false !== strpos( (string) file_get_contents( $file ), 'prefers-color-scheme' ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		$found[] = basename( $file );
	}
}
anp_bg_assert( 'BG2 no prefers-color-scheme rules in theme CSS/JS', empty( $found ), implode( ', ', $found ) );

/* 3 Rendered pages carry the opt-out meta tag. */
anp_bg_ap( array() );
$pages = array(
	'home'   => $base . '/',
	'search' => $base . '/?s=a',
	'404'    => $base . '/anp-no-such-page-' . wp_rand() . '/',
);
$post  = get_posts( array( 'numberposts' => 1, 'post_status' => 'publish' ) );
if ( $post ) {
	$pages['single'] = get_permalink( $post[0] );
}
foreach ( $pages as $name => $url ) {
	$html = anp_bg_get( $url );
	anp_bg_assert( "BG3 $name: <meta name=\"color-scheme\" content=\"only light\"> in <head>", (bool) preg_match( '#<head>.*<meta name="color-scheme" content="only light">.*</head>#s', $html ) );
}

/* 4 Customizer page-background settings set the variable, so html and body change together. */
$schema = advercio_np_ap_schema();
foreach ( array( 'bg_color', 'color_desktop_page_bg', 'color_mobile_page_bg' ) as $key ) {
	anp_bg_assert( "BG4 $key targets :root --anp-page-bg", isset( $schema[ $key ]['rules'][0] ) && array( ':root', '--anp-page-bg' ) === array_slice( $schema[ $key ]['rules'][0], 0, 2 ) );
}
$css = advercio_np_ap_generate_css( array( 'bg_color' => '#FAFAFA' ) );
anp_bg_assert( 'BG4 website background colour is emitted as the variable', false !== strpos( $css, ':root{--anp-page-bg:#FAFAFA}' ), $css );
anp_bg_ap( array( 'bg_color' => '#FAFAFA' ) );
anp_bg_assert( 'BG4 the rendered page carries the chosen colour', false !== strpos( anp_bg_get( $base . '/' ), '--anp-page-bg:#FAFAFA' ) );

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
