<?php
/**
 * Social media feeds: shared fetching infrastructure (v1.1.0).
 *
 * Sources (see social-youtube.php and social-facebook.php) are fetched only
 * server-side, by WP-Cron or by an administrator's "Refresh now". Visitors
 * never trigger a request to YouTube or Facebook: templates read the last
 * successful result from the per-source state option.
 *
 * Storage:
 *  - advercio_np_social_settings  Settings (no secrets). Autoloaded.
 *  - advercio_np_social_secrets   Facebook token / app secret. Not autoloaded,
 *                                 never sent to the browser. wp-config.php
 *                                 constants take precedence.
 *  - advercio_np_social_state_{source}  Last successful items + status.
 *  - advercio_np_social_log       Last 50 redacted log entries.
 *  - advercio_np_social_lock_{source}   Short-lived sync lock.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

define( 'ADVERCIO_NP_SOCIAL_OPTION', 'advercio_np_social_settings' );
define( 'ADVERCIO_NP_SOCIAL_SECRETS', 'advercio_np_social_secrets' );
define( 'ADVERCIO_NP_SOCIAL_HOOK', 'advercio_np_social_sync_event' );

/**
 * Supported sources.
 *
 * @return string[]
 */
function advercio_np_social_sources() {
	return array( 'youtube', 'facebook' );
}

/**
 * Allowed refresh intervals in minutes.
 *
 * @return int[]
 */
function advercio_np_social_intervals() {
	return array( 15, 30, 60, 120, 180, 360, 720, 1440 );
}

/**
 * Default settings for every source.
 *
 * @return array
 */
function advercio_np_social_defaults() {
	return array(
		'youtube'  => array(
			'enabled'        => 0,
			'channel_url'    => '',
			'channel_id'     => '',
			'exclude_shorts' => 0,
			'interval'       => 60,
			'max_age_days'   => 0,
		),
		'facebook' => array(
			'enabled'      => 0,
			'page_url'     => '',
			'page_id'      => '',
			'api_version'  => 'v24.0',
			'interval'     => 60,
			'max_age_days' => 0,
		),
	);
}

/**
 * Settings, merged with defaults.
 *
 * @param string|null $source Source key, or null for all.
 * @return array
 */
function advercio_np_social_settings( $source = null ) {
	$stored   = get_option( ADVERCIO_NP_SOCIAL_OPTION, array() );
	$defaults = advercio_np_social_defaults();
	$out      = array();
	foreach ( $defaults as $key => $values ) {
		$out[ $key ] = wp_parse_args( isset( $stored[ $key ] ) && is_array( $stored[ $key ] ) ? $stored[ $key ] : array(), $values );
	}
	if ( null === $source ) {
		return $out;
	}
	return isset( $out[ $source ] ) ? $out[ $source ] : array();
}

/**
 * Whether a source is switched on.
 *
 * @param string $source Source key.
 * @return bool
 */
function advercio_np_social_enabled( $source ) {
	$s = advercio_np_social_settings( $source );
	return ! empty( $s['enabled'] );
}

/* -------------------------------------------------------------------------
 * Secrets
 * ---------------------------------------------------------------------- */

/**
 * A stored secret. A wp-config.php constant wins over the database value.
 *
 * Constants: ADVERCIO_NP_FB_PAGE_TOKEN, ADVERCIO_NP_FB_APP_SECRET.
 *
 * @param string $key fb_token|fb_app_secret.
 * @return string
 */
function advercio_np_social_secret( $key ) {
	$constants = array(
		'fb_token'      => 'ADVERCIO_NP_FB_PAGE_TOKEN',
		'fb_app_secret' => 'ADVERCIO_NP_FB_APP_SECRET',
	);
	if ( isset( $constants[ $key ] ) && defined( $constants[ $key ] ) && '' !== (string) constant( $constants[ $key ] ) ) {
		return (string) constant( $constants[ $key ] );
	}
	$secrets = get_option( ADVERCIO_NP_SOCIAL_SECRETS, array() );
	return isset( $secrets[ $key ] ) ? (string) $secrets[ $key ] : '';
}

