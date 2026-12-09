<?php
/**
 * Integration tests for the v1.2.0 Video & Vishesh row.
 *
 * Usage (seeded staging site with the social feeds seeded on, served at
 * ANP_BASE_URL; tests/seed/mu-anp-test-social-images.php in mu-plugins):
 *   wp eval-file tests/seed/seed-social.php
 *   ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/homepage-pair.php
 *
 * Changes the homepage sections, banner and appearance values, fetches the
 * homepage over HTTP and checks the rendered HTML. Everything is restored at
 * the end.
 *
 * @package Advercio_News_Portal_Theme
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

global $anp_base, $anp_pass, $anp_fail, $anp_report;
$anp_base   = rtrim( getenv( 'ANP_BASE_URL' ) ? getenv( 'ANP_BASE_URL' ) : home_url(), '/' );
$anp_pass   = 0;
$anp_fail   = 0;
$anp_report = array();

/** Fetch a homepage URL and return its body. */
function anp_vp_get( $query = array() ) {
	global $anp_base;
	wp_cache_delete( 'alloptions', 'options' );
	$query['anp_nocache'] = wp_rand();
	$ctx                  = stream_context_create( array( 'http' => array( 'ignore_errors' => true, 'timeout' => 30 ) ) );
	return (string) file_get_contents( add_query_arg( $query, $anp_base . '/' ), false, $ctx ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/** Record an assertion. */
function anp_vp_assert( $name, $cond, $detail = '' ) {
	global $anp_pass, $anp_fail, $anp_report;
	if ( $cond ) {
		++$anp_pass;
		$anp_report[] = "PASS  $name";
	} else {
		++$anp_fail;
		$anp_report[] = "FAIL  $name" . ( $detail ? " — $detail" : '' );
	}
}

/** Set appearance values (replace). */
function anp_vp_ap( $values ) {
	update_option( ADVERCIO_NP_APPEARANCE_OPTION, advercio_np_ap_sanitize( $values ) );
	advercio_np_appearance_values( true );
	advercio_np_ap_flush_css();
}

/** The opening tag and body of the homepage section with a class ('' when absent). */
function anp_vp_section( $html, $class ) {
	return preg_match( '#<section class="[^"]*\b' . preg_quote( $class, '#' ) . '\b[^"]*".*?</section>#s', $html, $m ) ? $m[0] : '';
}

if ( ! advercio_np_social_latest( 'facebook' ) ) {
	WP_CLI::error( 'No Facebook items: run tests/seed/seed-social.php first.' );
}

$orig     = array();
$opt_keys = array( ADVERCIO_NP_OPTION, ADVERCIO_NP_APPEARANCE_OPTION, ADVERCIO_NP_SOCIAL_OPTION );
foreach ( $opt_keys as $name ) {
	$orig[ $name ] = get_option( $name, null );
}

/* Homepage: Video (third) + Vishesh (third) in one row, banner off. */
$settings = get_option( ADVERCIO_NP_OPTION, array() );
$items    = isset( $settings['sections']['items'] ) ? $settings['sections']['items'] : array();
$have     = array();
foreach ( $items as $i => $item ) {
	if ( in_array( $item['type'], array( 'video', 'special', 'banner' ), true ) ) {
		$have[ $item['type'] ] = $i;
	}
}
if ( ! isset( $have['video'], $have['special'] ) ) {
	WP_CLI::error( 'The homepage needs a Video and a Vishesh section: run tests/seed/seed.php first.' );
}
$base_items = $items;
foreach ( array( 'video', 'special' ) as $t ) {
	$base_items[ $have[ $t ] ]['width']   = 'third';
	$base_items[ $have[ $t ] ]['enabled'] = true;
}
$base_items[ $have['special'] ]['limit'] = 1;
// Put the two next to each other: Vishesh directly after Video.
$special_row = $base_items[ $have['special'] ];
unset( $base_items[ $have['special'] ] );
$base_items = array_values( $base_items );
$video_pos  = array_search( 'video', wp_list_pluck( $base_items, 'type' ), true );
array_splice( $base_items, $video_pos + 1, 0, array( $special_row ) );
// The section after Vishesh must not join their row.
if ( isset( $base_items[ $video_pos + 2 ] ) && in_array( $base_items[ $video_pos + 2 ]['type'], array( 'category', 'latest', 'banner' ), true ) ) {
	$base_items[ $video_pos + 2 ]['width'] = 'full';
}

$settings['sections']['items'] = $base_items;
$settings['banner']['enabled'] = false;
update_option( ADVERCIO_NP_OPTION, $settings );
anp_vp_ap( array() );

/* 1 The pair helper (pure). */
$defaults = advercio_np_field_defaults( advercio_np_settings_schema()['sections']['fields']['items']['fields'] );
$types    = array( 'category', 'latest', 'video', 'special', 'banner' );
$spans    = array( 'quarter' => 6, 'narrow-third' => 7, 'third' => 8, 'wide-third' => 9, 'half' => 12, 'two-thirds' => 16, 'full' => 24 );
$sec      = static function ( $type, $width ) {
	return array( 'type' => $type, 'width' => $width );
};
$p        = advercio_np_video_special_pairs( array( $sec( 'featured', 'full' ), $sec( 'video', 'third' ), $sec( 'special', 'third' ), $sec( 'gallery', 'full' ) ), $defaults, $types, $spans );
anp_vp_assert( 'VP1 video + Vishesh alone in a row are a pair', array( 1 => 'video', 2 => 'special' ) === $p, wp_json_encode( $p ) );
$p = advercio_np_video_special_pairs( array( $sec( 'video', 'third' ), $sec( 'special', 'third' ), $sec( 'banner', 'third' ) ), $defaults, $types, $spans );
anp_vp_assert( 'VP1 a third section in the row: no pair', array() === $p, wp_json_encode( $p ) );
$p = advercio_np_video_special_pairs( array( $sec( 'video', 'half' ), $sec( 'special', 'half' ) ), $defaults, $types, $spans );
anp_vp_assert( 'VP1 a row that is already full keeps its widths', array() === $p, wp_json_encode( $p ) );
$p = advercio_np_video_special_pairs( array( $sec( 'special', 'quarter' ), $sec( 'video', 'two-thirds' ) ), $defaults, $types, $spans );
anp_vp_assert( 'VP1 order inside the row does not matter', array( 0 => 'special', 1 => 'video' ) === $p, wp_json_encode( $p ) );
$p = advercio_np_video_special_pairs( array( $sec( 'video', 'full' ), $sec( 'special', 'third' ) ), $defaults, $types, $spans );
anp_vp_assert( 'VP1 full-width video is not paired', array() === $p, wp_json_encode( $p ) );

/* 2 Paired row: featured Facebook card, title-below video. */
$html    = anp_vp_get();
$video   = anp_vp_section( $html, 'anp-block--video' );
$special = anp_vp_section( $html, 'anp-block--special' );
anp_vp_assert( 'VP2 video section is paired', false !== strpos( $video, 'anp-pair--video' ) );
anp_vp_assert( 'VP2 Vishesh section is paired', false !== strpos( $special, 'anp-pair--special' ) && false !== strpos( $special, 'anp-block--has-feature' ) );
anp_vp_assert( 'VP2 Facebook post is a featured card', false !== strpos( $special, 'anp-card--feature anp-card--facebook' ) );
anp_vp_assert( 'VP2 featured image is shown complete (contain box)', (bool) preg_match( '#anp-card--feature.*?anp-card__media anp-card__media--contain#s', $special ) );
anp_vp_assert( 'VP2 only one Facebook post is shown', 1 === substr_count( $special, 'data-anp-source="facebook"' ) );
anp_vp_assert( 'VP2 “Facebook पर देखें” link opens the post in a new tab', (bool) preg_match( '#<a class="anp-card__fb-link" href="https://www\.facebook\.com/[^"]+" target="_blank" rel="noopener">\s*Facebook पर देखें#u', $special ) );
anp_vp_assert( 'VP2 the link announces the new tab', false !== strpos( $special, '(opens in a new tab)' ) );
anp_vp_assert( 'VP2 date and source are shown', false !== strpos( $special, 'anp-meta__date' ) && false !== strpos( $special, 'anp-meta__source' ) );
anp_vp_assert( 'VP2 paired video shows its title below the frame', false !== strpos( $video, 'anp-card--video-lead' ) && false === strpos( $video, 'anp-card--video-overlay' ) );
anp_vp_assert( 'VP2 no placeholder text', false === stripos( $special . $video, 'lorem' ) && false === stripos( $special . $video, 'placeholder' ) );

/* 3 Text-only post. */
$special = anp_vp_section( anp_vp_get( array( 'anp_test_fb' => 'none' ) ), 'anp-block--special' );
anp_vp_assert( 'VP3 text-only post gets the text card', false !== strpos( $special, 'anp-card--fb-textonly' ) && false !== strpos( $special, 'anp-card__fb-mark' ) );
anp_vp_assert( 'VP3 text-only card has no image', ! preg_match( '#anp-card--feature.*?<img#s', $special ) );
anp_vp_assert( 'VP3 text-only card keeps the Facebook link', false !== strpos( $special, 'anp-card__fb-link' ) );

/* 3b No Facebook post (feed switched off): the first Vishesh article takes the featured place. */
$social                        = get_option( ADVERCIO_NP_SOCIAL_OPTION, array() );
$social['facebook']['enabled'] = false;
update_option( ADVERCIO_NP_SOCIAL_OPTION, $social );
$special = anp_vp_section( anp_vp_get(), 'anp-block--special' );
anp_vp_assert( 'VP3 without Facebook the first article is the featured card', false !== strpos( $special, 'anp-card--grid anp-card--feature anp-card--post-feature' ) && false === strpos( $special, 'data-anp-source="facebook"' ) );
anp_vp_assert( 'VP3 the featured article links to the article', (bool) preg_match( '#anp-card--post-feature.*?<h3 class="anp-card__title"><a href="' . preg_quote( home_url( '/' ), '#' ) . '#s', $special ) );
anp_vp_assert( 'VP3 the featured article image is requested large enough', (bool) preg_match( '#anp-card--post-feature.*?sizes="\(max-width: 767px\) 100vw, \(max-width: 1199px\) 50vw, 600px"#s', $special ) || false === strpos( $special, 'srcset' ) );
update_option( ADVERCIO_NP_SOCIAL_OPTION, $orig[ ADVERCIO_NP_SOCIAL_OPTION ] );

/* 4 Customizer options. */
anp_vp_ap( array( 'special_fb_layout' => 'row' ) );
$special = anp_vp_section( anp_vp_get(), 'anp-block--special' );
anp_vp_assert( 'VP4 “Small row” restores the v1.1.1 Facebook row', false === strpos( $special, 'anp-card--feature' ) && false !== strpos( $special, 'anp-card--row anp-card--facebook' ) );

anp_vp_ap( array( 'video_layout' => 'overlay' ) );
$video = anp_vp_section( anp_vp_get(), 'anp-block--video' );
anp_vp_assert( 'VP4 “Title over the video” keeps the overlay in the pair', false !== strpos( $video, 'anp-card--video-overlay' ) );

anp_vp_ap( array( 'pair_columns' => 'configured' ) );
$html = anp_vp_get();
anp_vp_assert( 'VP4 “Use the widths set in Homepage Sections” turns pairing off', false === strpos( $html, 'anp-pair--' ) && false === strpos( $html, 'anp-card--feature' ) );

anp_vp_ap( array( 'pair_columns' => '14-10', 'pair_card_gap' => '20', 'pair_title_size' => '22', 'pair_title_size_mobile' => '17' ) );
$css = advercio_np_ap_generate_css( advercio_np_appearance_values( true ) );
anp_vp_assert( 'VP4 column proportions set the pair spans', false !== strpos( $css, '--anp-pair-video:14' ) && false !== strpos( $css, '--anp-pair-special:10' ) );
anp_vp_assert( 'VP4 card spacing and headline size set variables', false !== strpos( $css, '--anp-pair-card-gap:20px' ) && false !== strpos( $css, '--anp-pair-title:22px' ) );
anp_vp_assert( 'VP4 phone headline size applies on phones only', (bool) preg_match( '#@media \(max-width: ?767px\)\{[^@]*--anp-pair-title:17px#', $css ) );

anp_vp_ap( array( 'special_fb_layout' => 'feature' ) );
/* 5 With the banner in the row: unchanged v1.1.1 layout, unless the featured card is forced. */
$settings['banner']['enabled'] = true;
$banner_items                  = $base_items;
$vpos                          = array_search( 'video', wp_list_pluck( $banner_items, 'type' ), true );
$banner_row                    = array(
	'enabled' => true,
	'type'    => 'banner',
	'width'   => 'third',
);
if ( isset( $have['banner'] ) ) {
	$banner_row          = $items[ $have['banner'] ];
	$banner_row['width'] = 'third';
	foreach ( $banner_items as $k => $it ) {
		if ( 'banner' === $it['type'] ) {
			unset( $banner_items[ $k ] );
		}
	}
	$banner_items = array_values( $banner_items );
	$vpos         = array_search( 'video', wp_list_pluck( $banner_items, 'type' ), true );
}
array_splice( $banner_items, $vpos + 2, 0, array( wp_parse_args( $banner_row, $defaults ) ) );
$settings['sections']['items'] = $banner_items;
update_option( ADVERCIO_NP_OPTION, $settings );
$html    = anp_vp_get();
$special = anp_vp_section( $html, 'anp-block--special' );
anp_vp_assert( 'VP5 “Featured card” forces the card outside a pair', false === strpos( $html, 'anp-pair--' ) && false !== strpos( $special, 'anp-card--feature' ) );
anp_vp_ap( array() );
$html    = anp_vp_get();
$special = anp_vp_section( $html, 'anp-block--special' );
$video   = anp_vp_section( $html, 'anp-block--video' );
anp_vp_assert( 'VP5 three sections in the row: no pair', false === strpos( $html, 'anp-pair--' ) );
anp_vp_assert( 'VP5 three sections in the row: Facebook row and video overlay as in v1.1.1', false === strpos( $special, 'anp-card--feature' ) && false !== strpos( $video, 'anp-card--video-overlay' ) );

// Restore.
foreach ( $orig as $name => $value ) {
	if ( null === $value ) {
		delete_option( $name );
	} else {
		update_option( $name, $value );
	}
}
advercio_np_appearance_values( true );
advercio_np_ap_flush_css();

WP_CLI::line( implode( "\n", $anp_report ) );
WP_CLI::line( sprintf( "\n%d passed, %d failed", $anp_pass, $anp_fail ) );
if ( $anp_fail ) {
	WP_CLI::halt( 1 );
}
