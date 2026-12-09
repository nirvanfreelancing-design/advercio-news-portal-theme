<?php
/**
 * Staging only: switch on both social feeds and fill them from the recorded
 * fixtures (no live request), so browser and visual tests can run with the
 * v1.1.0 cards on the homepage. Undo with:  wp eval-file tests/seed/seed-social.php off
 *
 * @package Advercio_News_Portal_Theme
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

$anp_args = isset( $args ) ? (array) $args : array();
if ( in_array( 'off', $anp_args, true ) ) {
	delete_option( ADVERCIO_NP_SOCIAL_OPTION );
	delete_option( ADVERCIO_NP_SOCIAL_SECRETS );
	delete_option( 'advercio_np_social_log' );
	foreach ( advercio_np_social_sources() as $anp_s ) {
		delete_option( 'advercio_np_social_state_' . $anp_s );
	}
	wp_unschedule_hook( ADVERCIO_NP_SOCIAL_HOOK );
	WP_CLI::success( 'Social feeds switched off and cleared.' );
	return;
}

$anp_fx = dirname( __DIR__ ) . '/fixtures/social/';
add_filter(
	'pre_http_request',
	static function ( $pre, $r, $url ) use ( $anp_fx ) {
		$file = false !== strpos( $url, 'feeds/videos.xml' ) ? 'youtube-feed-new.xml' : ( false !== strpos( $url, '/feed?' ) ? 'facebook-feed.json' : '' );
		if ( '' === $file ) {
			return $pre;
		}
		return array(
			'headers'  => array( 'content-type' => 'x' ),
			'body'     => file_get_contents( $anp_fx . $file ), // phpcs:ignore WordPress.WP.AlternativeFunctions
			'response' => array( 'code' => 200, 'message' => 'OK' ),
			'cookies'  => array(),
			'filename' => null,
		);
	},
	10,
	3
);

update_option(
	ADVERCIO_NP_SOCIAL_OPTION,
	array(
		'youtube'  => array( 'enabled' => 1, 'channel_url' => 'https://www.youtube.com/channel/UCtestCHANNEL0000000000a', 'channel_id' => '', 'exclude_shorts' => 1, 'interval' => 60, 'max_age_days' => 0 ),
		'facebook' => array( 'enabled' => 1, 'page_url' => 'https://www.facebook.com/102938475610293', 'page_id' => '102938475610293', 'api_version' => 'v24.0', 'interval' => 60, 'max_age_days' => 0 ),
	)
);
advercio_np_social_set_secret( 'fb_token', 'EAATESTSEEDTOKEN0000000000000000' );
foreach ( advercio_np_social_sources() as $anp_s ) {
	$anp_r = advercio_np_social_sync( $anp_s, 'manual' );
	if ( is_wp_error( $anp_r ) ) {
		WP_CLI::error( $anp_s . ': ' . $anp_r->get_error_message() );
	}
	// Keep WP-Cron from replacing the fixtures with a live (blocked) request.
	wp_unschedule_hook( ADVERCIO_NP_SOCIAL_HOOK );
	wp_schedule_event( time() + DAY_IN_SECONDS, 'advercio_np_60min', ADVERCIO_NP_SOCIAL_HOOK, array( $anp_s, 'cron' ) );
}
foreach ( advercio_np_social_sources() as $anp_s ) {
	if ( ! wp_next_scheduled( ADVERCIO_NP_SOCIAL_HOOK, array( $anp_s, 'cron' ) ) ) {
		wp_schedule_event( time() + DAY_IN_SECONDS, 'advercio_np_60min', ADVERCIO_NP_SOCIAL_HOOK, array( $anp_s, 'cron' ) );
	}
}
WP_CLI::success( 'Social feeds seeded from fixtures: ' . advercio_np_social_state( 'youtube' )['items'][0]['title'] . ' / ' . advercio_np_social_state( 'facebook' )['items'][0]['title'] );
