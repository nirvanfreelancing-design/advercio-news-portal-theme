<?php
/**
 * Integration tests for the v1.2.2 article page: balanced related-news grid
 * and the sticky-sidebar settings.
 *
 * Usage (staging, with the long test article):
 *   wp eval-file tests/seed/seed-article.php
 *   ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/article.php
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
function anp_ar_assert( $name, $cond, $detail = '' ) {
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
function anp_ar_get( $url ) {
	wp_cache_delete( 'alloptions', 'options' );
	$ctx = stream_context_create( array( 'http' => array( 'ignore_errors' => true, 'timeout' => 30 ) ) );
	return (string) file_get_contents( add_query_arg( 'anp_nocache', wp_rand(), $url ), false, $ctx ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/** Set appearance values (replace). */
function anp_ar_ap( $values ) {
	update_option( ADVERCIO_NP_APPEARANCE_OPTION, advercio_np_ap_sanitize( $values ) );
	advercio_np_appearance_values( true );
	advercio_np_ap_flush_css();
}

/** The related section's class and number of cards. */
function anp_ar_related( $html ) {
	if ( ! preg_match( '#<section class="(anp-related[^"]*)".*?</section>#s', $html, $m ) ) {
		return array( '', 0 );
	}
	return array( $m[1], substr_count( $m[0], '<article class="anp-card anp-card--grid' ) );
}

$article = get_posts(
	array(
		'meta_key'    => '_anp_test_article', // phpcs:ignore WordPress.DB.SlowDBQuery
		'numberposts' => 1,
	)
);
if ( ! $article ) {
	WP_CLI::error( 'Run tests/seed/seed-article.php first.' );
}
$url  = get_permalink( $article[0] );
$orig = get_option( ADVERCIO_NP_APPEARANCE_OPTION, null );
$cat  = advercio_np_primary_category( $article[0] );
$have = count(
	get_posts(
		array(
			'cat'          => $cat->term_id,
			'post__not_in' => array( $article[0]->ID ),
			'numberposts'  => 8,
			'fields'       => 'ids',
		)
	)
);

/* 1 Layout rule: no row with a lone card. */
$expect = array(
	0  => array( 1, 0 ),
	1  => array( 1, 1 ),
	2  => array( 2, 2 ),
	3  => array( 3, 3 ),
	4  => array( 4, 4 ),
	5  => array( 4, 4 ),
	6  => array( 3, 6 ),
	7  => array( 3, 6 ),
	8  => array( 4, 8 ),
	9  => array( 3, 9 ),
	12 => array( 4, 12 ),
);
$bad = array();
foreach ( $expect as $n => $want ) {
	$l = advercio_np_related_layout( $n );
	if ( array( $l['columns'], $l['count'] ) !== $want ) {
		$bad[] = "$n→{$l['count']}/{$l['columns']}";
	}
	if ( $l['count'] && 0 !== $l['count'] % $l['columns'] ) {
		$bad[] = "$n leaves a partial row";
	}
}
anp_ar_assert( 'AR1 balanced columns and counts for 0–12 posts', ! $bad, implode( ', ', $bad ) );
$l = advercio_np_related_layout( 5, 'two' );
anp_ar_assert( 'AR1 “two per row” keeps an even count', 2 === $l['columns'] && 4 === $l['count'] );

/* 2 Rendered grid. */
anp_ar_ap( array() );
list( $class, $n ) = anp_ar_related( anp_ar_get( $url ) );
anp_ar_assert( 'AR2 default: 4 related posts in one row of 4', $have >= 4 ? ( 4 === $n && false !== strpos( $class, 'anp-related--c4' ) ) : ( $n > 0 ), "$class / $n" );

anp_ar_ap( array( 'related_count' => '3' ) );
list( $class, $n ) = anp_ar_related( anp_ar_get( $url ) );
anp_ar_assert( 'AR2 3 posts: one row of 3, marked odd for narrow screens', 3 === $n && false !== strpos( $class, 'anp-related--c3' ) && false !== strpos( $class, 'anp-related--odd' ), "$class / $n" );

anp_ar_ap( array( 'related_count' => '6' ) );
list( $class, $n ) = anp_ar_related( anp_ar_get( $url ) );
$l = advercio_np_related_layout( min( 6, $have ) );
anp_ar_assert( 'AR2 6 posts: balanced rows', $n === $l['count'] && false !== strpos( $class, 'anp-related--c' . $l['columns'] ), "$class / $n (have $have)" );

anp_ar_ap( array( 'related_layout' => 'two' ) );
list( $class, $n ) = anp_ar_related( anp_ar_get( $url ) );
anp_ar_assert( 'AR2 “two per row”: two columns, even count', false !== strpos( $class, 'anp-related--c2' ) && 0 === $n % 2, "$class / $n" );

anp_ar_ap( array( 'related_count' => '99<script>' ) );
anp_ar_assert( 'AR2 invalid count is rejected', '' === (string) advercio_np_ap( 'related_count' ) );

/* 3 Sticky sidebar settings. */
anp_ar_ap( array( 'sidebar_sticky_gap' => '24' ) );
$css = advercio_np_ap_generate_css( advercio_np_appearance_values( true ) );
anp_ar_assert( 'AR3 sticky gap sets the variable read by theme.js', false !== strpos( $css, '--anp-sb-sticky-gap:24px' ) );
anp_ar_ap( array( 'sidebar_sticky' => 'off' ) );
$css = advercio_np_ap_generate_css( advercio_np_appearance_values( true ) );
anp_ar_assert( 'AR3 “Off” still makes the sidebar scroll with the page', (bool) preg_match( '#\.anp-sidebar\{[^}]*position:static#', $css ) );

/* 4 Template: related news and comments share the sidebar's layout row; the footer does not. */
$html = anp_ar_get( $url );
$pos  = array(
	'layout'   => strpos( $html, 'anp-layout--sidebar' ),
	'related'  => strpos( $html, 'class="anp-related' ),
	'comments' => strpos( $html, 'id="comments"' ) ? strpos( $html, 'id="comments"' ) : strpos( $html, 'id="respond"' ),
	'sidebar'  => strpos( $html, '<aside class="anp-sidebar' ),
	'footer'   => strpos( $html, '<footer class="anp-footer"' ),
);
anp_ar_assert( 'AR4 article, related news, comments and sidebar sit in one layout row before the footer', ! in_array( false, $pos, true ) && $pos['layout'] < $pos['related'] && $pos['related'] < $pos['comments'] && $pos['comments'] < $pos['sidebar'] && $pos['sidebar'] < $pos['footer'], wp_json_encode( $pos ) );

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