/**
 * Whether a secret comes from a wp-config.php constant.
 *
 * @param string $key fb_token|fb_app_secret.
 * @return bool
 */
function advercio_np_social_secret_is_constant( $key ) {
	$map = array(
		'fb_token'      => 'ADVERCIO_NP_FB_PAGE_TOKEN',
		'fb_app_secret' => 'ADVERCIO_NP_FB_APP_SECRET',
	);
	return isset( $map[ $key ] ) && defined( $map[ $key ] ) && '' !== (string) constant( $map[ $key ] );
}

/**
 * Store or clear a secret in the non-autoloaded secrets option.
 *
 * @param string $key   fb_token|fb_app_secret.
 * @param string $value Value; '' removes it.
 */
function advercio_np_social_set_secret( $key, $value ) {
	$secrets = get_option( ADVERCIO_NP_SOCIAL_SECRETS, array() );
	$secrets = is_array( $secrets ) ? $secrets : array();
	if ( '' === $value ) {
		unset( $secrets[ $key ] );
	} else {
		$secrets[ $key ] = $value;
	}
	if ( false === get_option( ADVERCIO_NP_SOCIAL_SECRETS, false ) ) {
		add_option( ADVERCIO_NP_SOCIAL_SECRETS, $secrets, '', false );
	} else {
		update_option( ADVERCIO_NP_SOCIAL_SECRETS, $secrets, false );
	}
}

/**
 * Remove secrets and other sensitive values from text before it is stored,
 * logged or shown. Applied to every error message and log entry.
 *
 * @param string $text Text.
 * @return string
 */
function advercio_np_social_redact( $text ) {
	$text = (string) $text;
	foreach ( array( 'fb_token', 'fb_app_secret' ) as $key ) {
		$secret = advercio_np_social_secret( $key );
		if ( strlen( $secret ) >= 8 ) {
			$text = str_replace( $secret, '[redacted]', $text );
		}
	}
	$text = preg_replace( '/(access_token|appsecret_proof|client_secret|input_token)=[^&\s"\'<>]+/i', '$1=[redacted]', $text );
	$text = preg_replace( '/\bEA[A-Za-z0-9]{2}[A-Za-z0-9]{20,}\b/', '[redacted]', $text );
	return $text;
}

/* -------------------------------------------------------------------------
 * State (last successful result + connection status)
 * ---------------------------------------------------------------------- */

/**
 * Default state shape.
 *
 * @return array
 */
function advercio_np_social_state_defaults() {
	return array(
		'items'        => array(),
		'meta'         => array(),
		'status'       => 'never', // never|ok|error|disabled.
		'last_success' => 0,
		'last_attempt' => 0,
		'last_error'   => '',
		'error_code'   => '',
		'failures'     => 0,
	);
}

/**
 * Current state of a source.
 *
 * @param string $source Source key.
 * @return array
 */
function advercio_np_social_state( $source ) {
	$state = get_option( 'advercio_np_social_state_' . $source, array() );
	return wp_parse_args( is_array( $state ) ? $state : array(), advercio_np_social_state_defaults() );
}

/**
 * Save state. Autoloaded: the homepage reads it on every view, and it holds
 * no secrets (errors are redacted before they are stored).
 *
 * @param string $source Source key.
 * @param array  $state  State.
 */
function advercio_np_social_save_state( $source, $state ) {
	update_option( 'advercio_np_social_state_' . $source, $state, true );
}

/* -------------------------------------------------------------------------
 * Log
 * ---------------------------------------------------------------------- */

/**
 * Append a redacted entry to the activity log (newest first, 50 kept).
 * Errors are also written to the PHP error log when WP_DEBUG_LOG is on.
 *
 * @param string $source  Source key.
 * @param string $level   info|error.
 * @param string $message Message.
 */
