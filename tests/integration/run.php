<?php
/**
 * WordPress integration tests against a running staging site.
 *
 * Usage (site must be seeded with tests/seed/seed.php and served):
 *   ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/run.php
 *
 * Each test mutates real WordPress data through core APIs, fetches the public
 * page over HTTP and asserts on the rendered HTML. Changes are reverted.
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

/** Fetch a URL (no cache) and return body; records HTTP code. */
function anp_get( $path, &$code = null ) {
	global $anp_base;
	$url = ( 0 === strpos( $path, 'http' ) ? $path : $anp_base . $path );
	$url = add_query_arg( 'anp_nocache', wp_rand(), $url );
	$ctx = stream_context_create( array( 'http' => array( 'ignore_errors' => true, 'timeout' => 30 ) ) );
	$body = file_get_contents( $url, false, $ctx ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$code = 0;
	if ( isset( $http_response_header[0] ) && preg_match( '/\s(\d{3})\s/', $http_response_header[0], $m ) ) {
		$code = (int) $m[1];
	}
	return (string) $body;
}

function anp_assert( $name, $cond, $detail = '' ) {
	global $anp_pass, $anp_fail, $anp_report;
	if ( $cond ) {
		++$anp_pass;
		$anp_report[] = "PASS  $name";
	} else {
		++$anp_fail;
		$anp_report[] = "FAIL  $name" . ( $detail ? " — $detail" : '' );
	}
}

/** Archive list markup only (excludes sidebar widgets such as Recent Posts). */
function anp_archive_list( $path ) {
	$html = anp_section( anp_get( $path ), 'anp-archive__list' );
	$end  = strpos( $html, 'anp-sidebar' );
	return false === $end ? $html : substr( $html, 0, $end );
}

/** Extract the inner HTML of the first element with a class. */
function anp_section( $html, $class ) {
	$pos = strpos( $html, $class );
	return false === $pos ? '' : substr( $html, $pos, 20000 );
}

function anp_settings_update( $mutator ) {
	$s = get_option( ADVERCIO_NP_OPTION );
	$s = $mutator( $s );
	update_option( ADVERCIO_NP_OPTION, $s );
}

wp_set_current_user( 1 );
$cat_rashtra = (int) get_category_by_slug( 'rashtra' )->term_id;
$original    = get_option( ADVERCIO_NP_OPTION );

// 1. Theme active.
anp_assert( '01 theme is active', 'advercio-news-portal-theme' === get_stylesheet() );

// 2. Homepage renders.
$home = anp_get( '/', $code );
anp_assert( '02 homepage 200', 200 === $code, "code $code" );
foreach ( array( 'anp-topbar', 'anp-masthead', 'anp-primary-nav', 'anp-ticker', 'anp-featured', 'anp-shortcuts', 'anp-home-grid', 'anp-video', 'anp-special', 'anp-gallery', 'anp-banner', 'anp-footer', 'anp-bottom-nav' ) as $c ) {
	anp_assert( "02 homepage has .$c", false !== strpos( $home, 'class="' . $c ) || false !== strpos( $home, ' ' . $c . '"' ) || false !== strpos( $home, $c . ' ' ), $c );
}

// 3. New post appears in its category section; 7. category change moves it.
$title = 'ANP-INTEG-NEW-' . wp_rand( 1000, 9999 );
$new   = wp_insert_post( array( 'post_title' => $title, 'post_status' => 'publish', 'post_category' => array( $cat_rashtra ), 'post_content' => '<p>x</p>' ) );
$home  = anp_get( '/' );
anp_assert( '03 new published post appears on homepage', false !== strpos( $home, $title ) );
anp_assert( '03 new post appears on its category archive', false !== strpos( anp_archive_list( '/category/rashtra/' ), $title ) );

// 6. Headline edit updates homepage.
$edited = $title . '-EDITED';
wp_update_post( array( 'ID' => $new, 'post_title' => $edited ) );
anp_assert( '06 headline edit reflected on homepage', false !== strpos( anp_get( '/' ), $edited ) );

// 7. Category change.
wp_set_post_categories( $new, array( (int) get_category_by_slug( 'samaj' )->term_id ) );
anp_assert( '07 category change: gone from old archive', false === strpos( anp_archive_list( '/category/rashtra/' ), $edited ) );
anp_assert( '07 category change: present in new archive', false !== strpos( anp_archive_list( '/category/samaj/' ), $edited ) );

// 8. Unpublished posts disappear.
wp_update_post( array( 'ID' => $new, 'post_status' => 'draft' ) );
$home = anp_get( '/' );
anp_assert( '08 unpublished post removed from homepage', false === strpos( $home, $edited ) );
anp_assert( '08 seeded draft/private/password posts never shown', false === strpos( $home, 'SHOULD-NOT-APPEAR' ) );
wp_delete_post( $new, true );

// 4. Featured selection updates slider (flag + priority 1).
$feat_title = 'ANP-INTEG-FEATURED-' . wp_rand( 1000, 9999 );
$feat       = wp_insert_post( array( 'post_title' => $feat_title, 'post_status' => 'publish', 'post_category' => array( $cat_rashtra ), 'post_date' => '2020-01-01 10:00:00' ) );
$img        = (int) get_post_thumbnail_id( get_posts( array( 'numberposts' => 1, 'meta_key' => '_thumbnail_id' ) )[0] );
set_post_thumbnail( $feat, $img );
update_post_meta( $feat, '_advercio_np_featured', '1' );
update_post_meta( $feat, '_advercio_np_featured_priority', 1 );
// Isolate: push every other flagged post below priority 1 (restored later).
$anp_prio = array();
foreach ( get_posts( array( 'numberposts' => -1, 'post_status' => 'any', 'meta_key' => '_advercio_np_featured', 'exclude' => array( $feat ) ) ) as $fp ) {
	$anp_prio[ $fp->ID ] = get_post_meta( $fp->ID, '_advercio_np_featured_priority', true );
	update_post_meta( $fp->ID, '_advercio_np_featured_priority', 50 );
}
$slider = anp_section( anp_get( '/' ), 'anp-slider__track' );
$first  = substr( $slider, 0, strpos( $slider, '</article>' ) );
anp_assert( '04 flagged priority-1 post is the first slide (even though old)', false !== strpos( $first, $feat_title ) );

// 5. Featured image change updates card.
$other_img = (int) get_post_thumbnail_id( get_posts( array( 'numberposts' => 1, 'offset' => 3, 'meta_key' => '_thumbnail_id' ) )[0] );
if ( $other_img === $img ) {
	$other_img = (int) get_post_thumbnail_id( get_posts( array( 'numberposts' => 1, 'offset' => 5, 'meta_key' => '_thumbnail_id' ) )[0] );
}
set_post_thumbnail( $feat, $other_img );
$slider = anp_section( anp_get( '/' ), 'anp-slider__track' );
$first  = substr( $slider, 0, strpos( $slider, '</article>' ) );
$file   = wp_basename( get_attached_file( $other_img ) );
anp_assert( '05 featured image change reflected in slide', false !== strpos( $first, pathinfo( $file, PATHINFO_FILENAME ) ), $file );

// Manual source keeps entered order.
anp_settings_update(
	static function ( $s ) use ( $feat ) {
		$ids                         = wp_list_pluck( get_posts( array( 'numberposts' => 2, 'offset' => 10 ) ), 'ID' );
		$s['featured']['source']     = 'manual';
		$s['featured']['manual_ids'] = array( $ids[1], $feat, $ids[0] );
		return $s;
	}
);
$s      = get_option( ADVERCIO_NP_OPTION );
$slider = anp_section( anp_get( '/' ), 'anp-slider__track' );
$p1     = strpos( $slider, esc_html( get_the_title( $s['featured']['manual_ids'][0] ) ) );
$p2     = strpos( $slider, $feat_title );
anp_assert( '04 manual featured source keeps entered order', false !== $p1 && false !== $p2 && $p1 < $p2 );
update_option( ADVERCIO_NP_OPTION, $original );
wp_delete_post( $feat, true );
foreach ( $anp_prio as $fid => $fprio ) {
	update_post_meta( $fid, '_advercio_np_featured_priority', $fprio );
}

// 10. Section ordering.
$home = anp_get( '/' );
anp_assert( '10 default order: video before gallery', strpos( $home, 'anp-video"' ) < strpos( $home, 'anp-gallery"' ) );
anp_settings_update(
	static function ( $s ) {
		$items = $s['sections']['items'];
		$video = array_values( array_filter( $items, static function ( $r ) { return 'video' === $r['type']; } ) );
		$rest  = array_values( array_filter( $items, static function ( $r ) { return 'video' !== $r['type']; } ) );
		$s['sections']['items'] = array_merge( $rest, $video );
		return $s;
	}
);
$home = anp_get( '/' );
anp_assert( '10 reordering moves video after gallery', strpos( $home, 'anp-video"' ) > strpos( $home, 'anp-gallery"' ) );
anp_settings_update(
	static function ( $s ) {
		foreach ( $s['sections']['items'] as &$r ) {
			if ( 'gallery' === $r['type'] ) {
				$r['enabled'] = false;
			}
		}
		return $s;
	}
);
anp_assert( '10 disabling a section removes it', false === strpos( anp_get( '/' ), 'anp-gallery"' ) );
update_option( ADVERCIO_NP_OPTION, $original );

// 11. Empty categories.
$home = anp_get( '/', $code );
anp_assert( '11 empty category block shows empty state', false !== strpos( $home, 'anp-empty' ) );
anp_get( '/category/khali/', $code );
anp_assert( '11 empty category archive returns 200', 200 === $code, "code $code" );
anp_assert( '11 empty category archive shows no-content state', false !== strpos( anp_get( '/category/khali/' ), 'anp-none' ) );

// 9. Video content.
$video = anp_section( anp_get( '/' ), 'anp-video' );
anp_assert( '09 video section has inline play buttons', false !== strpos( $video, 'data-anp-play' ) );
anp_assert( '09 video embed template uses youtube-nocookie', false !== strpos( $video, 'youtube-nocookie.com/embed/' ) );
anp_assert( '09 video duration shown', (bool) preg_match( '/anp-player__duration">\d+:\d{2}/', $video ) );
anp_settings_update(
	static function ( $s ) {
		$s['media']['video_play'] = 'post';
		return $s;
	}
);
$video = anp_section( anp_get( '/' ), 'anp-video' );
anp_assert( '09 "open article" mode: play control is a real link', (bool) preg_match( '/<a class="anp-player__play" href="http/', $video ) );
update_option( ADVERCIO_NP_OPTION, $original );

// 12. Mobile navigation markup.
$home = anp_get( '/' );
anp_assert( '12 bottom nav has 5 items', 5 === substr_count( anp_section( $home, 'anp-bottom-nav__list' ), 'anp-bottom-nav__link' ) );
anp_assert( '12 bottom nav marks Home active on homepage', (bool) preg_match( '/anp-bottom-nav__link is-active"[^>]*aria-current="page"/', $home ) );
anp_assert( '12 horizontal category bar present', false !== strpos( $home, 'anp-catbar__menu' ) );
anp_assert( '12 drawer present and hidden by default', false !== strpos( $home, 'id="anp-drawer" hidden' ) );

// 13. Article template.
$post   = get_posts( array( 'numberposts' => 1, 'category' => $cat_rashtra, 'meta_key' => '_thumbnail_id' ) )[0];
$single = anp_get( wp_make_link_relative( get_permalink( $post ) ), $code );
anp_assert( '13 single article 200', 200 === $code );
foreach ( array( 'anp-breadcrumbs', 'anp-article__title', 'anp-byline', 'anp-article__figure', 'anp-share', 'anp-related', 'anp-post-nav', 'anp-author-box', 'anp-tags' ) as $c ) {
	anp_assert( "13 single has .$c", false !== strpos( $single, $c ) );
}
anp_assert( '13 exactly one <h1> on article', 1 === substr_count( $single, '<h1' ) );

// 15. Advertisement placements.
anp_assert( '15 article-middle ad injected once', 1 === substr_count( $single, 'anp-ad--article-middle' ) );
anp_assert( '15 disabled ad slots render nothing', false === strpos( $single, 'anp-ad--article-top' ) );
anp_settings_update(
	static function ( $s ) {
		$s['ads']['article_top'] = array( 'enabled' => true, 'device' => 'mobile', 'label' => true, 'code' => '<p>TOP-AD-MARK</p>' );
		$s['ads']['home_between'] = array( 'enabled' => true, 'device' => 'all', 'label' => false, 'code' => '<p>BETWEEN-AD</p>' );
		$s['sections']['items'][] = array_merge( $s['sections']['items'][0], array( 'type' => 'ad', 'enabled' => true ) );
		$s['sections']['items'][] = array_merge( $s['sections']['items'][0], array( 'type' => 'ad', 'enabled' => true ) );
		return $s;
	}
);
$single = anp_get( wp_make_link_relative( get_permalink( $post ) ) );
anp_assert( '15 enabled article-top ad renders', false !== strpos( $single, 'TOP-AD-MARK' ) );
anp_assert( '15 device class applied', false !== strpos( $single, 'anp-ad--device-mobile' ) );
anp_assert( '15 same slot never duplicated on a page', 1 === substr_count( anp_get( '/' ), 'BETWEEN-AD' ) );
update_option( ADVERCIO_NP_OPTION, $original );

// 14. Archives and other templates.
foreach ( array( '/category/rashtra/', '/tag/anp-test-fixture/', '/author/admin/', '/2026/', '/page/2/', '/about/', '/?s=' . rawurlencode( 'अयोध्या' ) ) as $p ) {
	anp_get( $p, $code );
	anp_assert( "14 $p returns 200", 200 === $code, "code $code" );
}
anp_get( '/definitely-missing-page-xyz/', $code );
anp_assert( '14 404 template returns 404', 404 === $code );
anp_assert( '14 search with no results shows empty state', false !== strpos( anp_get( '/?s=zzqqxxnothing' ), 'anp-none' ) );
anp_assert( '14 archive paginates', false !== strpos( anp_get( '/tag/anp-test-fixture/' ), 'anp-pagination' ) );

// 16. Cache invalidation (cache on, edit must show immediately).
anp_assert( '16 caching enabled in settings', (int) advercio_np_get_setting( 'general.cache_minutes' ) > 0 );
$v0 = advercio_np_cache_version();
$ct = 'ANP-CACHE-' . wp_rand( 1000, 9999 );
anp_get( '/' ); // Warm cache.
$cid = wp_insert_post( array( 'post_title' => $ct, 'post_status' => 'publish', 'post_category' => array( $cat_rashtra ) ) );
anp_assert( '16 publishing bumps cache version', (int) get_option( 'advercio_np_cache_version' ) > $v0 );
anp_assert( '16 new post visible despite warm cache', false !== strpos( anp_get( '/' ), $ct ) );
wp_trash_post( $cid );
anp_assert( '16 trashed post gone despite warm cache', false === strpos( anp_get( '/' ), $ct ) );
wp_delete_post( $cid, true );

// Ticker shows only real published posts.
$ticker = anp_section( anp_get( '/' ), 'anp-ticker__list' );
$ticker = substr( $ticker, 0, strpos( $ticker, '</ul>' ) );
anp_assert( '04 ticker renders flagged headlines', substr_count( $ticker, 'anp-ticker__item' ) >= 1 );
anp_assert( '04 ticker excludes password-protected flagged post', false === strpos( $ticker, 'PASSWORD' ) );

// View counts: shown only when a provider returns a number.
anp_assert( '06.6 view counts shown with a provider (staging filter)', false !== strpos( anp_get( '/' ), 'anp-views' ) );
anp_settings_update(
	static function ( $s ) {
		$s['general']['view_provider'] = 'none';
		return $s;
	}
);
anp_assert( '06.6 no view counts without a provider', false === strpos( anp_get( '/' ), 'anp-views' ) );
update_option( ADVERCIO_NP_OPTION, $original );

// Reference layout (design-references/): wordmark, menu icons, grid, campaign box.
$home = anp_get( '/' );
anp_assert( 'REF text wordmark shown when no logo image', false !== strpos( $home, 'anp-wordmark__primary">VSK<' ) && false !== strpos( $home, 'anp-wordmark__secondary">Awadh<' ) );
anp_assert( 'REF home menu item rendered as icon box', (bool) preg_match( '/anp-menu-home[^"]*"[^>]*><a[^>]*><svg[^>]*anp-icon--home-solid/', $home ) );
anp_assert( 'REF menu CSS class adds icon (anp-icon-video-solid)', false !== strpos( anp_section( $home, 'anp-primary-nav' ), 'anp-icon--video-solid' ) );
anp_assert( 'REF four quarter-width category blocks', 4 <= substr_count( $home, 'anp-col--quarter' ) );
anp_assert( 'REF video / special / banner share the grid row', false !== strpos( $home, 'anp-col--wide-third' ) && false !== strpos( $home, 'anp-col--narrow-third' ) && false !== strpos( $home, 'anp-banner anp-banner--text anp-col--narrow-third' ) );
anp_assert( 'REF column dividers after the first block of a row', 4 <= substr_count( $home, 'anp-has-divider' ) );
anp_assert( 'REF lead-bullets layout renders bullet cards', false !== strpos( $home, 'anp-card--bullet' ) );
anp_assert( 'REF banner tagline from settings', false !== strpos( $home, 'anp-banner__tagline">सेवा | संगठन | संस्कार<' ) );
anp_assert( 'REF topbar shows editor-entered Panchang text only', false !== strpos( anp_section( $home, 'anp-topbar' ), '[TEST] पंचांग पाठ' ) );
anp_settings_update(
	static function ( $s ) {
		$s['general']['panchang_text'] = '';
		$s['banner']['enabled']        = 0;
		return $s;
	}
);
$home = anp_get( '/' );
anp_assert( 'REF empty Panchang setting renders no Panchang element', false === strpos( $home, 'anp-topbar__panchang' ) );
anp_assert( 'REF disabled banner leaves no banner markup', false === strpos( $home, 'class="anp-banner' ) );
update_option( ADVERCIO_NP_OPTION, $original );
set_theme_mod( 'custom_logo', (int) get_option( 'anp_test_banner_image' ) );
$home = anp_get( '/' );
anp_assert( 'REF image logo replaces the wordmark', false !== strpos( substr( anp_section( $home, 'anp-brand__logo' ), 0, 600 ), '<img' ) && false === strpos( anp_section( $home, 'anp-masthead' ), 'anp-wordmark__primary' ) );
remove_theme_mod( 'custom_logo' );

// Settings sanitisation (security).
wp_set_current_user( 0 );
$clean = advercio_np_sanitize_settings( array( 'ads' => array( 'header' => array( 'enabled' => 1, 'code' => '<script>alert(1)</script><b>ok</b>' ) ), 'design' => array( 'navy' => 'red;}body{x' ), 'ticker' => array( 'count' => 9999, 'source' => 'evil' ) ) );
anp_assert( 'SEC script stripped for user without unfiltered_html', false === strpos( $clean['ads']['header']['code'], '<script' ) );
anp_assert( 'SEC invalid colour falls back to default', '#142B45' === $clean['design']['navy'] );
anp_assert( 'SEC number clamped to max', 30 === $clean['ticker']['count'] );
anp_assert( 'SEC unknown select value rejected', 'latest' === $clean['ticker']['source'] );
wp_set_current_user( 1 );

update_option( ADVERCIO_NP_OPTION, $original );

// Hindi translation file (languages/hi_IN.mo).
$anp_mo = new MO();
anp_assert( 'I18N hi_IN.mo loads', $anp_mo->import_from_file( get_template_directory() . '/languages/hi_IN.mo' ) );
anp_assert( 'I18N admin string translated', 'सेटिंग सहेजें' === $anp_mo->translate( 'Save settings' ) );
anp_assert( 'I18N plural translated', '5 व्यूज़' === sprintf( $anp_mo->translate_plural( '%s view', '%s views', 5 ), 5 ) );
anp_assert( 'I18N context string translated', 'केसरिया' === $anp_mo->translate( 'Saffron', 'Color name' ) );
anp_assert( 'I18N brand name left untranslated', 'Advercio News Portal Theme — Powered by Advercio' === $anp_mo->translate( 'Advercio News Portal Theme — Powered by Advercio' ) );

WP_CLI::line( implode( "\n", $anp_report ) );
WP_CLI::line( sprintf( "\n%d passed, %d failed", $anp_pass, $anp_fail ) );
if ( $anp_fail ) {
	WP_CLI::halt( 1 );
}
