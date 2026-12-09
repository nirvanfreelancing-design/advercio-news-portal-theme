<?php
/**
 * Integration tests for the v1.2.0 article sidebar.
 *
 * Usage (seeded staging site, served at ANP_BASE_URL; the offline YouTube
 * oEmbed stand-in tests/seed/mu-anp-test-oembed.php must be in mu-plugins):
 *   ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/sidebar.php
 *
 * Sets real widgets, fetches pages over HTTP and checks the rendered HTML.
 * Widgets, settings and appearance values are restored at the end.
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

/** Fetch a URL (following redirects) and return its body. */
function anp_sb_get( $url ) {
	global $anp_base;
	wp_cache_delete( 'alloptions', 'options' );
	$url = 0 === strpos( $url, 'http' ) ? $url : $anp_base . $url;
	$ctx = stream_context_create( array( 'http' => array( 'ignore_errors' => true, 'timeout' => 30 ) ) );
	return (string) file_get_contents( add_query_arg( 'anp_nocache', wp_rand(), $url ), false, $ctx ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/** Record an assertion. */
function anp_sb_assert( $name, $cond, $detail = '' ) {
	global $anp_pass, $anp_fail, $anp_report;
	if ( $cond ) {
		++$anp_pass;
		$anp_report[] = "PASS  $name";
	} else {
		++$anp_fail;
		$anp_report[] = "FAIL  $name" . ( $detail ? " — $detail" : '' );
	}
}

/** The sidebar <aside> of a page ('' when absent). */
function anp_sb_aside( $html ) {
	// The sidebar ad slot is an <aside> too: the sidebar's own one is followed by the layout's </div>.
	return preg_match( '#<aside class="anp-sidebar".*?</aside>\s*</div>#s', $html, $m ) ? $m[0] : '';
}

/**
 * Put widgets in the sidebar.
 *
 * @param array $ids     Widget IDs in order.
 * @param array $options Widget options to set.
 * @param array $footer  Widget IDs for footer-1.
 */
function anp_sb_widgets( $ids, $options = array(), $footer = array() ) {
	foreach ( $options as $name => $value ) {
		update_option( $name, $value + array( '_multiwidget' => 1 ) );
	}
	$sb              = get_option( 'sidebars_widgets' );
	$sb['sidebar-1'] = $ids;
	$sb['footer-1']  = $footer;
	update_option( 'sidebars_widgets', $sb );
}

/** Set appearance values (replace). */
function anp_sb_ap( $values ) {
	update_option( ADVERCIO_NP_APPEARANCE_OPTION, advercio_np_ap_sanitize( $values ) );
	advercio_np_appearance_values( true );
}

/** Change News Portal settings by path. */
function anp_sb_setting( $changes ) {
	$s = get_option( ADVERCIO_NP_OPTION, array() );
	foreach ( $changes as $path => $value ) {
		list( $group, $key ) = explode( '.', $path, 2 );
		$s[ $group ][ $key ] = $value;
	}
	update_option( ADVERCIO_NP_OPTION, $s );
}

wp_set_current_user( 1 );
$orig = array();
foreach ( array( 'sidebars_widgets', 'widget_block', 'widget_nav_menu', 'widget_advercio_np_video', 'widget_advercio_np_posts', 'widget_advercio_np_social', 'widget_search', ADVERCIO_NP_APPEARANCE_OPTION, ADVERCIO_NP_OPTION, 'advercio_np_social_settings', 'advercio_np_social_state_youtube' ) as $name ) {
	$orig[ $name ] = get_option( $name, null );
}
anp_sb_ap( array() );
anp_sb_setting( array( 'ads.sidebar' => array( 'enabled' => false, 'device' => 'all', 'label' => true, 'code' => '' ) ) );
delete_option( 'advercio_np_social_state_youtube' );

// An article with a category that has other articles.
$post = null;
foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 20 ) ) as $candidate ) {
	$term = advercio_np_primary_category( $candidate );
	if ( $term && $term->count > 2 ) {
		$post = $candidate;
		break;
	}
}
if ( ! $post ) {
	WP_CLI::error( 'No suitable article: run tests/seed/seed.php first.' );
}
$url     = get_permalink( $post );
$yt      = 'https://www.youtube.com/watch?v=TESTsidebar';
$mu_ok   = file_exists( WPMU_PLUGIN_DIR . '/mu-anp-test-oembed.php' );
$blocks  = array(
	2 => array( 'content' => '<!-- wp:search {"label":"खोजें","buttonText":"खोजें"} /-->' ),
	3 => array( 'content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2 class="wp-block-heading">वीडियो</h2><!-- /wp:heading --><!-- wp:embed {"url":"' . $yt . '","type":"video","providerNameSlug":"youtube","responsive":true} --><figure class="wp-block-embed is-type-video is-provider-youtube wp-block-embed-youtube"><div class="wp-block-embed__wrapper">' . "\n" . $yt . "\n" . '</div></figure><!-- /wp:embed --></div><!-- /wp:group -->' ),
	4 => array( 'content' => '<!-- wp:search {"label":"Find","placeholder":"Own placeholder"} /-->' ),
);
$menu_id = wp_create_nav_menu( 'ANP sidebar test ' . wp_rand() );
wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => 'होम', 'menu-item-url' => home_url( '/' ), 'menu-item-status' => 'publish' ) );
wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => 'संपर्क', 'menu-item-url' => home_url( '/contact-test/' ), 'menu-item-status' => 'publish' ) );