function advercio_np_social_log( $source, $level, $message ) {
	$message = advercio_np_social_redact( wp_strip_all_tags( (string) $message ) );
	$log     = get_option( 'advercio_np_social_log', array() );
	$log     = is_array( $log ) ? $log : array();
	array_unshift(
		$log,
		array(
			'time'    => time(),
			'source'  => $source,
			'level'   => 'error' === $level ? 'error' : 'info',
			'message' => mb_substr( $message, 0, 500 ),
		)
	);
	$log = array_slice( $log, 0, 50 );
	if ( false === get_option( 'advercio_np_social_log', false ) ) {
		add_option( 'advercio_np_social_log', $log, '', false );
	} else {
		update_option( 'advercio_np_social_log', $log, false );
	}
	if ( 'error' === $level && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
		error_log( '[Advercio Social Feeds] ' . $source . ': ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Redacted diagnostic, only with WP_DEBUG_LOG.
	}
}

/* -------------------------------------------------------------------------
 * HTTP
 * ---------------------------------------------------------------------- */

/**
 * GET a URL with the WordPress HTTP API. Retries once on a network error,
 * HTTP 429 or a 5xx response.
 *
 * @param string $url  URL.
 * @param array  $args Extra wp_remote_get() args.
 * @return array|WP_Error { code:int, body:string, type:string }
 */
function advercio_np_social_http_get( $url, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'timeout'             => 12,
			'redirection'         => 3,
			'limit_response_size' => 2 * MB_IN_BYTES,
			'user-agent'          => 'AdvercioNewsPortalTheme/' . ADVERCIO_NP_VERSION . '; ' . home_url( '/' ),
		)
	);

	$attempts = max( 1, (int) apply_filters( 'advercio_np_social_http_attempts', 2 ) );
	$response = null;
	for ( $i = 0; $i < $attempts; $i++ ) {
		// Hosts are fixed (youtube.com, graph.facebook.com) and built from
		// validated IDs, so wp_remote_get() is used: wp_safe_remote_get()'s DNS
		// pre-check fails on servers that reach the web only through a proxy.
		$response = wp_remote_get( $url, $args );
		$code     = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		if ( ! is_wp_error( $response ) && 429 !== $code && $code < 500 ) {
			break;
		}
	}

	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'http_error', advercio_np_social_redact( $response->get_error_message() ) );
	}
	return array(
		'code' => (int) wp_remote_retrieve_response_code( $response ),
		'body' => (string) wp_remote_retrieve_body( $response ),
		'type' => (string) wp_remote_retrieve_header( $response, 'content-type' ),
	);
}

/* -------------------------------------------------------------------------
 * Locking
 * ---------------------------------------------------------------------- */

/**
 * Take the sync lock for a source. add_option() is atomic (unique option
 * name), so only one process can hold the lock. A lock older than five
 * minutes is treated as abandoned.
 *
 * @param string $source Source key.
 * @return bool True if the lock was acquired.
 */
