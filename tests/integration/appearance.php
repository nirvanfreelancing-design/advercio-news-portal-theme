<?php
/**
 * Integration tests for the v1.2.0 appearance & layout customizer.
 *
 * Usage (seeded staging site, served at ANP_BASE_URL):
 *   ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/appearance.php
 *
 * Every test sets appearance values through the theme's own functions, then
 * fetches the public page over real HTTP and asserts on the rendered HTML /
 * CSS. All options touched are restored at the end.
 *
 * @package Advercio_News_Portal_Theme
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

require_once ABSPATH . 'wp-admin/includes/template.php';
require_once ABSPATH . 'wp-admin/includes/misc.php';
require_once get_template_directory() . '/inc/appearance-admin.php';

global $anp_base, $anp_pass, $anp_fail, $anp_report;
$anp_base   = rtrim( getenv( 'ANP_BASE_URL' ) ? getenv( 'ANP_BASE_URL' ) : home_url(), '/' );
$anp_pass   = 0;
$anp_fail   = 0;
$anp_report = array();

/** Fetch a URL and return its body. */
function anp_ap_get( $path ) {
	global $anp_base;
	$ctx = stream_context_create( array( 'http' => array( 'ignore_errors' => true, 'timeout' => 30 ) ) );
	return (string) file_get_contents( add_query_arg( 'anp_nocache', wp_rand(), $anp_base . $path ), false, $ctx ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/** Record an assertion. */
function anp_ap_assert( $name, $cond, $detail = '' ) {
	global $anp_pass, $anp_fail, $anp_report;
	if ( $cond ) {
		++$anp_pass;
		$anp_report[] = "PASS  $name";
	} else {
		++$anp_fail;
		$anp_report[] = "FAIL  $name" . ( $detail ? " — $detail" : '' );
	}
}

/** The appearance <style> of a page ('' when absent). */
function anp_ap_style( $html, $id = 'advercio-np-appearance-css' ) {
	return preg_match( '#<style id="' . preg_quote( $id, '#' ) . '">(.*?)</style>#s', $html, $m ) ? $m[1] : '';
}

/** Store values (replace) and return the homepage. */
function anp_ap_set( $values, $path = '/' ) {
	update_option( ADVERCIO_NP_APPEARANCE_OPTION, advercio_np_ap_sanitize( $values ) );
	advercio_np_appearance_values( true );
	return anp_ap_get( $path );
}

wp_set_current_user( 1 );
$orig_ap       = get_option( ADVERCIO_NP_APPEARANCE_OPTION, null );
$orig_css      = get_option( ADVERCIO_NP_CUSTOM_CSS_OPTION, null );
$orig_settings = get_option( ADVERCIO_NP_OPTION );
$orig_backups  = get_option( ADVERCIO_NP_AP_BACKUPS, null );
$orig_presets  = get_option( ADVERCIO_NP_AP_PRESETS, null );
delete_option( ADVERCIO_NP_APPEARANCE_OPTION );
delete_option( ADVERCIO_NP_CUSTOM_CSS_OPTION );
delete_option( ADVERCIO_NP_AP_BACKUPS );

/* 01 Default: nothing customised → no CSS at all, original look. */
$home = anp_ap_get( '/' );
anp_ap_assert( 'AP01 default homepage has no appearance <style>', false === strpos( $home, 'advercio-np-appearance-css' ) );
anp_ap_assert( 'AP01 default homepage has no custom CSS <style>', false === strpos( $home, 'advercio-np-custom-css' ) );
anp_ap_assert( 'AP01 default generated CSS is empty', '' === advercio_np_ap_generate_css( array() ) );
anp_ap_assert( 'AP01 v1.1.1 design tokens still printed', false !== strpos( $home, '--anp-navy:#142B45' ) );
anp_ap_assert( 'AP01 no admin assets on the front end', false === strpos( $home, 'customizer.css' ) && false === strpos( $home, 'customizer-controls.js' ) );

/* 02 Schema: 17 panels, every setting belongs to a panel/section. */
$panels = advercio_np_ap_panels();
anp_ap_assert( 'AP02 exactly 17 panels', 17 === count( $panels ), (string) count( $panels ) );
$titles = wp_list_pluck( $panels, 'title' );
foreach ( array( 'Colors', 'Typography', 'Header', 'Navigation', 'Breaking News', 'Homepage Layout', 'News Sections', 'News Cards', 'Images and Media', 'Sidebar', 'Buttons and Links', 'Footer', 'Mobile Design', 'Backgrounds and Decorations', 'Global Layout', 'Custom CSS', 'Presets and Backup' ) as $t ) {
	anp_ap_assert( "AP02 panel “$t”", in_array( $t, $titles, true ) );
}
$orphans = array();
foreach ( advercio_np_ap_schema() as $k => $d ) {
	if ( empty( $d['panel'] ) || empty( $d['label'] ) || empty( $d['type'] ) ) {
		$orphans[] = $k;
	}
}
anp_ap_assert( 'AP02 every setting has panel, label and type', ! $orphans, implode( ',', $orphans ) );

/* 03 Every setting produces valid, safe CSS for a valid value. */
$bad  = array();
$keys = advercio_np_ap_keys();
foreach ( $keys as $key => $k ) {
	$d = $k['def'];
	switch ( $d['type'] ) {
		case 'color':
			$v = '#3366AA';
			break;
		case 'size':
		case 'number':
			$v = (string) ( ( $d['min'] + $d['max'] ) / 2 );
			break;
		case 'select':
			$v = '';
			foreach ( array_keys( $d['choices'] ) as $choice ) {
				if ( '' !== $choice && ( ! empty( $d['css'][ $choice ] ) || empty( $d['css'] ) ) ) {
					$v = (string) $choice; // A choice that changes something.
				}
			}
			break;
		case 'url':
			$v = home_url( '/wp-content/uploads/test.jpg' );
			break;
		case 'font_file':
			$v = home_url( '/wp-content/uploads/test.woff2' );
			break;
		default:
			$v = 'x';
	}
	$clean = advercio_np_ap_sanitize( array( $key => $v ) );
	if ( ! isset( $clean[ $key ] ) ) {
		$bad[] = "$key(sanitize)";
		continue;
	}
	$css = advercio_np_ap_generate_css( $clean );
	$markup_only = ! empty( $d['markup'] ) && empty( $d['css'][ $clean[ $key ] ] ) && empty( $d['rules'] );
	if ( ( '' === $css && ! $markup_only && 'font_file' !== $d['type'] && ! in_array( $key, array( 'font_primary', 'font_secondary', 'font_hindi', 'font_english' ), true ) )
		|| false !== strpos( $css, '<' )
		|| substr_count( $css, '{' ) !== substr_count( $css, '}' ) ) {
		$bad[] = $key;
	}
}
anp_ap_assert( 'AP03 all ' . count( $keys ) . ' stored keys generate balanced, tag-free CSS', ! $bad, implode( ', ', array_slice( $bad, 0, 12 ) ) );
// Font choices (empty CSS by key alone is fine above) produce a stack.
anp_ap_assert( 'AP03 font choice sets --anp-font', false !== strpos( advercio_np_ap_generate_css( array( 'font_primary' => 'system' ) ), '--anp-font:system-ui' ) );

/* 04 Sanitisation rejects anything unsafe. */
$dirty = advercio_np_ap_sanitize(
	array(
		'unknown_key'      => '1',
		'color_nav_bg'     => 'red;}body{display:none',
		'color_link'       => '#abc',
		'body_size'        => '9999',
		'body_size_mobile' => '-5',
		'body_line'        => 'abc',
		'header_preset'    => 'evil',
		'bg_image'         => 'https://evil.example/x.jpg',
		'font_file'        => home_url( '/wp-content/uploads/evil.php' ),
		'nav_size'         => array( 1 ),
		'card_lines'       => '2,5',
	)
);
anp_ap_assert( 'AP04 unknown key dropped', ! isset( $dirty['unknown_key'] ) );
anp_ap_assert( 'AP04 CSS injection in colour rejected', ! isset( $dirty['color_nav_bg'] ) );
anp_ap_assert( 'AP04 short hex accepted', isset( $dirty['color_link'] ) && '#ABC' === $dirty['color_link'] );
anp_ap_assert( 'AP04 size clamped to max', '24' === $dirty['body_size'] );
anp_ap_assert( 'AP04 size clamped to min', '12' === $dirty['body_size_mobile'] );
anp_ap_assert( 'AP04 non-numeric number rejected', ! isset( $dirty['body_line'] ) );
anp_ap_assert( 'AP04 unknown choice rejected', ! isset( $dirty['header_preset'] ) );
anp_ap_assert( 'AP04 external image URL rejected', ! isset( $dirty['bg_image'] ) );
anp_ap_assert( 'AP04 non-font file rejected', ! isset( $dirty['font_file'] ) );
anp_ap_assert( 'AP04 array value rejected', ! isset( $dirty['nav_size'] ) );
anp_ap_assert( 'AP04 decimal comma accepted', isset( $dirty['card_lines'] ) && '2.5' === $dirty['card_lines'] );

/* 05 Devices are independent: desktop / tablet / phone media queries. */
$guard = advercio_np_ap_guard_css();
$css   = substr( advercio_np_ap_generate_css( array( 'body_size' => '18', 'body_size_tablet' => '17', 'body_size_mobile' => '15', 'color_mobile_page_bg' => '#FAFAFA', 'color_footer_bg' => '#222222' ) ), strlen( $guard ) );
anp_ap_assert( 'AP05 desktop value inside min-width:1024px', (bool) preg_match( '/@media \(min-width: 1024px\)\{[^@]*body\{font-size:18px\}/', $css ), $css );
anp_ap_assert( 'AP05 tablet value inside 768–1023px', (bool) preg_match( '/@media \(min-width: 768px\) and \(max-width: 1023px\)\{[^@]*body\{font-size:17px\}/', $css ) );
anp_ap_assert( 'AP05 phone value inside max-width:767px', (bool) preg_match( '/@media \(max-width: 767px\)\{[^@]*font-size:15px/', $css ) );
anp_ap_assert( 'AP05 mobile-only colour only in the phone query', (bool) preg_match( '/@media \(max-width: 767px\)\{[^@]*background-color:#FAFAFA/', $css ) && 1 === substr_count( $css, '#FAFAFA' ) );
anp_ap_assert( 'AP05 non-responsive setting applies everywhere', 0 === strpos( $css, '.anp-footer{background:#222222}' ) );
$only_mobile = substr( advercio_np_ap_generate_css( array( 'm_hide_ticker' => 'hide', 'body_size_mobile' => '15' ) ), strlen( $guard ) );
anp_ap_assert( 'AP05 overflow protection added to customised designs', 0 === strpos( advercio_np_ap_generate_css( array( 'nav_size' => '20' ) ), $guard ) );
anp_ap_assert( 'AP05 phone settings never leave the phone query', 0 === strpos( $only_mobile, '@media (max-width: 767px)' ) && 1 === substr_count( $only_mobile, '@media' ) );

/* 06 Rendered output, cache and invalidation. */
$home = anp_ap_set( array( 'color_nav_bg' => '#0A3D62', 'section_title_size' => '24' ) );
$st   = anp_ap_style( $home );
anp_ap_assert( 'AP06 appearance <style> printed', false !== strpos( $st, '.anp-primary-nav, .anp-catbar{background:#0A3D62}' ), substr( $st, 0, 200 ) );
anp_ap_assert( 'AP06 printed after the theme stylesheet', strpos( $home, 'advercio-np-appearance-css' ) > strpos( $home, 'assets/css/main.css' ) );
wp_cache_delete( 'alloptions', 'options' );
wp_cache_delete( ADVERCIO_NP_APPEARANCE_CACHE, 'options' );
$cache = get_option( ADVERCIO_NP_APPEARANCE_CACHE );
anp_ap_assert( 'AP06 generated CSS cached', is_array( $cache ) && $cache['css'] === $st );
$home = anp_ap_set( array( 'color_nav_bg' => '#550000' ) );
anp_ap_assert( 'AP06 cache invalidated on change', false !== strpos( anp_ap_style( $home ), '#550000' ) && false === strpos( anp_ap_style( $home ), '#0A3D62' ) );
anp_ap_assert( 'AP06 settings option untouched by appearance saves', get_option( ADVERCIO_NP_OPTION ) === $orig_settings );
$home = anp_ap_set( array() );
anp_ap_assert( 'AP06 clearing all values removes the <style>', false === strpos( $home, 'advercio-np-appearance-css' ) );

/* 07 Custom CSS: stored separately, never markup or script. */
update_option( ADVERCIO_NP_CUSTOM_CSS_OPTION, advercio_np_sanitize_custom_css( '.anp-x{color:red}</style><script>alert(1)</script><img src=x onerror=alert(2)>' ) );
$home = anp_ap_get( '/' );
$cc   = anp_ap_style( $home, 'advercio-np-custom-css' );
anp_ap_assert( 'AP07 custom CSS printed', false !== strpos( $cc, '.anp-x{color:red}' ) );
anp_ap_assert( 'AP07 markup and script removed', false === stripos( $home, 'alert(1)' ) && false === stripos( $home, 'onerror' ) && false === strpos( $cc, '<' ) );
anp_ap_assert( 'AP07 expression() / javascript: neutralised', false === stripos( advercio_np_sanitize_custom_css( 'a{width:expression(alert(1));background:url(javascript:alert(1))}' ), 'expression(' ) );
anp_ap_assert( 'AP07 unbalanced braces reported', (bool) advercio_np_custom_css_problems( 'a{color:red' ) );
anp_ap_assert( 'AP07 custom CSS separate from appearance option', ! isset( get_option( ADVERCIO_NP_APPEARANCE_OPTION, array() )['custom_css'] ) );
delete_option( ADVERCIO_NP_CUSTOM_CSS_OPTION );

/* 08 Markup settings. */
$home = anp_ap_set( array( 'card_author' => 'show', 'media_lazy' => 'off', 'header_scroll' => 'hide', 'mobile_menu_icon' => 'menu-text', 'video_icon' => 'none', 'video_layout' => 'below' ) );
anp_ap_assert( 'AP08 author name on cards', false !== strpos( $home, 'anp-meta__author' ) );
anp_ap_assert( 'AP08 lazy loading off for images', ! preg_match( '/<img[^>]*loading="lazy"/', $home ) );
anp_ap_assert( 'AP08 hide-on-scroll body class', (bool) preg_match( '/<body[^>]*anp-hide-on-scroll/', $home ) );
anp_ap_assert( 'AP08 mobile menu text', false !== strpos( $home, 'anp-masthead__menu-text' ) );
$video = substr( $home, strpos( $home, 'anp-block--video' ), 1500 );
anp_ap_assert( 'AP08 video heading icon removed', false === strpos( substr( $video, 0, strpos( $video, '</h2>' ) ), 'anp-section-head__icon' ) );
anp_ap_assert( 'AP08 video title below the video', false !== strpos( substr( $home, strpos( $home, 'anp-block--video' ), 4000 ), 'anp-card__body' ) );
$home = anp_ap_set( array() );
anp_ap_assert( 'AP08 defaults: no author, lazy on, overlay title', false === strpos( $home, 'anp-meta__author' ) && false !== strpos( $home, 'loading="lazy"' ) && false !== strpos( substr( $home, strpos( $home, 'anp-block--video' ), 4000 ), 'anp-player__caption' ) );

/* 09 Per-section options from the Homepage Layout manager. */
$s     = advercio_np_settings( true );
$items = $s['sections']['items'];
$ci    = null;
foreach ( $items as $i => $row ) {
	if ( 'category' === $row['type'] && ! empty( $row['enabled'] ) ) {
		$ci = $i;
		break;
	}
}
$items[ $ci ] = array_merge(
	$items[ $ci ],
	array( 'subtitle' => 'ANP-SUBTITLE-TEST', 'show_on' => 'desktop', 'bg_color' => '#FFF5EC', 'spacing_top' => 20, 'heading_style' => 'accent', 'image_position' => 'right' )
);
$s['sections']['items'] = $items;
update_option( ADVERCIO_NP_OPTION, advercio_np_sanitize_settings( $s ) );
advercio_np_settings( true );
$stored = advercio_np_get_setting( 'sections.items' )[ $ci ];
anp_ap_assert( 'AP09 section options saved by the existing sanitiser', 'ANP-SUBTITLE-TEST' === $stored['subtitle'] && 'desktop' === $stored['show_on'] && 20 === $stored['spacing_top'] && '#fff5ec' === strtolower( $stored['bg_color'] ) );
$home = anp_ap_get( '/' );
anp_ap_assert( 'AP09 subtitle printed under the heading', false !== strpos( $home, '<p class="anp-section-head__subtitle">ANP-SUBTITLE-TEST</p>' ) );
anp_ap_assert( 'AP09 desktop-only class on the section', (bool) preg_match( '/class="anp-hs-' . $ci . ' anp-only-desktop /', $home ) );
$st = anp_ap_style( $home );
anp_ap_assert( 'AP09 section background / spacing / heading CSS', false !== stripos( $st, '.anp-hs-' . $ci . '{margin-top:20px;background:#fff5ec}' ) && false !== strpos( $st, '.anp-hs-' . $ci . ' .anp-section-head{border-bottom:0' ), substr( $st, 0, 300 ) );
anp_ap_assert( 'AP09 thumbnail position for this section only', false !== strpos( $st, '.anp-hs-' . $ci . ' .anp-card--row > .anp-card__media{order:2}' ) );
// Disabling an earlier section keeps the class bound to the same section.
$s2                                = $s;
$s2['sections']['items'][0]['enabled'] = false;
update_option( ADVERCIO_NP_OPTION, advercio_np_sanitize_settings( $s2 ) );
anp_ap_assert( 'AP09 stable section key when an earlier section is disabled', false !== strpos( anp_ap_get( '/' ), 'anp-hs-' . $ci . ' anp-only-desktop' ) );
update_option( ADVERCIO_NP_OPTION, $orig_settings );
advercio_np_settings( true );
$home = anp_ap_get( '/' );
anp_ap_assert( 'AP09 v1.1.1 section data (without new fields) renders as before', false === strpos( $home, 'anp-section-head__subtitle' ) && false === strpos( $home, 'anp-only-' ) && false === strpos( $home, 'advercio-np-appearance-css' ) );

/* 10 Warnings: never change the value. */
$w = advercio_np_ap_warnings( array( 'color_nav_text' => '#1A2F48', 'body_size_mobile' => '12', 'nav_size' => '11' ) );
$m = implode( ' | ', wp_list_pluck( $w, 'message' ) );
anp_ap_assert( 'AP10 low contrast warned', false !== strpos( $m, 'contrast' ) );
anp_ap_assert( 'AP10 tiny text warned', false !== strpos( $m, '12px' ) );
anp_ap_assert( 'AP10 contrast maths (black/white = 21)', abs( advercio_np_ap_contrast( '#000', '#FFFFFF' ) - 21 ) < 0.01 );
anp_ap_assert( 'AP10 original colours give no warning', ! advercio_np_ap_warnings( array() ) );
anp_ap_assert( 'AP10 warned value is still saved', '11' === advercio_np_ap_sanitize( array( 'nav_size' => '11' ) )['nav_size'] );

/* 11 Import validation. */
$imp = advercio_np_ap_validate_import(
	array(
		'generator'  => 'advercio-news-portal-theme',
		'appearance' => array( 'color_nav_bg' => '#123456', 'evil' => '<script>', 'bg_image' => 'javascript:alert(1)', 'body_size' => '<b>17</b>', 'card_preset' => 'minimal' ),
		'design'     => array( 'navy' => '#112233', 'not_a_field' => 'x' ),
		'custom_css' => 'a{color:red}<script>x</script>',
		'options'    => array( 'siteurl' => 'https://evil.example' ),
	)
);
anp_ap_assert( 'AP11 valid values kept', '#123456' === $imp['appearance']['color_nav_bg'] && 'minimal' === $imp['appearance']['card_preset'] );
anp_ap_assert( 'AP11 unknown / invalid values rejected and counted', 5 === $imp['rejected'] && ! isset( $imp['appearance']['evil'] ) && ! isset( $imp['appearance']['bg_image'] ) && ! isset( $imp['appearance']['body_size'] ), (string) $imp['rejected'] );
anp_ap_assert( 'AP11 script removed from imported CSS', false === strpos( $imp['custom_css'], 'script' ) );
anp_ap_assert( 'AP11 non-Advercio file rejected', is_wp_error( advercio_np_ap_validate_import( array( 'generator' => 'other', 'appearance' => array() ) ) ) && is_wp_error( advercio_np_ap_validate_import( 'x' ) ) );
$siteurl = get_option( 'siteurl' );
advercio_np_ap_apply( $imp, true );
anp_ap_assert( 'AP11 import never touches unrelated WordPress options', get_option( 'siteurl' ) === $siteurl );
anp_ap_assert( 'AP11 import applied', '#123456' === advercio_np_appearance_values( true )['color_nav_bg'] && '#112233' === advercio_np_get_setting( 'design.navy' ) );
update_option( ADVERCIO_NP_OPTION, $orig_settings );
advercio_np_settings( true );

/* 12 Backups and presets. */
delete_option( ADVERCIO_NP_AP_BACKUPS );
for ( $i = 1; $i <= 12; $i++ ) {
	advercio_np_ap_save( array( 'nav_height' => (string) ( 30 + $i ) ), true );
	advercio_np_ap_backup_create( 'B' . $i );
}
$b = advercio_np_ap_backups();
anp_ap_assert( 'AP12 at most 10 backups kept (newest first)', 10 === count( $b ) && 'B12' === $b[0]['label'] );
anp_ap_assert( 'AP12 backups not autoloaded', 'no' === $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( "SELECT autoload FROM {$GLOBALS['wpdb']->options} WHERE option_name = %s", ADVERCIO_NP_AP_BACKUPS ) ) || 'off' === $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( "SELECT autoload FROM {$GLOBALS['wpdb']->options} WHERE option_name = %s", ADVERCIO_NP_AP_BACKUPS ) ) );
advercio_np_ap_apply( advercio_np_ap_validate_import( $b[5]['data'] ), true );
anp_ap_assert( 'AP12 restore brings back the earlier values', '37' === advercio_np_appearance_values( true )['nav_height'] );
anp_ap_assert( 'AP12 automatic backup skipped when nothing is customised', ( static function () {
	advercio_np_ap_save( array(), true );
	delete_option( ADVERCIO_NP_CUSTOM_CSS_OPTION );
	return '' === advercio_np_ap_backup_create( 'auto', true );
} )() );
$snap = advercio_np_ap_snapshot();
anp_ap_assert( 'AP12 export holds no tokens or unrelated settings', ! array_diff( array_keys( $snap ), array( 'generator', 'type', 'version', 'created', 'appearance', 'design', 'custom_css' ) ) && false === strpos( wp_json_encode( $snap ), 'access_token' ) );

