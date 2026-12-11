<?php
/**
 * Integration tests for the v1.2.4 breaking-ticker animations: Customizer
 * choices, generated CSS, sanitising, and the rendered homepage.
 *
 * Usage (staging):
 *   ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/ticker.php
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
function anp_tk_assert( $name, $cond, $detail = '' ) {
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
function anp_tk_get( $url ) {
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

/* 1 Choices: the five earlier animations are kept and six are new. */
$choices = array_keys( $schema['ticker_direction']['choices'] );
foreach ( array( 'down', 'left', 'right', 'fade', 'none', 'zoom', 'flip', 'blur', 'bounce', 'wipe', 'marquee' ) as $c ) {
	anp_tk_assert( "TK1 animation choice '$c'", in_array( $c, $choices, true ) );
}
anp_tk_assert( 'TK1 animation reloads the preview (continuous scroll is set up on page load)', ! empty( $schema['ticker_direction']['markup'] ) );
anp_tk_assert( 'TK1 label effect choices: dot, pulse', array( '', 'dot', 'pulse' ) === array_keys( $schema['ticker_label_fx']['choices'] ) );
anp_tk_assert( 'TK1 continuous scroll speed: 20–200 px/s, original 70', 20 === $schema['ticker_scroll_speed']['min'] && 200 === $schema['ticker_scroll_speed']['max'] && '70' === $schema['ticker_scroll_speed']['original'] );

/* 2 Generated CSS. */
$expect = array(
	'zoom'    => '.anp-ticker__item{transform:scale(.8)}',
	'flip'    => '.anp-ticker__list{perspective:600px}',
	'blur'    => '.anp-ticker__item.is-active{filter:none}',
	'bounce'  => '.anp-ticker__item.is-active{transition-timing-function:cubic-bezier(.34,1.7,.6,1)}',
	'wipe'    => '.anp-ticker__item.is-active{clip-path:inset(0 0 0 0)}',
	'marquee' => '.anp-ticker{--anp-ticker-mode:marquee}',
);
foreach ( $expect as $mode => $needle ) {
	$out = $css( array( 'ticker_direction' => $mode ) );
	anp_tk_assert( "TK2 '$mode' emits its rules", false !== strpos( $out, $needle ), $out );
}
anp_tk_assert( 'TK2 theme default emits nothing', '' === $css( array() ) );
anp_tk_assert( 'TK2 label dot shows the ::before dot', false !== strpos( $css( array( 'ticker_label_fx' => 'dot' ) ), '.anp-ticker__label::before{display:inline-block}' ) );
anp_tk_assert( 'TK2 label pulse animates the label', false !== strpos( $css( array( 'ticker_label_fx' => 'pulse' ) ), 'animation:anp-ticker-pulse 2s ease-in-out infinite' ) );
anp_tk_assert( 'TK2 speed sets --anp-ticker-speed', false !== strpos( $css( array( 'ticker_scroll_speed' => '120' ) ), '.anp-ticker{--anp-ticker-speed:120px}' ) );

/* 3 Sanitising. */
$clean = advercio_np_ap_sanitize( array( 'ticker_direction' => 'explode', 'ticker_label_fx' => '<b>', 'ticker_scroll_speed' => '9999' ) );
anp_tk_assert( 'TK3 unknown animation dropped', empty( $clean['ticker_direction'] ) );
anp_tk_assert( 'TK3 unknown label effect dropped', empty( $clean['ticker_label_fx'] ) );
anp_tk_assert( 'TK3 speed capped at 200', ! isset( $clean['ticker_scroll_speed'] ) || (int) $clean['ticker_scroll_speed'] <= 200, wp_json_encode( $clean ) );

/* 4 Rendered homepage. */
update_option( ADVERCIO_NP_APPEARANCE_OPTION, advercio_np_ap_sanitize( array( 'ticker_direction' => 'marquee', 'ticker_label_fx' => 'dot' ) ) );
advercio_np_appearance_values( true );
advercio_np_ap_flush_css();
$html = anp_tk_get( $base . '/' );
anp_tk_assert( 'TK4 homepage carries the continuous-scroll mode', false !== strpos( $html, '--anp-ticker-mode:marquee' ) );
anp_tk_assert( 'TK4 homepage ticker markup unchanged (one item per headline, first active)', 1 === substr_count( $html, 'anp-ticker__item is-active' ) && false !== strpos( $html, 'data-anp-ticker' ) );
$main = (string) file_get_contents( get_template_directory() . '/assets/css/main.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
anp_tk_assert( 'TK4 main.css: keyframes for blink, pulse and continuous scroll', false !== strpos( $main, '@keyframes anp-ticker-blink' ) && false !== strpos( $main, '@keyframes anp-ticker-pulse' ) && false !== strpos( $main, '@keyframes anp-ticker-marquee' ) );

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