/* 01 Empty sidebar: no aside, no stylesheet. */
anp_sb_widgets( array() );
$html = anp_sb_get( $url );
anp_sb_assert( 'SB01 no widgets → no sidebar', '' === anp_sb_aside( $html ) );
anp_sb_assert( 'SB01 no widgets → sidebar.css not loaded', false === strpos( $html, 'sidebar.css' ) );

/* 02 Reported layout: search, YouTube embed, important links. */
anp_sb_widgets( array( 'block-2', 'block-3', 'nav_menu-2' ), array( 'widget_block' => $blocks, 'widget_nav_menu' => array( 2 => array( 'title' => 'महत्वपूर्ण लिंक', 'nav_menu' => $menu_id ) ) ) );
$html  = anp_sb_get( $url );
$aside = anp_sb_aside( $html );
anp_sb_assert( 'SB02 sidebar printed', '' !== $aside );
anp_sb_assert( 'SB02 sidebar.css loaded once', 1 === substr_count( $html, '/assets/css/sidebar.css' ) );
anp_sb_assert( 'SB02 search is a real WordPress search form', (bool) preg_match( '#<form role="search" method="get" action="' . preg_quote( home_url( '/' ), '#' ) . '"[^>]*wp-block-search#', $aside ) && false !== strpos( $aside, 'name="s"' ) );
anp_sb_assert( 'SB02 Hindi placeholder added when none is set', false !== strpos( $aside, 'placeholder="समाचार खोजें…"' ) );
anp_sb_assert( 'SB02 search label kept as the heading', false !== strpos( $aside, '>खोजें</label>' ) );
anp_sb_assert( 'SB02 nav menu links are the configured URLs', false !== strpos( $aside, 'href="' . home_url( '/' ) . '"' ) && false !== strpos( $aside, 'href="' . home_url( '/contact-test/' ) . '"' ) );
anp_sb_assert( 'SB02 offline oEmbed stand-in installed', $mu_ok, 'copy tests/seed/mu-anp-test-oembed.php to mu-plugins' );
anp_sb_assert( 'SB02 YouTube embed shown as a video card', false !== strpos( $aside, 'anp-card--youtube' ) && false !== strpos( $aside, 'data-anp-player' ) );
anp_sb_assert( 'SB02 card plays the same video, only from the template', (bool) preg_match( '#<template data-anp-embed>\s*<iframe src="https://www\.youtube-nocookie\.com/embed/TESTsidebar#', $aside ) && 1 === substr_count( $aside, '<iframe' ) );
anp_sb_assert( 'SB02 video title comes from YouTube (oEmbed)', false !== strpos( $aside, 'साइडबार वीडियो — संस्कृत सप्ताह कार्यक्रम</a>' ) || false !== strpos( $aside, 'साइडबार वीडियो — संस्कृत सप्ताह कार्यक्रम<span' ) );
anp_sb_assert( 'SB02 no invented date for an embed', false === strpos( substr( $aside, strpos( $aside, 'anp-card--youtube' ) ), 'anp-meta__date' ) );

/* 03 An administrator's placeholder is kept. */
anp_sb_widgets( array( 'block-4' ) );
$aside = anp_sb_aside( anp_sb_get( $url ) );
anp_sb_assert( 'SB03 own placeholder kept', false !== strpos( $aside, 'placeholder="Own placeholder"' ) && false === strpos( $aside, 'समाचार खोजें' ) );