function advercio_np_social_lock( $source ) {
	$name = 'advercio_np_social_lock_' . $source;
	if ( add_option( $name, time(), '', false ) ) {
		return true;
	}
	wp_cache_delete( $name, 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	$since = (int) get_option( $name, 0 );
	if ( $since && time() - $since > 5 * MINUTE_IN_SECONDS ) {
		delete_option( $name );
		return add_option( $name, time(), '', false );
	}
	return false;
}

/**
 * Release the sync lock.
 *
 * @param string $source Source key.
 */
function advercio_np_social_unlock( $source ) {
	delete_option( 'advercio_np_social_lock_' . $source );
}

/* -------------------------------------------------------------------------
 * Synchronisation
 * ---------------------------------------------------------------------- */

/**
 * Fetch a source and store the result.
 *
 * On success the new items replace the stored ones. On failure the previous
 * successful items are kept, the (redacted) error is recorded and a retry
 * is scheduled with back-off.
 *
 * @param string $source  Source key.
 * @param string $context cron|manual|retry|initial.
 * @return true|WP_Error
 */
function advercio_np_social_sync( $source, $context = 'cron' ) {
	if ( ! in_array( $source, advercio_np_social_sources(), true ) ) {
		return new WP_Error( 'unknown_source', 'Unknown source.' );
	}
	$state = advercio_np_social_state( $source );

	if ( ! advercio_np_social_enabled( $source ) ) {
		$state['status'] = 'disabled';
		advercio_np_social_save_state( $source, $state );
		return new WP_Error( 'disabled', __( 'Automatic fetching is switched off.', 'advercio-news-portal-theme' ) );
	}

	if ( ! advercio_np_social_lock( $source ) ) {
		return new WP_Error( 'locked', __( 'A synchronisation is already running. Try again in a minute.', 'advercio-news-portal-theme' ) );
	}

	$settings = advercio_np_social_settings( $source );
	$fetcher  = 'advercio_np_' . $source . '_fetch';
	$result   = call_user_func( $fetcher, $settings, $state );

	$state                 = advercio_np_social_state( $source ); // Re-read under the lock.
	$state['last_attempt'] = time();

	if ( is_wp_error( $result ) ) {
		$message             = advercio_np_social_redact( $result->get_error_message() );
		$state['status']     = 'error';
		$state['last_error'] = $message;
		$state['error_code'] = $result->get_error_code();
		$state['failures']   = (int) $state['failures'] + 1;
		advercio_np_social_save_state( $source, $state );
		advercio_np_social_log( $source, 'error', sprintf( '[%s] %s', $context, $message ) );
		advercio_np_social_schedule_retry( $source, $state['failures'], $result->get_error_code() );
		advercio_np_social_unlock( $source );
		return $result;
	}

	$previous_first        = isset( $state['items'][0]['id'] ) ? $state['items'][0]['id'] : '';
	$state['items']        = $result['items'];
	$state['meta']         = array_merge( $state['meta'], $result['meta'] );
	$state['status']       = 'ok';
	$state['last_success'] = time();
	$state['last_error']   = '';
	$state['error_code']   = '';
	$state['failures']     = 0;
	advercio_np_social_save_state( $source, $state );
	wp_clear_scheduled_hook( ADVERCIO_NP_SOCIAL_HOOK, array( $source, 'retry' ) );

	$first = $state['items'][0];
	advercio_np_social_log(
		$source,
		'info',
		sprintf(
			/* translators: 1: context, 2: number of items, 3: newest item title. */
			__( '[%1$s] Synchronised %2$d items. Newest: %3$s', 'advercio-news-portal-theme' ),
			$context,
			count( $state['items'] ),
			$first['title']
		)
	);

	if ( $previous_first !== $first['id'] ) {
		/**
		 * Fires when a source's newest item changes. Page-cache plugins can
		 * purge the homepage here.
		 *
		 * @param string $source Source key.
		 * @param array  $item   Newest item.
		 */
		do_action( 'advercio_np_social_updated', $source, $first );
	}

	advercio_np_social_unlock( $source );
	return true;
}

/**
 * Schedule a one-off retry after a failure: 5, 10, 20, 40… minutes, never
 * later than the regular interval. Configuration errors (missing token,
 * invalid channel) are not retried early: they need an administrator.
 *
 * @param string $source   Source key.
 * @param int    $failures Consecutive failures.
 * @param string $code     Error code.
 */
function advercio_np_social_schedule_retry( $source, $failures, $code ) {
	$permanent = array( 'not_configured', 'invalid_channel', 'resolve_failed', 'token_invalid', 'token_expired', 'permission', 'not_found', 'disabled' );
	if ( in_array( $code, $permanent, true ) ) {
		return;
	}
	$settings = advercio_np_social_settings( $source );
	$minutes  = min( (int) $settings['interval'], 5 * (int) pow( 2, max( 0, min( 6, $failures - 1 ) ) ) );
	$args     = array( $source, 'retry' );
	if ( ! wp_next_scheduled( ADVERCIO_NP_SOCIAL_HOOK, $args ) ) {
		wp_schedule_single_event( time() + $minutes * MINUTE_IN_SECONDS, ADVERCIO_NP_SOCIAL_HOOK, $args );
	}
}

/**
 * Cron callback.
 *
 * @param string $source  Source key.
 * @param string $context cron|retry|initial.
 */
function advercio_np_social_cron_sync( $source, $context = 'cron' ) {
	advercio_np_social_sync( $source, in_array( $context, array( 'cron', 'retry', 'initial' ), true ) ? $context : 'cron' );
}
add_action( ADVERCIO_NP_SOCIAL_HOOK, 'advercio_np_social_cron_sync', 10, 2 );

/* -------------------------------------------------------------------------
 * WP-Cron schedules
 * ---------------------------------------------------------------------- */

/**
 * Register one schedule per allowed interval.
 *
 * @param array $schedules Schedules.
 * @return array
 */
function advercio_np_social_cron_schedules( $schedules ) {
	foreach ( advercio_np_social_intervals() as $minutes ) {
		// phpcs:ignore WordPress.WP.CronInterval.ChangeDetected -- Every interval is 15 minutes or longer (see advercio_np_social_intervals()).
		$schedules[ 'advercio_np_' . $minutes . 'min' ] = array(
			'interval' => $minutes * MINUTE_IN_SECONDS,
			/* translators: %d: minutes. */
			'display'  => sprintf( __( 'Every %d minutes (Advercio social feeds)', 'advercio-news-portal-theme' ), $minutes ),
		);
	}
	return $schedules;
}
add_filter( 'cron_schedules', 'advercio_np_social_cron_schedules' ); // phpcs:ignore WordPress.WP.CronInterval.ChangeDetected -- All intervals are 15 minutes or longer.

/**
 * (Re)schedule the recurring sync for a source to match its settings.
 *
 * @param string $source Source key.
 */
function advercio_np_social_reschedule( $source ) {
	$args = array( $source, 'cron' );
	wp_clear_scheduled_hook( ADVERCIO_NP_SOCIAL_HOOK, $args );
	if ( ! advercio_np_social_enabled( $source ) ) {
		wp_clear_scheduled_hook( ADVERCIO_NP_SOCIAL_HOOK, array( $source, 'retry' ) );
		return;
	}
	$settings = advercio_np_social_settings( $source );
	$minutes  = in_array( (int) $settings['interval'], advercio_np_social_intervals(), true ) ? (int) $settings['interval'] : 60;
	wp_schedule_event( time() + MINUTE_IN_SECONDS, 'advercio_np_' . $minutes . 'min', ADVERCIO_NP_SOCIAL_HOOK, $args );
}

/**
 * Keep the schedules in place (self-healing after migrations or a cron
 * reset). Cheap: wp_next_scheduled() reads the autoloaded cron option.
 */
function advercio_np_social_ensure_schedules() {
	foreach ( advercio_np_social_sources() as $source ) {
		$scheduled = wp_next_scheduled( ADVERCIO_NP_SOCIAL_HOOK, array( $source, 'cron' ) );
		if ( advercio_np_social_enabled( $source ) && ! $scheduled ) {
			advercio_np_social_reschedule( $source );
		} elseif ( ! advercio_np_social_enabled( $source ) && $scheduled ) {
			advercio_np_social_reschedule( $source );
		}
	}
}
add_action( 'init', 'advercio_np_social_ensure_schedules', 20 );

/**
 * Settings changed: reschedule each source; request a first sync soon for
 * newly enabled sources that have never been synchronised.
 */
function advercio_np_social_settings_changed() {
	foreach ( advercio_np_social_sources() as $source ) {
		advercio_np_social_reschedule( $source );
		$state = advercio_np_social_state( $source );
		if ( advercio_np_social_enabled( $source ) && ! $state['last_success'] && ! wp_next_scheduled( ADVERCIO_NP_SOCIAL_HOOK, array( $source, 'initial' ) ) ) {
			wp_schedule_single_event( time(), ADVERCIO_NP_SOCIAL_HOOK, array( $source, 'initial' ) );
		}
	}
}
add_action( 'add_option_' . ADVERCIO_NP_SOCIAL_OPTION, 'advercio_np_social_settings_changed' );
add_action( 'update_option_' . ADVERCIO_NP_SOCIAL_OPTION, 'advercio_np_social_settings_changed' );

/**
 * Remove scheduled events when another theme is activated.
 */
function advercio_np_social_unschedule_all() {
	wp_unschedule_hook( ADVERCIO_NP_SOCIAL_HOOK );
}
add_action( 'switch_theme', 'advercio_np_social_unschedule_all' );

/* -------------------------------------------------------------------------
 * Front end
 * ---------------------------------------------------------------------- */

/**
 * Newest stored item of a source, for templates. Never fetches.
 *
 * Returns null when the source is off, nothing has been fetched yet, or the
 * last successful sync is older than the "hide after" setting; templates
 * then show the v1.0.0 WordPress posts instead.
 *
 * @param string $source Source key.
 * @return array|null
 */
function advercio_np_social_latest( $source ) {
	if ( ! in_array( $source, advercio_np_social_sources(), true ) || ! advercio_np_social_enabled( $source ) ) {
		return null;
	}
	$settings = advercio_np_social_settings( $source );
	$state    = advercio_np_social_state( $source );
	if ( empty( $state['items'][0] ) ) {
		return null;
	}
	$max_age = (int) $settings['max_age_days'];
	if ( $max_age > 0 && time() - (int) $state['last_success'] > $max_age * DAY_IN_SECONDS ) {
		return null;
	}
	/**
	 * Filter the newest item before display.
	 *
	 * @param array  $item   Item.
	 * @param string $source Source key.
	 */
	return apply_filters( 'advercio_np_social_latest', $state['items'][0], $source );
}

/**
 * All stored items of a source (newest first), under the same conditions as
 * advercio_np_social_latest(): switched on and not older than the fallback.
 * YouTube keeps up to 15, Facebook up to 10. Nothing is fetched here.
 *
 * @param string $source Source key.
 * @return array
 */
function advercio_np_social_items( $source ) {
	$latest = advercio_np_social_latest( $source );
	if ( ! $latest ) {
		return array();
	}
	$state = advercio_np_social_state( $source );
	$items = array_values( array_filter( (array) $state['items'], 'is_array' ) );
	$items[0] = $latest;
	/**
	 * Filter the stored items of a source before display.
	 *
	 * @param array  $items  Items, newest first.
	 * @param string $source Source key.
	 */
	return (array) apply_filters( 'advercio_np_social_items', $items, $source );
}

/**
 * Meta line (date, optional source) for imported items, matching
 * advercio_np_card_meta().
 *
 * @param int    $timestamp Publication time.
 * @param string $source    '' or a source key to show its name.
 */
function advercio_np_social_meta( $timestamp, $source = '' ) {
	echo '<div class="anp-meta"><span class="anp-meta__date">';
	advercio_np_icon( 'calendar', array( 'size' => 14 ) );
	printf(
		'<time class="anp-date" datetime="%1$s">%2$s</time>',
		esc_attr( gmdate( 'c', (int) $timestamp ) ),
		esc_html( advercio_np_format_date( (int) $timestamp ) )
	);
	echo '</span>';
	if ( 'facebook' === $source ) {
		echo '<span class="anp-meta__source">';
		advercio_np_icon( 'facebook', array( 'size' => 14 ) );
		echo '<span class="screen-reader-text">Facebook</span></span>';
	}
	echo '</div>';
}