/* 13 Component presets change only their own settings. */
$presets = advercio_np_ap_presets();
foreach ( array( 'header' => 3, 'nav' => 4, 'cards' => 4, 'headings' => 4, 'buttons' => 3 ) as $g => $n ) {
	anp_ap_assert( "AP13 $g presets ($n)", isset( $presets[ $g ] ) && $n === count( $presets[ $g ]['choices'] ) );
}
$allowed = array(
	'header'   => '/^(header_|logo_)/',
	'nav'      => '/^nav_/',
	'cards'    => '/^card_/',
	'headings' => '/^heading_/',
	'buttons'  => '/^button_/',
);
$stray = array();
foreach ( $presets as $g => $p ) {
	foreach ( $p['choices'] as $c ) {
		foreach ( array_keys( $c['values'] ) as $k ) {
			if ( ! preg_match( $allowed[ $g ], $k ) || ! isset( $keys[ $k ] ) ) {
				$stray[] = "$g:$k";
			}
		}
	}
}
anp_ap_assert( 'AP13 presets touch only their component’s known settings', ! $stray, implode( ',', $stray ) );
anp_ap_assert( 'AP13 “Original” presets restore the default (empty) values', '' === implode( '', $presets['header']['choices']['original']['values'] ) && '' === implode( '', $presets['cards']['choices']['original']['values'] ) );