/* 04 Footer widgets are not changed. */
anp_sb_widgets( array( 'nav_menu-2' ), array(), array( 'block-2', 'block-3' ) );
$html   = anp_sb_get( $url );
$footer = substr( $html, (int) strpos( $html, '<footer' ) );
anp_sb_assert( 'SB04 footer search keeps WordPress output', false !== strpos( $footer, 'wp-block-search__input' ) && false === strpos( $footer, 'समाचार खोजें…' ) );
anp_sb_assert( 'SB04 footer YouTube embed stays an embed', false === strpos( $footer, 'anp-card--youtube' ) );

/* 05 Classic design and the standard-player option. */
anp_sb_widgets( array( 'block-2', 'block-3' ) );
anp_sb_ap( array( 'sidebar_style' => 'classic' ) );
$html  = anp_sb_get( $url );
$aside = anp_sb_aside( $html );
anp_sb_assert( 'SB05 classic: no sidebar.css', false === strpos( $html, 'sidebar.css' ) );
anp_sb_assert( 'SB05 classic: search untouched', false !== strpos( $aside, 'placeholder=""' ) );
anp_sb_assert( 'SB05 classic: YouTube embed untouched', false === strpos( $aside, 'anp-card--youtube' ) && false !== strpos( $aside, '<iframe' ) );
anp_sb_ap( array( 'sidebar_youtube' => 'player' ) );
$aside = anp_sb_aside( anp_sb_get( $url ) );
anp_sb_assert( 'SB05 standard player option keeps the embed', false === strpos( $aside, 'anp-card--youtube' ) && false !== strpos( $aside, '<iframe' ) );
anp_sb_ap( array() );

/* 06 Video widget. */
$vw = new Advercio_NP_Widget_Video();
$saved = $vw->update( array( 'title' => '<b>V</b>', 'source' => 'evil', 'url' => 'javascript:alert(1)', 'show_date' => '1' ), array() );
anp_sb_assert( 'SB06 update(): unknown source → auto, bad URL dropped, title sanitised', 'auto' === $saved['source'] && '' === $saved['url'] && 'V' === $saved['title'] );
$saved = $vw->update( array( 'source' => 'url', 'url' => $yt ), array() );
anp_sb_assert( 'SB06 update(): YouTube URL kept', $yt === $saved['url'] );
anp_sb_widgets( array( 'advercio_np_video-2' ), array( 'widget_advercio_np_video' => array( 2 => array( 'title' => 'URL वीडियो', 'source' => 'url', 'url' => $yt, 'video_title' => '', 'show_date' => 1, 'more' => 0 ) ) ) );
$aside = anp_sb_aside( anp_sb_get( $url ) );
anp_sb_assert( 'SB06 URL source → video card with YouTube’s title', false !== strpos( $aside, 'anp-card--youtube' ) && false !== strpos( $aside, 'साइडबार वीडियो' ) );
anp_sb_widgets( array( 'advercio_np_video-2' ), array( 'widget_advercio_np_video' => array( 2 => array( 'title' => 'X', 'source' => 'url', 'url' => '', 'video_title' => '', 'show_date' => 1, 'more' => 0 ) ) ) );
anp_sb_assert( 'SB06 no video → no widget at all', '' === anp_sb_aside( anp_sb_get( $url ) ) || false === strpos( anp_sb_aside( anp_sb_get( $url ) ), 'advercio_np_video-2' ) );
$video_posts = advercio_np_media_posts( 'video' );
anp_sb_widgets( array( 'advercio_np_video-2' ), array( 'widget_advercio_np_video' => array( 2 => array( 'title' => 'पोस्ट', 'source' => 'post', 'url' => '', 'video_title' => '', 'show_date' => 1, 'more' => 1 ) ) ) );
$aside = anp_sb_aside( anp_sb_get( $url ) );
if ( $video_posts ) {
	anp_sb_assert( 'SB06 post source → newest video post', false !== strpos( $aside, get_permalink( $video_posts[0] ) ) && false !== strpos( $aside, 'anp-card--video' ) );
	anp_sb_assert( 'SB06 “all videos” link', false !== strpos( $aside, 'anp-widget__more' ) );
} else {
	anp_sb_assert( 'SB06 post source without video posts → nothing', false === strpos( $aside, 'anp-card--video' ) );
}

