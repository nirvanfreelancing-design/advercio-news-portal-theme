<?php
/**
 * Plugin Name: ANP test — offline YouTube oEmbed and thumbnails
 * Description: Staging only. Answers oEmbed for YouTube URLs whose ID starts
 * with "TEST" with the markup YouTube returns, without a network request, and
 * points their thumbnails to the local marker image. Never install on a
 * production site.
 */

add_filter(
	'pre_oembed_result',
	static function ( $result, $url ) {
		if ( preg_match( '#youtube\.com/watch\?v=(TEST[\w-]*)#', $url, $m ) ) {
			return '<iframe title="[TEST] साइडबार वीडियो — संस्कृत सप्ताह कार्यक्रम" width="500" height="281" src="https://www.youtube.com/embed/' . $m[1] . '?feature=oembed" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>';
		}
		return $result;
	},
	10,
	2
);

add_filter(
	'advercio_np_youtube_thumbnail',
	static function ( $src, $id ) {
		return 0 === strpos( $id, 'TEST' ) ? get_theme_root_uri() . '/advercio-news-portal-theme/tests/fixtures/social/media/yt-hqdefault.jpg' : $src;
	},
	10,
	2
);
