<?php
/**
 * Integration tests for the v1.1.0 social media feeds (YouTube RSS and
 * Facebook Graph API).
 *
 * Usage (seeded staging site, served at ANP_BASE_URL):
 *   ANP_BASE_URL=http://localhost:8890 wp eval-file tests/integration/social.php
 *
 * YouTube and Facebook are simulated at the WordPress HTTP layer
 * (pre_http_request) with the recorded responses in tests/fixtures/social/,
 * so every case — expired token, malformed XML, API outage — is repeatable.
 * The homepage is fetched over real HTTP from the web server, which reads
 * what the synchronisation stored. No live request to YouTube or Facebook
 * is made by this file.
 *
 * @package Advercio_News_Portal_Theme
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

// Admin-only module and the admin template helpers it uses.
require_once ABSPATH . 'wp-admin/includes/template.php';
require_once ABSPATH . 'wp-admin/includes/misc.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once get_template_directory() . '/inc/social-admin.php';
advercio_np_social_register_setting();

global $anp_base, $anp_pass, $anp_fail, $anp_report, $anp_mock, $anp_http_log;
$anp_base     = rtrim( getenv( 'ANP_BASE_URL' ) ? getenv( 'ANP_BASE_URL' ) : home_url(), '/' );
$anp_pass     = 0;
$anp_fail     = 0;
$anp_report   = array();
$anp_mock     = array();
$anp_http_log = array();

define( 'ANP_FX', dirname( __DIR__ ) . '/fixtures/social/' );
const ANP_TEST_TOKEN  = 'EAATESTSECRETTOKEN0123456789abcdef';
const ANP_TEST_SECRET = '0123456789abcdef0123456789abcdef';
const ANP_PAGE_ID     = '102938475610293';
const ANP_CHANNEL_ID  = 'UCtestCHANNEL0000000000a';

function anp_get( $path, &$code = null ) {
	global $anp_base;
	$url  = add_query_arg( 'anp_nocache', wp_rand(), 0 === strpos( $path, 'http' ) ? $path : $anp_base . $path );
	$ctx  = stream_context_create( array( 'http' => array( 'ignore_errors' => true, 'timeout' => 30 ) ) );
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

/** Section markup by class (up to the next homepage section). */
function anp_block( $html, $class ) {
	if ( ! preg_match( '/<(section|div)[^>]*class="[^"]*\b' . preg_quote( $class, '/' ) . '\b[^"]*"/', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		return '';
	}
	$start = $m[0][1];
	$end   = strpos( $html, '</section>', $start );
	return substr( $html, $start, false === $end ? 4000 : $end - $start );
}

/** Register a mocked response for URLs containing $needle. */
function anp_mock( $needle, $response ) {
	global $anp_mock;
	$anp_mock[ $needle ] = $response;
}

function anp_fixture( $file, $code = 200, $type = 'application/atom+xml; charset=UTF-8' ) {
	return array( 'code' => $code, 'body' => file_get_contents( ANP_FX . $file ), 'type' => $type ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

add_filter(
	'pre_http_request',
	static function ( $pre, $args, $url ) {
		global $anp_mock, $anp_http_log;
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		if ( ! in_array( $host, array( 'www.youtube.com', 'graph.facebook.com' ), true ) ) {
			return $pre;
		}
		$anp_http_log[] = $url;
		foreach ( $anp_mock as $needle => $response ) {
			if ( false !== strpos( $url, $needle ) ) {
				if ( is_wp_error( $response ) ) {
					return $response;
				}
				return array(
					'headers'  => array( 'content-type' => $response['type'] ),
					'body'     => $response['body'],
					'response' => array( 'code' => $response['code'], 'message' => '' ),
					'cookies'  => array(),
					'filename' => null,
				);
			}
		}
		return new WP_Error( 'http_request_failed', 'No mock for ' . $url );
	},
	10,
	3
);

/** Settings writer (bypasses the admin form; triggers rescheduling). */
function anp_social_set( $source, $values ) {
	$all            = advercio_np_social_settings();
	$all[ $source ] = array_merge( $all[ $source ], $values );
	update_option( ADVERCIO_NP_SOCIAL_OPTION, $all );
	anp_quiet_cron();
}

/**
 * Keep WP-Cron from running a real (unmocked) sync in the web server while
 * the tests run: drop the "initial" event and move the recurring one an
 * hour ahead.
 */
function anp_quiet_cron() {
	foreach ( advercio_np_social_sources() as $s ) {
		wp_clear_scheduled_hook( ADVERCIO_NP_SOCIAL_HOOK, array( $s, 'initial' ) );
		wp_clear_scheduled_hook( ADVERCIO_NP_SOCIAL_HOOK, array( $s, 'retry' ) );
		$next = wp_next_scheduled( ADVERCIO_NP_SOCIAL_HOOK, array( $s, 'cron' ) );
		if ( $next ) {
			$schedule = wp_get_schedule( ADVERCIO_NP_SOCIAL_HOOK, array( $s, 'cron' ) );
			wp_clear_scheduled_hook( ADVERCIO_NP_SOCIAL_HOOK, array( $s, 'cron' ) );
			wp_schedule_event( time() + HOUR_IN_SECONDS, $schedule, ADVERCIO_NP_SOCIAL_HOOK, array( $s, 'cron' ) );
		}
	}
}

function anp_reset_social() {
	delete_option( ADVERCIO_NP_SOCIAL_OPTION );
	delete_option( ADVERCIO_NP_SOCIAL_SECRETS );
	delete_option( 'advercio_np_social_log' );
	foreach ( advercio_np_social_sources() as $s ) {
		delete_option( 'advercio_np_social_state_' . $s );
		delete_option( 'advercio_np_social_lock_' . $s );
	}
	wp_unschedule_hook( ADVERCIO_NP_SOCIAL_HOOK );
}

// -------------------------------------------------------------------------
// Baseline: v1.0.0 behaviour with the feature off.
// -------------------------------------------------------------------------
anp_reset_social();
$home0    = anp_get( '/' );
$video0   = anp_block( $home0, 'anp-video' );
$special0 = anp_block( $home0, 'anp-special' );
anp_assert( 'REG baseline: video section renders WordPress posts', '' !== $video0 && false === strpos( $video0, 'data-anp-source' ) );
anp_assert( 'REG baseline: special section renders WordPress posts', '' !== $special0 && false === strpos( $special0, 'data-anp-source' ) );
anp_assert( 'REG no social request on page view while off', 0 === count( $GLOBALS['anp_http_log'] ) );

// -------------------------------------------------------------------------
// YouTube: channel URL parsing and channel ID resolution.
// -------------------------------------------------------------------------
$cases = array(
	'https://www.youtube.com/channel/' . ANP_CHANNEL_ID       => 'channel_id',
	'https://youtube.com/channel/' . ANP_CHANNEL_ID . '/videos' => 'channel_id',
	'https://www.youtube.com/@VSKAwadh'                        => 'handle',
	'@VSKAwadh'                                                => 'handle',
	'https://m.youtube.com/@VSKAwadh/videos'                   => 'handle',
	'https://www.youtube.com/user/vskawadh'                    => 'user',
	'https://www.youtube.com/c/VSKAwadh'                       => 'custom',
	'www.youtube.com/VSKAwadh'                                 => 'custom',
	'https://www.youtube.com/watch?v=TESTvid0001'              => 'invalid',
	'https://www.youtube.com/channel/not-an-id'                => 'invalid',
	'https://example.com/@VSKAwadh'                            => 'invalid',
	'https://www.youtube.com.evil.example/@x'                  => 'invalid',
	'javascript:alert(1)'                                      => 'invalid',
	''                                                         => 'invalid',
);
$bad = array();
foreach ( $cases as $url => $type ) {
	$got = advercio_np_youtube_parse_channel_url( $url )['type'];
	if ( $got !== $type ) {
		$bad[] = "$url → $got (expected $type)";
	}
}
anp_assert( 'YT channel URL formats classified (14 cases)', ! $bad, implode( '; ', $bad ) );

$GLOBALS['anp_http_log'] = array();
anp_assert( 'YT /channel/UC… URL resolves without a request', ANP_CHANNEL_ID === advercio_np_youtube_resolve_channel_id( 'https://www.youtube.com/channel/' . ANP_CHANNEL_ID ) && ! $GLOBALS['anp_http_log'] );

anp_mock( 'youtube.com/@VSKAwadh', anp_fixture( 'youtube-channel-page.html', 200, 'text/html' ) );
anp_assert( 'YT @handle resolved from the channel page canonical link', ANP_CHANNEL_ID === advercio_np_youtube_resolve_channel_id( 'https://www.youtube.com/@VSKAwadh' ) );

anp_mock( 'youtube.com/@NoSuchChannel', array( 'code' => 404, 'body' => 'Not found', 'type' => 'text/html' ) );
$r = advercio_np_youtube_resolve_channel_id( 'https://www.youtube.com/@NoSuchChannel' );
anp_assert( 'YT unresolvable handle asks for the Channel ID', is_wp_error( $r ) && 'resolve_failed' === $r->get_error_code() && false !== strpos( $r->get_error_message(), 'Channel ID' ) );

$r = advercio_np_youtube_resolve_channel_id( 'https://example.com/whatever' );
anp_assert( 'YT invalid channel URL rejected', is_wp_error( $r ) && 'invalid_channel' === $r->get_error_code() );
anp_assert( 'YT feed URL generated', 'https://www.youtube.com/feeds/videos.xml?channel_id=' . ANP_CHANNEL_ID === advercio_np_youtube_feed_url( ANP_CHANNEL_ID ) );

// -------------------------------------------------------------------------
// YouTube: valid feed.
// -------------------------------------------------------------------------
anp_mock( 'feeds/videos.xml', anp_fixture( 'youtube-feed.xml' ) );
anp_social_set( 'youtube', array( 'enabled' => 1, 'channel_url' => 'https://www.youtube.com/@VSKAwadh', 'channel_id' => '' ) );
anp_assert( 'CRON enabling YouTube schedules the hourly sync', 'advercio_np_60min' === wp_get_schedule( ADVERCIO_NP_SOCIAL_HOOK, array( 'youtube', 'cron' ) ) );

$GLOBALS['anp_http_log'] = array();
$r     = advercio_np_social_sync( 'youtube', 'manual' );
$state = advercio_np_social_state( 'youtube' );
$ids   = wp_list_pluck( $state['items'], 'id' );
$item  = $state['items'][ (int) array_search( 'TESTvid0001', $ids, true ) ];
anp_assert( 'YT sync succeeds', true === $r && 'ok' === $state['status'], is_wp_error( $r ) ? $r->get_error_message() : '' );
anp_assert( 'YT entries sorted newest first by publication date (feed order is mixed)', array( 'TESTshort01', 'TESTvid0001', 'TESTvid0002' ) === $ids, implode( ',', $ids ) );
anp_assert( 'YT fields extracted (url, date, channel, thumbnail)', 'https://www.youtube.com/watch?v=TESTvid0001' === $item['url'] && strtotime( '2026-12-01T10:30:00+00:00' ) === $item['published'] && '[TEST] VSK Awadh Channel' === $item['channel_title'] && 'https://i1.ytimg.com/vi/TESTvid0001/hqdefault.jpg' === $item['thumbnail'] );
anp_assert( 'YT scheduled premiere and invalid IDs excluded', ! in_array( 'TESTfutur01', $ids, true ) && 3 === count( $ids ), implode( ',', $ids ) );
anp_assert( 'YT Shorts included by default', in_array( 'TESTshort01', $ids, true ) );
anp_assert( 'YT channel ID resolved once and cached', ANP_CHANNEL_ID === ( $state['meta']['resolved_id'] ?? '' ) && ANP_CHANNEL_ID === ( $state['meta']['channel_id'] ?? '' ) );
anp_assert( 'YT description markup stripped', false === strpos( wp_json_encode( $state['items'] ), '<b>' ) );
$GLOBALS['anp_http_log'] = array();
advercio_np_social_sync( 'youtube', 'manual' );
anp_assert( 'YT second sync does not re-resolve the handle', 1 === count( $GLOBALS['anp_http_log'] ) && false !== strpos( $GLOBALS['anp_http_log'][0], 'feeds/videos.xml' ) );

// The Short (2026-12-03) is newer than TESTvid0001; with Shorts excluded the regular video leads.
anp_assert( 'YT with Shorts included the newest entry is the Short', 'TESTshort01' === advercio_np_social_state( 'youtube' )['items'][0]['id'] );
anp_social_set( 'youtube', array( 'exclude_shorts' => 1 ) );
advercio_np_social_sync( 'youtube', 'manual' );
anp_assert( 'YT “Skip Shorts” excludes /shorts/ entries', 'TESTvid0001' === advercio_np_social_state( 'youtube' )['items'][0]['id'] && ! in_array( 'TESTshort01', wp_list_pluck( advercio_np_social_state( 'youtube' )['items'], 'id' ), true ) );

// Homepage integration.
$home  = anp_get( '/' );
$video = anp_block( $home, 'anp-video' );
anp_assert( 'YT newest video shown in the existing Video section', false !== strpos( $video, 'data-anp-source="youtube"' ) && false !== strpos( $video, '[TEST] नवीनतम वीडियो — newest upload' ) );
anp_assert( 'YT card keeps the v1.0.0 video card classes', false !== strpos( $video, 'anp-card anp-card--video' ) && false !== strpos( $video, 'anp-card--video-overlay' ) && false !== strpos( $video, 'anp-player__caption' ) );
anp_assert( 'YT inline player uses youtube-nocookie', false !== strpos( $video, 'youtube-nocookie.com/embed/TESTvid0001' ) );
anp_assert( 'YT no duplicate Video section', 1 === substr_count( $home, 'anp-block--video' ) + substr_count( $home, 'anp-band--video' ) );
anp_assert( 'YT Special section unchanged while Facebook is off', anp_block( $home, 'anp-special' ) === $special0 );

// Full-width video band: lead from YouTube, list from posts.
$orig_settings = get_option( ADVERCIO_NP_OPTION );
$s             = $orig_settings;
foreach ( $s['sections']['items'] as $i => $row ) {
	if ( 'video' === $row['type'] ) {
		$s['sections']['items'][ $i ]['width'] = 'full';
	}
}
update_option( ADVERCIO_NP_OPTION, $s );
advercio_np_flush_cache();
$band = anp_block( anp_get( '/' ), 'anp-band--video' );
update_option( ADVERCIO_NP_OPTION, $orig_settings );
advercio_np_flush_cache();
anp_assert( 'YT full-width layout: YouTube lead + WordPress list', false !== strpos( $band, 'anp-card--youtube anp-card--video-lead' ) && substr_count( $band, 'class="anp-card anp-card--video' ) === (int) advercio_np_get_setting( 'media.video_count' ) );

// New upload appears after the next sync.
anp_mock( 'feeds/videos.xml', anp_fixture( 'youtube-feed-new.xml' ) );
$updated = array();
add_action(
	'advercio_np_social_updated',
	static function ( $src, $it ) use ( &$updated ) {
		$updated[] = $src . ':' . $it['id'];
	},
	10,
	2
);
advercio_np_social_sync( 'youtube', 'cron' );
anp_assert( 'YT new upload appears after synchronisation', false !== strpos( anp_block( anp_get( '/' ), 'anp-video' ), '[TEST] नया अपलोड — new upload after sync' ) );
anp_assert( 'YT advercio_np_social_updated fired for the new video', in_array( 'youtube:TESTvid0003', $updated, true ) );

// Failures keep the previous result.
anp_mock( 'feeds/videos.xml', anp_fixture( 'youtube-malformed.xml' ) );
$r     = advercio_np_social_sync( 'youtube', 'cron' );
$state = advercio_np_social_state( 'youtube' );
anp_assert( 'YT malformed XML reported as error', is_wp_error( $r ) && 'malformed' === $r->get_error_code() && 'error' === $state['status'] );
anp_assert( 'YT malformed XML keeps the previous video', 'TESTvid0003' === $state['items'][0]['id'] && false !== strpos( anp_block( anp_get( '/' ), 'anp-video' ), '[TEST] नया अपलोड — new upload after sync' ) );
anp_assert( 'YT failure schedules a retry with back-off', (bool) wp_next_scheduled( ADVERCIO_NP_SOCIAL_HOOK, array( 'youtube', 'retry' ) ) );

anp_mock( 'feeds/videos.xml', anp_fixture( 'youtube-xxe.xml' ) );
$r = advercio_np_social_sync( 'youtube', 'cron' );
anp_assert( 'YT XML with DOCTYPE/ENTITY (XXE) rejected', is_wp_error( $r ) && 'malformed' === $r->get_error_code() && false === strpos( wp_json_encode( advercio_np_social_state( 'youtube' ) ), 'root:' ) );

anp_mock( 'feeds/videos.xml', anp_fixture( 'youtube-html-not-feed.xml', 200, 'text/html' ) );
$r = advercio_np_social_sync( 'youtube', 'cron' );
anp_assert( 'YT HTML page instead of a feed rejected with a clear message', is_wp_error( $r ) && 'malformed' === $r->get_error_code() && false !== strpos( $r->get_error_message(), 'web page instead of the channel feed' ) );

anp_mock( 'feeds/videos.xml', array( 'code' => 404, 'body' => '', 'type' => 'text/html' ) );
$r = advercio_np_social_sync( 'youtube', 'cron' );
anp_assert( 'YT unknown channel (feed 404) reported clearly', is_wp_error( $r ) && 'invalid_channel' === $r->get_error_code() );

$GLOBALS['anp_http_log'] = array();
anp_mock( 'feeds/videos.xml', new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out' ) );
$r = advercio_np_social_sync( 'youtube', 'cron' );
anp_assert( 'YT network failure retried once within the sync', 2 === count( $GLOBALS['anp_http_log'] ) && is_wp_error( $r ) && 'http_error' === $r->get_error_code() );
anp_mock( 'feeds/videos.xml', array( 'code' => 503, 'body' => '', 'type' => 'text/html' ) );
$GLOBALS['anp_http_log'] = array();
$r = advercio_np_social_sync( 'youtube', 'cron' );
anp_assert( 'YT HTTP 503 retried once, then reported', 2 === count( $GLOBALS['anp_http_log'] ) && is_wp_error( $r ) && 'http_status' === $r->get_error_code() );
$state = advercio_np_social_state( 'youtube' );
anp_assert( 'YT consecutive failures counted, cached video kept', $state['failures'] >= 5 && 'TESTvid0003' === $state['items'][0]['id'] );

// Explicit Channel ID wins over the URL.
anp_mock( 'feeds/videos.xml', anp_fixture( 'youtube-feed.xml' ) );
anp_social_set( 'youtube', array( 'channel_url' => 'https://example.com/not-youtube', 'channel_id' => ANP_CHANNEL_ID, 'exclude_shorts' => 0 ) );
$r = advercio_np_social_sync( 'youtube', 'manual' );
anp_assert( 'YT explicit Channel ID used when the URL is invalid', true === $r && 0 === advercio_np_social_state( 'youtube' )['failures'] );

// Fallback: hide after N days without a successful sync.
$state                 = advercio_np_social_state( 'youtube' );
$state['last_success'] = time() - 3 * DAY_IN_SECONDS;
advercio_np_social_save_state( 'youtube', $state );
anp_social_set( 'youtube', array( 'max_age_days' => 2 ) );
$video = anp_block( anp_get( '/' ), 'anp-video' );
anp_assert( 'FALLBACK stale item hidden after the configured days → WordPress posts', $video === $video0 );
anp_social_set( 'youtube', array( 'max_age_days' => 0 ) );
anp_assert( 'FALLBACK 0 days always shows the last successful item', false !== strpos( anp_block( anp_get( '/' ), 'anp-video' ), 'data-anp-source="youtube"' ) );

// -------------------------------------------------------------------------
// No fetching on visitor requests.
// -------------------------------------------------------------------------
$before = advercio_np_social_state( 'youtube' )['last_attempt'];
for ( $i = 0; $i < 3; $i++ ) {
	anp_get( '/' );
}
wp_cache_delete( 'advercio_np_social_state_youtube', 'options' );
wp_cache_delete( 'alloptions', 'options' );
anp_assert( 'PERF page views never trigger a fetch (last attempt unchanged)', advercio_np_social_state( 'youtube' )['last_attempt'] === $before );

// -------------------------------------------------------------------------
// Cron and locking.
// -------------------------------------------------------------------------
anp_social_set( 'youtube', array( 'interval' => 180 ) );
anp_assert( 'CRON interval change reschedules (3 hours)', 'advercio_np_180min' === wp_get_schedule( ADVERCIO_NP_SOCIAL_HOOK, array( 'youtube', 'cron' ) ) );
$schedules = wp_get_schedules();
anp_assert( 'CRON 60-minute schedule registered', isset( $schedules['advercio_np_60min'] ) && HOUR_IN_SECONDS === $schedules['advercio_np_60min']['interval'] );
anp_assert( 'CRON default interval is 60 minutes', 60 === advercio_np_social_defaults()['youtube']['interval'] && 60 === advercio_np_social_defaults()['facebook']['interval'] );

anp_mock( 'feeds/videos.xml', anp_fixture( 'youtube-feed-new.xml' ) );
do_action( ADVERCIO_NP_SOCIAL_HOOK, 'youtube', 'cron' );
anp_assert( 'CRON event runs the synchronisation', 'TESTvid0003' === advercio_np_social_state( 'youtube' )['items'][0]['id'] );

add_option( 'advercio_np_social_lock_youtube', time(), '', false );
$GLOBALS['anp_http_log'] = array();
$r = advercio_np_social_sync( 'youtube', 'cron' );
anp_assert( 'LOCK concurrent sync refused, no request made', is_wp_error( $r ) && 'locked' === $r->get_error_code() && ! $GLOBALS['anp_http_log'] );
update_option( 'advercio_np_social_lock_youtube', time() - 10 * MINUTE_IN_SECONDS );
$r = advercio_np_social_sync( 'youtube', 'cron' );
anp_assert( 'LOCK abandoned lock (>5 min) is taken over', true === $r && false === get_option( 'advercio_np_social_lock_youtube', false ) );

anp_social_set( 'youtube', array( 'enabled' => 0 ) );
anp_assert( 'CRON disabling removes the schedule', false === wp_next_scheduled( ADVERCIO_NP_SOCIAL_HOOK, array( 'youtube', 'cron' ) ) );
anp_assert( 'REG YouTube off → Video section identical to v1.0.0', anp_block( anp_get( '/' ), 'anp-video' ) === $video0 );
anp_social_set( 'youtube', array( 'enabled' => 1, 'interval' => 60 ) );

// -------------------------------------------------------------------------
// Facebook.
// -------------------------------------------------------------------------
anp_social_set( 'facebook', array( 'enabled' => 1, 'page_id' => ANP_PAGE_ID, 'page_url' => 'https://www.facebook.com/' . ANP_PAGE_ID ) );
$r = advercio_np_social_sync( 'facebook', 'manual' );
anp_assert( 'FB missing token reported, nothing requested', is_wp_error( $r ) && 'not_configured' === $r->get_error_code() );

advercio_np_social_set_secret( 'fb_token', ANP_TEST_TOKEN );
anp_mock( ANP_PAGE_ID . '/feed', anp_fixture( 'facebook-feed.json', 200, 'application/json' ) );
$GLOBALS['anp_http_log'] = array();
$r     = advercio_np_social_sync( 'facebook', 'manual' );
$state = advercio_np_social_state( 'facebook' );
$item  = $state['items'][0] ?? array();
$req   = $GLOBALS['anp_http_log'][0] ?? '';
anp_assert( 'FB valid credentials: sync succeeds', true === $r && 'ok' === $state['status'], is_wp_error( $r ) ? $r->get_error_message() : '' );
anp_assert( 'FB uses the /{page-id}/feed endpoint of the configured version', 0 === strpos( $req, 'https://graph.facebook.com/v24.0/' . ANP_PAGE_ID . '/feed?' ) );
$query = array();
wp_parse_str( (string) wp_parse_url( $req, PHP_URL_QUERY ), $query );
anp_assert( 'FB requests the specified fields', 0 === strpos( $query['fields'] ?? '', 'id,message,created_time,permalink_url,full_picture,is_published,attachments' ) );
anp_assert( 'FB newest post by created_time (pinned older post not first)', '102938475610293_900000000000004' === ( $item['id'] ?? '' ) );
$ids = wp_list_pluck( $state['items'], 'id' );
anp_assert( 'FB unpublished post excluded', ! in_array( '102938475610293_900000000000005', $ids, true ) );
anp_assert( 'FB post with unsafe permalink excluded', ! in_array( '102938475610293_900000000000007', $ids, true ) );
$by_id = array_column( $state['items'], null, 'id' );
anp_assert( 'FB image post: type image, picture kept', 'image' === $item['type'] && 0 === strpos( $item['image'], 'https://scontent.xx.fbcdn.net/' ) && '[TEST] सबसे नई चित्र पोस्ट — newest image post' === $item['title'] );
$text = $by_id['102938475610293_900000000000003'] ?? array();
anp_assert( 'FB text-only post: type text, no image', 'text' === ( $text['type'] ?? '' ) && '' === $text['image'] );
$link = $by_id['102938475610293_900000000000002'] ?? array();
anp_assert( 'FB link post: title from attachment, external URL kept', 'link' === ( $link['type'] ?? '' ) && '[TEST] लिंक पोस्ट का शीर्षक — link post' === $link['title'] && 'https://example.org/article' === $link['link_url'] );
anp_assert( 'FB video post: type video', 'video' === ( $by_id['102938475610293_900000000000006']['type'] ?? '' ) );
anp_assert( 'FB no appsecret_proof without an App Secret', ! isset( $query['appsecret_proof'] ) );

$home    = anp_get( '/' );
$special = anp_block( $home, 'anp-special' );
anp_assert( 'FB newest post shown first in the existing Vishesh section', false !== strpos( $special, 'data-anp-source="facebook"' ) && strpos( $special, 'data-anp-source="facebook"' ) < strpos( $special, 'anp-card--row"' ) );
anp_assert( 'FB card links to the original Facebook post', false !== strpos( $special, 'href="https://www.facebook.com/102938475610293/posts/900000000000004"' ) );
anp_assert( 'FB card uses the v1.0.0 row card layout', false !== strpos( $special, 'anp-card anp-card--row anp-card--facebook' ) );
$limit = 0;
foreach ( $orig_settings['sections']['items'] as $row ) {
	if ( 'special' === $row['type'] ) {
		$limit = (int) $row['limit'];
	}
}
anp_assert( 'FB section item count unchanged (limit ' . $limit . ')', $limit === substr_count( $special, '<article class="anp-card' ) );
anp_assert( 'FB no duplicate Special section', 1 === substr_count( $home, 'anp-block--special' ) );
anp_assert( 'FB YouTube still shown alongside', false !== strpos( anp_block( $home, 'anp-video' ), 'data-anp-source="youtube"' ) );

// Text-only post display.
$state          = advercio_np_social_state( 'facebook' );
$state['items'] = array( $text );
advercio_np_social_save_state( 'facebook', $state );
$special = anp_block( anp_get( '/' ), 'anp-special' );
anp_assert( 'FB text-only post renders with the placeholder image', false !== strpos( $special, 'anp-card--fb-text' ) && false !== strpos( $special, 'anp-img--placeholder' ) && false !== strpos( $special, '[TEST] केवल पाठ वाली पोस्ट — text-only post' ) );

// New post after sync.
anp_mock( ANP_PAGE_ID . '/feed', anp_fixture( 'facebook-feed-new.json', 200, 'application/json' ) );
advercio_np_social_sync( 'facebook', 'cron' );
anp_assert( 'FB new Page post appears after synchronisation', false !== strpos( anp_block( anp_get( '/' ), 'anp-special' ), '[TEST] नई पोस्ट सिंक के बाद — new post after sync' ) );

// App secret proof.
advercio_np_social_set_secret( 'fb_app_secret', ANP_TEST_SECRET );
$GLOBALS['anp_http_log'] = array();
advercio_np_social_sync( 'facebook', 'manual' );
$query = array();
wp_parse_str( (string) wp_parse_url( $GLOBALS['anp_http_log'][0], PHP_URL_QUERY ), $query );
anp_assert( 'FB appsecret_proof = HMAC-SHA256(token, app secret)', hash_hmac( 'sha256', ANP_TEST_TOKEN, ANP_TEST_SECRET ) === ( $query['appsecret_proof'] ?? '' ) );

// Errors.
$errors = array(
	'facebook-error-expired.json'    => array( 400, 'token_expired' ),
	'facebook-error-invalid.json'    => array( 400, 'token_invalid' ),
	'facebook-error-permission.json' => array( 403, 'permission' ),
	'facebook-error-ratelimit.json'  => array( 400, 'rate_limit' ),
	'facebook-error-notfound.json'   => array( 400, 'not_found' ),
);
foreach ( $errors as $file => $expect ) {
	wp_clear_scheduled_hook( ADVERCIO_NP_SOCIAL_HOOK, array( 'facebook', 'retry' ) );
	anp_mock( ANP_PAGE_ID . '/feed', anp_fixture( $file, $expect[0], 'application/json' ) );
	$r     = advercio_np_social_sync( 'facebook', 'cron' );
	$state = advercio_np_social_state( 'facebook' );
	anp_assert( "FB $expect[1] error classified and explained", is_wp_error( $r ) && $expect[1] === $r->get_error_code() && 'error' === $state['status'] && '' !== $state['last_error'], is_wp_error( $r ) ? $r->get_error_code() : 'no error' );
	anp_assert( "FB $expect[1]: previous post kept on the homepage", '102938475610293_900000000000008' === $state['items'][0]['id'] );
	$retry = (bool) wp_next_scheduled( ADVERCIO_NP_SOCIAL_HOOK, array( 'facebook', 'retry' ) );
	anp_assert( "FB $expect[1]: " . ( 'rate_limit' === $expect[1] ? 'retry scheduled' : 'no early retry (needs an administrator)' ), 'rate_limit' === $expect[1] ? $retry : ! $retry );
}
$expired_error = advercio_np_facebook_error( json_decode( file_get_contents( ANP_FX . 'facebook-error-expired.json' ), true )['error'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
anp_assert( 'FB expired-token message tells the administrator what to do, token redacted', false !== strpos( $expired_error->get_error_message(), 'Generate a new long-lived Page access token' ) && false === strpos( $expired_error->get_error_message(), ANP_TEST_TOKEN ) );

$GLOBALS['anp_http_log'] = array();
anp_mock( ANP_PAGE_ID . '/feed', array( 'code' => 500, 'body' => '{"error":{"message":"An unexpected error has occurred.","type":"OAuthException","code":2,"is_transient":true}}', 'type' => 'application/json' ) );
$r = advercio_np_social_sync( 'facebook', 'cron' );
anp_assert( 'FB API outage (HTTP 500): retried once, classified, retry scheduled', 2 === count( $GLOBALS['anp_http_log'] ) && is_wp_error( $r ) && 'api_unavailable' === $r->get_error_code() && wp_next_scheduled( ADVERCIO_NP_SOCIAL_HOOK, array( 'facebook', 'retry' ) ) );
anp_mock( ANP_PAGE_ID . '/feed', array( 'code' => 200, 'body' => '<html>proxy error</html>', 'type' => 'text/html' ) );
$r = advercio_np_social_sync( 'facebook', 'cron' );
anp_assert( 'FB non-JSON response reported as malformed', is_wp_error( $r ) && 'malformed' === $r->get_error_code() );
anp_mock( ANP_PAGE_ID . '/feed', new WP_Error( 'http_request_failed', 'cURL error 7: Failed to connect to graph.facebook.com?access_token=' . ANP_TEST_TOKEN ) );
$r = advercio_np_social_sync( 'facebook', 'cron' );
anp_assert( 'FB network error message is redacted', is_wp_error( $r ) && false === strpos( advercio_np_social_state( 'facebook' )['last_error'], ANP_TEST_TOKEN ) && false !== strpos( advercio_np_social_state( 'facebook' )['last_error'], '[redacted]' ) );
anp_assert( 'FB homepage still shows the last successful post after all failures', false !== strpos( anp_block( anp_get( '/' ), 'anp-special' ), '[TEST] नई पोस्ट सिंक के बाद — new post after sync' ) );

// Connection test.
anp_mock( ANP_PAGE_ID . '/feed', anp_fixture( 'facebook-feed-new.json', 200, 'application/json' ) );
anp_mock( ANP_PAGE_ID . '?', anp_fixture( 'facebook-page.json', 200, 'application/json' ) );
$t = advercio_np_facebook_test();
anp_assert( 'FB Test connection reads the Page name and posts', is_array( $t ) && false !== strpos( $t['message'], '[TEST] VSK Awadh Page' ) );
anp_mock( ANP_PAGE_ID . '?', anp_fixture( 'facebook-error-permission.json', 403, 'application/json' ) );
$t = advercio_np_facebook_test();
anp_assert( 'FB Test connection reports missing permissions', is_wp_error( $t ) && 'permission' === $t->get_error_code() );
$t = advercio_np_youtube_test();
anp_assert( 'YT Test connection reports channel and newest video', is_array( $t ) && false !== strpos( $t['message'], ANP_CHANNEL_ID ) );

// -------------------------------------------------------------------------
// Credential protection.
// -------------------------------------------------------------------------
wp_set_current_user( 1 );
$settings_opt = get_option( ADVERCIO_NP_SOCIAL_OPTION );
anp_assert( 'SEC token not stored with the settings', false === strpos( wp_json_encode( $settings_opt ), ANP_TEST_TOKEN ) );
global $wpdb;
$autoload = $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", ADVERCIO_NP_SOCIAL_SECRETS ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
anp_assert( 'SEC secrets option is not autoloaded', in_array( $autoload, array( 'no', 'off' ), true ), (string) $autoload );
$haystacks = array(
	'state YouTube'    => wp_json_encode( advercio_np_social_state( 'youtube' ) ),
	'state Facebook'   => wp_json_encode( advercio_np_social_state( 'facebook' ) ),
	'activity log'     => wp_json_encode( get_option( 'advercio_np_social_log' ) ),
	'homepage HTML'    => anp_get( '/' ),
	'REST index'       => anp_get( '/?rest_route=/' ),
	'REST settings'    => anp_get( '/?rest_route=/wp/v2/settings' ),
);
ob_start();
$_GET['tab'] = 'facebook';
advercio_np_social_render_page();
$haystacks['admin page HTML'] = ob_get_clean();
$_GET['tab'] = 'log';
ob_start();
advercio_np_social_render_page();
$haystacks['admin log HTML'] = ob_get_clean();
unset( $_GET['tab'] );
$debug_log = WP_CONTENT_DIR . '/debug.log';
if ( file_exists( $debug_log ) ) {
	$haystacks['debug.log'] = (string) file_get_contents( $debug_log ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}
foreach ( $haystacks as $where => $text ) {
	anp_assert( "SEC token and app secret absent from $where", false === strpos( $text, ANP_TEST_TOKEN ) && false === strpos( $text, ANP_TEST_SECRET ) && false === strpos( $text, 'EAATESTSECRET' ) );
}
anp_assert( 'SEC admin page shows the token as saved, field empty', false !== strpos( $haystacks['admin page HTML'], 'Saved — leave empty to keep it' ) && preg_match( '/name="advercio_np_social_settings\[facebook\]\[token_new\]" value=""/', $haystacks['admin page HTML'] ) );
anp_assert( 'SEC log records the expired-token error, redacted', false !== strpos( $haystacks['activity log'], 'expired' ) );

// Settings form sanitisation.
$out = advercio_np_social_sanitize(
	array(
		'facebook' => array(
			'enabled'     => '1',
			'page_id'     => ANP_PAGE_ID,
			'page_url'    => 'https://www.facebook.com/test',
			'api_version' => 'v24.0',
			'interval'    => '60',
			'token_new'   => '',
		),
	)
);
anp_assert( 'SEC empty token field keeps the saved token', ANP_TEST_TOKEN === advercio_np_social_secret( 'fb_token' ) && ! isset( $out['facebook']['token_new'] ) );
advercio_np_social_sanitize( array( 'facebook' => array( 'page_id' => ANP_PAGE_ID, 'api_version' => 'v24.0', 'token_new' => 'bad token <script>' ) ) );
anp_assert( 'SEC malformed token rejected', ANP_TEST_TOKEN === advercio_np_social_secret( 'fb_token' ) );
$out = advercio_np_social_sanitize( array( 'facebook' => array( 'page_id' => '1; DROP', 'page_url' => 'https://evil.example/', 'api_version' => '24', 'interval' => '7' ) ) );
anp_assert( 'SEC invalid Page ID, URL, version and interval rejected', '' === $out['facebook']['page_id'] && '' === $out['facebook']['page_url'] && 'v24.0' === $out['facebook']['api_version'] && 60 === $out['facebook']['interval'] );
$out = advercio_np_social_sanitize( array( 'youtube' => array( 'channel_url' => 'https://www.youtube.com/@VSKAwadh', 'channel_id' => 'UCnot-valid', 'interval' => '60' ) ) );
anp_assert( 'SEC invalid Channel ID rejected; Facebook settings untouched by a YouTube save', '' === $out['youtube']['channel_id'] && $out['facebook'] === advercio_np_social_settings( 'facebook' ) );
advercio_np_social_sanitize( array( 'facebook' => array( 'page_id' => ANP_PAGE_ID, 'api_version' => 'v24.0', 'token_remove' => '1', 'app_secret_remove' => '1' ) ) );
anp_assert( 'SEC “Remove the saved token” clears token and secret', '' === advercio_np_social_secret( 'fb_token' ) && '' === advercio_np_social_secret( 'fb_app_secret' ) );
anp_assert( 'SEC options registered with show_in_rest = false', empty( get_registered_settings()[ ADVERCIO_NP_SOCIAL_OPTION ]['show_in_rest'] ) );

// Capability / nonce on the action endpoint.
wp_set_current_user( 0 );
$before = advercio_np_social_state( 'youtube' )['last_attempt'];
sleep( 1 );
$ctx = stream_context_create( array( 'http' => array( 'method' => 'POST', 'header' => 'Content-Type: application/x-www-form-urlencoded', 'content' => 'action=advercio_np_social_action&source=youtube&do=refresh', 'ignore_errors' => true ) ) );
file_get_contents( $anp_base . '/wp-admin/admin-post.php', false, $ctx ); // phpcs:ignore WordPress.WP.AlternativeFunctions
wp_cache_delete( 'alloptions', 'options' );
wp_cache_delete( 'advercio_np_social_state_youtube', 'options' );
anp_assert( 'SEC anonymous “Refresh now” POST does nothing', advercio_np_social_state( 'youtube' )['last_attempt'] === $before );

// wp-config constant takes precedence (defined last: constants cannot be undefined).
define( 'ADVERCIO_NP_FB_PAGE_TOKEN', ANP_TEST_TOKEN . 'CONST' );
anp_assert( 'SEC ADVERCIO_NP_FB_PAGE_TOKEN constant used', ANP_TEST_TOKEN . 'CONST' === advercio_np_social_secret( 'fb_token' ) && advercio_np_social_secret_is_constant( 'fb_token' ) );

// Theme switch removes events.
advercio_np_social_unschedule_all();
anp_assert( 'CRON switching themes removes all feed events', false === wp_next_scheduled( ADVERCIO_NP_SOCIAL_HOOK, array( 'youtube', 'cron' ) ) && false === wp_next_scheduled( ADVERCIO_NP_SOCIAL_HOOK, array( 'facebook', 'cron' ) ) );

// No WordPress posts created from imported feeds.
$imported = get_posts( array( 'post_type' => 'any', 'post_status' => 'any', 's' => 'नवीनतम वीडियो — newest upload', 'fields' => 'ids' ) );
anp_assert( 'NO duplicate WordPress posts created from feeds', ! $imported );

// -------------------------------------------------------------------------
// Restore v1.0.0 state and confirm the regression baseline.
// -------------------------------------------------------------------------
anp_reset_social();
$home = anp_get( '/' );
anp_assert( 'REG after reset: Video section identical to v1.0.0', anp_block( $home, 'anp-video' ) === $video0 );
anp_assert( 'REG after reset: Special section identical to v1.0.0', anp_block( $home, 'anp-special' ) === $special0 );

WP_CLI::line( implode( "\n", $anp_report ) );
WP_CLI::line( sprintf( "\n%d passed, %d failed", $anp_pass, $anp_fail ) );
if ( $anp_fail ) {
	WP_CLI::halt( 1 );
}