/* 06b Two Video widgets never show the same video; “shuffle” offers the rest (v1.2.1). */
$anp_vw = static function ( $order ) {
	return array( 'title' => 'V', 'source' => 'post', 'url' => '', 'video_title' => '', 'show_date' => 1, 'more' => 0, 'order' => $order );
};
$anp_keys = static function ( $aside, $hidden ) {
	preg_match_all( '#data-anp-video-key="([^"]+)"(' . ( $hidden ? ' hidden' : '(?! hidden)' ) . ')#', $aside, $m );
	return $m[1];
};
if ( count( $video_posts ) >= 3 ) {
	anp_sb_widgets( array( 'advercio_np_video-2', 'advercio_np_video-3' ), array( 'widget_advercio_np_video' => array( 2 => $anp_vw( 'newest' ), 3 => $anp_vw( 'newest' ) ) ) );
	$shown = $anp_keys( anp_sb_aside( anp_sb_get( $url ) ), false );
	anp_sb_assert( 'SB06 two “newest” widgets show the newest and the next video', array( 'post:' . $video_posts[0]->ID, 'post:' . $video_posts[1]->ID ) === $shown, implode( ',', $shown ) );

	anp_sb_widgets( array( 'advercio_np_video-2', 'advercio_np_video-3' ), array( 'widget_advercio_np_video' => array( 2 => $anp_vw( 'newest' ), 3 => $anp_vw( 'shuffle' ) ) ) );
	$aside  = anp_sb_aside( anp_sb_get( $url ) );
	$shown  = $anp_keys( $aside, false );
	$hidden = $anp_keys( $aside, true );
	anp_sb_assert( 'SB06 shuffle widget offers the other recent videos', 1 === substr_count( $aside, 'data-anp-shuffle' ) && count( $hidden ) >= 1 && ! in_array( 'post:' . $video_posts[0]->ID, array_merge( array_slice( $shown, 1 ), $hidden ), true ), implode( ',', $shown ) . ' / ' . implode( ',', $hidden ) );
	anp_sb_assert( 'SB06 shuffle offers at most 6 videos', count( $shown ) + count( $hidden ) <= 7 );
}
$saved = ( new Advercio_NP_Widget_Video() )->update( array( 'order' => 'random<script>' ), array() );
anp_sb_assert( 'SB06 update(): unknown order → newest', 'newest' === $saved['order'] );

/* 07 News list widget. */
$pw    = new Advercio_NP_Widget_Posts();
$saved = $pw->update( array( 'source' => 'x', 'count' => 99, 'category' => 999999 ), array() );
anp_sb_assert( 'SB07 update(): source/count/category validated', 'latest' === $saved['source'] && 10 === $saved['count'] && 0 === $saved['category'] );
$list = array( 2 => array( 'title' => 'ताज़ा', 'source' => 'latest', 'category' => 0, 'count' => 4, 'thumbs' => 1, 'show_date' => 1, 'numbered' => 0 ) );
$list[3] = array( 'source' => 'related', 'count' => 3 ) + $list[2];
$list[4] = array( 'source' => 'popular', 'count' => 3 ) + $list[2];
anp_sb_widgets( array( 'advercio_np_posts-2', 'advercio_np_posts-3', 'advercio_np_posts-4' ), array( 'widget_advercio_np_posts' => $list ) );
anp_sb_setting( array( 'general.view_provider' => 'none' ) );
$aside = anp_sb_aside( anp_sb_get( $url ) );
anp_sb_assert( 'SB07 latest: 4 items, never the article being read', 4 === substr_count( substr( $aside, strpos( $aside, 'advercio_np_posts-2' ), strpos( $aside, 'advercio_np_posts-3' ) - strpos( $aside, 'advercio_np_posts-2' ) ), 'anp-sb-post"' ) && false === strpos( $aside, 'href="' . $url . '"' ) );
preg_match( '#id="advercio_np_posts-3".*?</ol>#s', $aside, $rel );
$rel_ok = ! empty( $rel[0] ) && preg_match_all( '#anp-sb-post__title"><a href="([^"]+)"#', $rel[0], $links ) && $links[1];
if ( $rel_ok ) {
	foreach ( $links[1] as $l ) {
		$rp = get_post( url_to_postid( $l ) );
		$rel_ok = $rel_ok && $rp && in_array( (int) $term->term_id, wp_get_post_categories( $rp->ID ), true );
	}
}
anp_sb_assert( 'SB07 related: same category on an article', (bool) $rel_ok );
anp_sb_assert( 'SB07 popular without a view counter → hidden', false === strpos( $aside, 'advercio_np_posts-4' ) );
$cat_html = anp_sb_get( get_category_link( $term ) );
anp_sb_assert( 'SB07 related is hidden on archives', false === strpos( anp_sb_aside( $cat_html ), 'advercio_np_posts-3' ) && false !== strpos( anp_sb_aside( $cat_html ), 'advercio_np_posts-2' ) );
anp_sb_assert( 'SB07 popular ids come only from a real source', array() === advercio_np_popular_post_ids( 3 ) );
add_filter( 'advercio_np_popular_post_ids', static function () { return array( 3, 2, 1 ); } );
anp_sb_assert( 'SB07 popular ids from the filter, in order', array( 3, 2, 1 ) === advercio_np_popular_post_ids( 3 ) );