/* 14 YouTube frame and Facebook images stay complete with other ratios. */
$css = advercio_np_ap_generate_css( array( 'video_ratio' => '4/3' ) );
anp_ap_assert( 'AP14 non-16:9 player shows the YouTube frame complete', false !== strpos( $css, '.anp-player > .anp-img--yt-frame{object-fit:contain}' ) );
$css = advercio_np_ap_generate_css( array( 'media_fit' => 'contain' ) );
anp_ap_assert( 'AP14 editorial “contain” never touches the YouTube frame', false !== strpos( $css, ':not(.anp-img--yt-frame)' ) );

// Restore.
foreach ( array( ADVERCIO_NP_APPEARANCE_OPTION => $orig_ap, ADVERCIO_NP_CUSTOM_CSS_OPTION => $orig_css, ADVERCIO_NP_AP_BACKUPS => $orig_backups, ADVERCIO_NP_AP_PRESETS => $orig_presets ) as $opt => $val ) {
	if ( null === $val ) {
		delete_option( $opt );
	} else {
		update_option( $opt, $val );
	}
}
update_option( ADVERCIO_NP_OPTION, $orig_settings );
advercio_np_ap_flush_css();

WP_CLI::line( implode( "\n", $anp_report ) );
WP_CLI::line( sprintf( "\n%d passed, %d failed", $anp_pass, $anp_fail ) );
if ( $anp_fail ) {
	WP_CLI::halt( 1 );
}