/* 08 Social widget. */
anp_sb_widgets( array( 'advercio_np_social-2' ), array( 'widget_advercio_np_social' => array( 2 => array( 'title' => 'जुड़ें', 'text' => '' ) ) ) );
foreach ( array( 'youtube', 'facebook', 'x', 'instagram', 'whatsapp', 'telegram', 'linkedin', 'koo' ) as $n ) {
	anp_sb_setting( array( 'social.' . $n => '' ) );
}
anp_sb_assert( 'SB08 no profiles → no widget', false === strpos( anp_sb_get( $url ), 'advercio_np_social-2' ) );
anp_sb_setting( array( 'social.youtube' => 'https://www.youtube.com/@test' ) );
$aside = anp_sb_aside( anp_sb_get( $url ) );
anp_sb_assert( 'SB08 configured profile linked', false !== strpos( $aside, 'anp-social--sidebar' ) && false !== strpos( $aside, 'href="https://www.youtube.com/@test"' ) );

/* 09 “Show on” field for classic widgets. */
$instance = apply_filters( 'widget_update_callback', array( 'title' => 'x' ), array( 'anp_show_on' => 'mobile' ), array(), $pw );
anp_sb_assert( 'SB09 show-on saved', 'mobile' === $instance['anp_show_on'] );
$instance = apply_filters( 'widget_update_callback', array( 'title' => 'x' ), array( 'anp_show_on' => 'evil' ), array(), $pw );
anp_sb_assert( 'SB09 unknown show-on rejected', '' === $instance['anp_show_on'] );
anp_sb_widgets( array( 'nav_menu-2' ), array( 'widget_nav_menu' => array( 2 => array( 'title' => 'लिंक', 'nav_menu' => $menu_id, 'anp_show_on' => 'desktop' ) ) ) );
anp_sb_assert( 'SB09 wrapper gets the visibility class', (bool) preg_match( '#<section id="nav_menu-2" class="anp-only-desktop anp-widget#', anp_sb_get( $url ) ) );

/* 10 Sidebar ad slot and Customizer CSS. */
anp_sb_setting( array( 'ads.sidebar' => array( 'enabled' => true, 'device' => 'all', 'label' => true, 'code' => '<a href="/"><img src="/x.jpg" alt="ad" width="300" height="250"></a>' ) ) );
$aside = anp_sb_aside( anp_sb_get( $url ) );
anp_sb_assert( 'SB10 sidebar ad rendered inside the sidebar', false !== strpos( $aside, 'anp-ad--sidebar' ) );
$css = advercio_np_ap_generate_css( array( 'widget_accent' => '#A51D16', 'widget_spacing' => '28', 'widget_title_style' => 'boxed', 'sidebar_small' => 'hide-mobile' ) );
anp_sb_assert( 'SB10 accent and spacing set sidebar variables', false !== strpos( $css, '--anp-sb-accent:#A51D16' ) && false !== strpos( $css, '--anp-sb-gap:28px' ) );
anp_sb_assert( 'SB10 boxed heading style targets block headings too', false !== strpos( $css, '.anp-sidebar .wp-block-search__label{' ) || false !== strpos( $css, '.anp-sidebar .wp-block-search__label,' ) || false !== strpos( $css, 'wp-block-search__label' ) );
anp_sb_assert( 'SB10 hide on phones is limited to phones', (bool) preg_match( '#@media \(max-width: ?767px\)\{[^@]*\.anp-sidebar\{display:none !important\}#', $css ) );

/* 11 Search goes to WordPress search results. */
$res = anp_sb_get( add_query_arg( 's', rawurlencode( $post->post_title ), home_url( '/' ) ) );
anp_sb_assert( 'SB11 search results page lists the article', false !== strpos( $res, $url ) );

// Restore.
foreach ( $orig as $name => $value ) {
	if ( null === $value ) {
		delete_option( $name );
	} else {
		update_option( $name, $value );
	}
}
wp_delete_nav_menu( $menu_id );
advercio_np_appearance_values( true );
advercio_np_ap_flush_css();

WP_CLI::line( implode( "\n", $anp_report ) );
WP_CLI::line( sprintf( "\n%d passed, %d failed", $anp_pass, $anp_fail ) );
if ( $anp_fail ) {
	WP_CLI::halt( 1 );
}
