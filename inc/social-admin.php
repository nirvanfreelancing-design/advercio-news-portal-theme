<?php
/**
 * Admin: Appearance → Social Media Feeds ("Advercio Social Media Feeds").
 *
 * Settings are saved through the Settings API (options.php nonce,
 * manage_options). "Refresh now" and "Test connection" post to
 * admin-post.php with their own nonce. Secrets are write-only: the token
 * field is always empty, and the saved value is never printed.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the settings option.
 */
function advercio_np_social_register_setting() {
	register_setting(
		'advercio_np_social_group',
		ADVERCIO_NP_SOCIAL_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'advercio_np_social_sanitize',
			'default'           => array(),
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'advercio_np_social_register_setting' );

add_filter(
	'option_page_capability_advercio_np_social_group',
	static function () {
		return 'manage_options';
	}
);

/**
 * Menu entry.
 */
function advercio_np_social_add_page() {
	add_theme_page(
		__( 'Advercio Social Media Feeds', 'advercio-news-portal-theme' ),
		__( 'Social Media Feeds', 'advercio-news-portal-theme' ),
		'manage_options',
		'advercio-np-social',
		'advercio_np_social_render_page'
	);
}
add_action( 'admin_menu', 'advercio_np_social_add_page' );

/**
 * add_settings_error() once per code. WordPress runs the sanitize callback
 * twice when the option is first created; this avoids duplicate notices.
 *
 * @param string $code    Code.
 * @param string $message Message.
 * @param string $type    error|warning.
 */
function advercio_np_social_settings_error( $code, $message, $type = 'error' ) {
	static $added = array();
	if ( isset( $added[ $code ] ) ) {
		return;
	}
	$added[ $code ] = true;
	add_settings_error( ADVERCIO_NP_SOCIAL_OPTION, $code, $message, $type );
}

/**
 * Sanitise submitted settings. Each tab submits only its own source, so
 * the other source's stored values are kept. Secrets are moved to the
 * non-autoloaded secrets option and never stored with the settings.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function advercio_np_social_sanitize( $input ) {
	$out   = advercio_np_social_settings();
	$input = is_array( $input ) ? $input : array();

	if ( isset( $input['youtube'] ) && is_array( $input['youtube'] ) ) {
		$in  = $input['youtube'];
		$yt  = $out['youtube'];
		$url = isset( $in['channel_url'] ) ? trim( sanitize_text_field( wp_unslash( $in['channel_url'] ) ) ) : '';
		if ( '' !== $url && 'invalid' === advercio_np_youtube_parse_channel_url( $url )['type'] ) {
			advercio_np_social_settings_error( 'yt_url', __( 'The YouTube channel URL was not recognised. Use the address of the channel page, for example https://www.youtube.com/@ChannelName.', 'advercio-news-portal-theme' ) );
		}
		$id = isset( $in['channel_id'] ) ? trim( sanitize_text_field( wp_unslash( $in['channel_id'] ) ) ) : '';
		if ( '' !== $id && ! advercio_np_youtube_is_channel_id( $id ) ) {
			advercio_np_social_settings_error( 'yt_id', __( 'The Channel ID must start with “UC” and be 24 characters long. It was not saved.', 'advercio-news-portal-theme' ) );
			$id = '';
		}
		$yt['enabled']        = empty( $in['enabled'] ) ? 0 : 1;
		$yt['channel_url']    = $url;
		$yt['channel_id']     = $id;
		$yt['exclude_shorts'] = empty( $in['exclude_shorts'] ) ? 0 : 1;
		$yt['interval']       = isset( $in['interval'] ) && in_array( (int) $in['interval'], advercio_np_social_intervals(), true ) ? (int) $in['interval'] : 60;
		$yt['max_age_days']   = isset( $in['max_age_days'] ) ? min( 365, absint( $in['max_age_days'] ) ) : 0;
		if ( $yt['enabled'] && '' === $url && '' === $id ) {
			advercio_np_social_settings_error( 'yt_missing', __( 'YouTube fetching is on, but no channel URL or Channel ID is set.', 'advercio-news-portal-theme' ), 'warning' );
		}
		$out['youtube'] = $yt;
	}

	if ( isset( $input['facebook'] ) && is_array( $input['facebook'] ) ) {
		$in  = $input['facebook'];
		$fb  = $out['facebook'];
		$url = isset( $in['page_url'] ) ? esc_url_raw( trim( wp_unslash( $in['page_url'] ) ) ) : '';
		if ( '' !== $url && ! advercio_np_facebook_url_on( $url, array( 'facebook.com' ) ) ) {
			advercio_np_social_settings_error( 'fb_url', __( 'The Facebook Page URL must be an https://www.facebook.com/… address. It was not saved.', 'advercio-news-portal-theme' ) );
			$url = '';
		}
		$page_id = isset( $in['page_id'] ) ? trim( sanitize_text_field( wp_unslash( $in['page_id'] ) ) ) : '';
		if ( '' !== $page_id && ! advercio_np_facebook_valid_page_id( $page_id ) ) {
			advercio_np_social_settings_error( 'fb_id', __( 'The Facebook Page ID should be the Page’s number (for example 102938475610293). It was not saved.', 'advercio-news-portal-theme' ) );
			$page_id = '';
		}
		$version = isset( $in['api_version'] ) ? trim( sanitize_text_field( wp_unslash( $in['api_version'] ) ) ) : '';
		if ( ! preg_match( '/^v\d{1,2}\.\d$/', $version ) ) {
			advercio_np_social_settings_error( 'fb_version', __( 'The Graph API version must look like v24.0. The previous value was kept.', 'advercio-news-portal-theme' ), 'warning' );
			$version = $fb['api_version'];
		}
		$fb['enabled']      = empty( $in['enabled'] ) ? 0 : 1;
		$fb['page_url']     = $url;
		$fb['page_id']      = $page_id;
		$fb['api_version']  = $version;
		$fb['interval']     = isset( $in['interval'] ) && in_array( (int) $in['interval'], advercio_np_social_intervals(), true ) ? (int) $in['interval'] : 60;
		$fb['max_age_days'] = isset( $in['max_age_days'] ) ? min( 365, absint( $in['max_age_days'] ) ) : 0;

		// Write-only secrets.
		foreach ( array( 'fb_token' => 'token', 'fb_app_secret' => 'app_secret' ) as $key => $field ) {
			if ( advercio_np_social_secret_is_constant( $key ) ) {
				continue;
			}
			if ( ! empty( $in[ $field . '_remove' ] ) ) {
				advercio_np_social_set_secret( $key, '' );
				continue;
			}
			$value = isset( $in[ $field . '_new' ] ) ? trim( (string) wp_unslash( $in[ $field . '_new' ] ) ) : '';
			if ( '' === $value ) {
				continue; // Empty field: keep the saved value.
			}
			$pattern = 'fb_token' === $key ? '/^[A-Za-z0-9_|-]{20,2048}$/' : '/^[A-Fa-f0-9]{32}$/';
			if ( preg_match( $pattern, $value ) ) {
				advercio_np_social_set_secret( $key, $value );
			} else {
				advercio_np_social_settings_error(
					'fb_' . $field,
					'fb_token' === $key ? __( 'The access token contains characters a Facebook token cannot have. It was not saved.', 'advercio-news-portal-theme' ) : __( 'The App Secret must be 32 hexadecimal characters. It was not saved.', 'advercio-news-portal-theme' )
				);
			}
		}
		if ( $fb['enabled'] && ( '' === $page_id || '' === advercio_np_social_secret( 'fb_token' ) ) ) {
			advercio_np_social_settings_error( 'fb_missing', __( 'Facebook fetching is on, but the Page ID or the Page access token is missing.', 'advercio-news-portal-theme' ), 'warning' );
		}
		$out['facebook'] = $fb;
	}

	return $out;
}

/**
 * Handle "Refresh now" and "Test connection".
 */
function advercio_np_social_handle_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'advercio-news-portal-theme' ), 403 );
	}
	check_admin_referer( 'advercio_np_social_action' );
	$source = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '';
	$do     = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	if ( ! in_array( $source, advercio_np_social_sources(), true ) || ! in_array( $do, array( 'refresh', 'test' ), true ) ) {
		wp_die( esc_html__( 'Unknown request.', 'advercio-news-portal-theme' ), 400 );
	}

	if ( 'refresh' === $do ) {
		$result = advercio_np_social_sync( $source, 'manual' );
		if ( is_wp_error( $result ) ) {
			$notice = array( 'error', __( 'Refresh failed:', 'advercio-news-portal-theme' ) . ' ' . $result->get_error_message() );
		} else {
			$state  = advercio_np_social_state( $source );
			$notice = array(
				'success',
				/* translators: %s: newest item title. */
				sprintf( __( 'Refreshed. Newest item: “%s”.', 'advercio-news-portal-theme' ), $state['items'][0]['title'] ),
			);
		}
	} else {
		$result = 'youtube' === $source ? advercio_np_youtube_test() : advercio_np_facebook_test();
		if ( is_wp_error( $result ) ) {
			$notice = array( 'error', __( 'Connection test failed:', 'advercio-news-portal-theme' ) . ' ' . $result->get_error_message() );
			advercio_np_social_log( $source, 'error', '[test] ' . $result->get_error_message() );
		} else {
			$notice = array( 'success', $result['message'] );
			advercio_np_social_log( $source, 'info', '[test] ' . $result['message'] );
		}
	}

	$notice[1] = advercio_np_social_redact( $notice[1] );
	set_transient( 'advercio_np_social_notice_' . get_current_user_id(), $notice, MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'themes.php?page=advercio-np-social&tab=' . $source ) );
	exit;
}
add_action( 'admin_post_advercio_np_social_action', 'advercio_np_social_handle_action' );

/**
 * Formatted local date and time, with a relative hint.
 *
 * @param int $timestamp Timestamp (0 = never).
 * @return string
 */
function advercio_np_social_when( $timestamp ) {
	if ( ! $timestamp ) {
		return __( 'Never', 'advercio-news-portal-theme' );
	}
	if ( $timestamp > time() ) {
		/* translators: %s: time span. */
		$relative = sprintf( __( 'in %s', 'advercio-news-portal-theme' ), human_time_diff( time(), $timestamp ) );
	} else {
		/* translators: %s: time span. */
		$relative = sprintf( __( '%s ago', 'advercio-news-portal-theme' ), human_time_diff( $timestamp, time() ) );
	}
	return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp ) . ' (' . $relative . ')';
}

/**
 * Status badge.
 *
 * @param string $source Source key.
 * @param array  $state  State.
 */
function advercio_np_social_badge( $source, $state ) {
	if ( ! advercio_np_social_enabled( $source ) ) {
		$class = 'off';
		$label = __( 'Switched off', 'advercio-news-portal-theme' );
	} elseif ( 'ok' === $state['status'] ) {
		$class = 'ok';
		$label = __( 'Connected', 'advercio-news-portal-theme' );
	} elseif ( 'error' === $state['status'] ) {
		$class = 'error';
		$label = $state['items'] ? __( 'Error — showing the last successful result', 'advercio-news-portal-theme' ) : __( 'Error', 'advercio-news-portal-theme' );
	} else {
		$class = 'wait';
		$label = __( 'Waiting for the first synchronisation', 'advercio-news-portal-theme' );
	}
	printf( '<span class="anp-social-badge anp-social-badge--%1$s">%2$s</span>', esc_attr( $class ), esc_html( $label ) );
}

/**
 * Status panel for one source.
 *
 * @param string $source Source key.
 */
function advercio_np_social_render_status( $source ) {
	$state    = advercio_np_social_state( $source );
	$settings = advercio_np_social_settings( $source );
	$item     = isset( $state['items'][0] ) ? $state['items'][0] : null;
	$next     = wp_next_scheduled( ADVERCIO_NP_SOCIAL_HOOK, array( $source, 'cron' ) );
	$retry    = wp_next_scheduled( ADVERCIO_NP_SOCIAL_HOOK, array( $source, 'retry' ) );
	?>
	<div class="anp-social-status">
		<h2><?php esc_html_e( 'Status', 'advercio-news-portal-theme' ); ?></h2>
		<table class="widefat striped anp-social-table">
			<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Connection', 'advercio-news-portal-theme' ); ?></th>
					<td><?php advercio_np_social_badge( $source, $state ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php echo 'youtube' === $source ? esc_html__( 'Channel', 'advercio-news-portal-theme' ) : esc_html__( 'Page', 'advercio-news-portal-theme' ); ?></th>
					<td>
						<?php
						if ( 'youtube' === $source ) {
							$label = ! empty( $state['meta']['channel_title'] ) ? $state['meta']['channel_title'] : ( $settings['channel_url'] ? $settings['channel_url'] : __( 'Not set', 'advercio-news-portal-theme' ) );
							$id    = ! empty( $state['meta']['channel_id'] ) ? $state['meta']['channel_id'] : $settings['channel_id'];
						} else {
							$label = ! empty( $state['meta']['page_name'] ) ? $state['meta']['page_name'] : ( $settings['page_url'] ? $settings['page_url'] : __( 'Not set', 'advercio-news-portal-theme' ) );
							$id    = $settings['page_id'];
						}
						echo esc_html( $label );
						if ( $id ) {
							echo ' <code>' . esc_html( $id ) . '</code>';
						}
						?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Newest item shown on the homepage', 'advercio-news-portal-theme' ); ?></th>
					<td>
						<?php if ( $item ) : ?>
							<div class="anp-social-item">
								<?php
								$img = 'youtube' === $source ? $item['thumbnail'] : $item['image'];
								if ( $img ) :
									?>
									<img src="<?php echo esc_url( $img ); ?>" alt="" width="120" height="68" loading="lazy" referrerpolicy="no-referrer">
								<?php endif; ?>
								<div>
									<a href="<?php echo esc_url( $item['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $item['title'] ); ?></a><br>
									<span class="description">
										<?php
										echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $item['published'] ) );
										if ( 'facebook' === $source ) {
											echo ' · ' . esc_html( $item['type'] );
										}
										?>
									</span>
								</div>
							</div>
						<?php else : ?>
							<?php esc_html_e( 'Nothing fetched yet. The homepage shows the WordPress posts, as before.', 'advercio-news-portal-theme' ); ?>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Last successful sync', 'advercio-news-portal-theme' ); ?></th>
					<td><?php echo esc_html( advercio_np_social_when( $state['last_success'] ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Last attempt', 'advercio-news-portal-theme' ); ?></th>
					<td><?php echo esc_html( advercio_np_social_when( $state['last_attempt'] ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Next automatic sync', 'advercio-news-portal-theme' ); ?></th>
					<td>
						<?php
						if ( ! advercio_np_social_enabled( $source ) ) {
							esc_html_e( 'None (switched off)', 'advercio-news-portal-theme' );
						} else {
							echo esc_html( $next ? advercio_np_social_when( $next ) : __( 'Not scheduled yet', 'advercio-news-portal-theme' ) );
							if ( $retry ) {
								/* translators: %s: date and time. */
								echo '<br><span class="description">' . esc_html( sprintf( __( 'Retry after the last error: %s', 'advercio-news-portal-theme' ), advercio_np_social_when( $retry ) ) ) . '</span>';
							}
						}
						?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Last error', 'advercio-news-portal-theme' ); ?></th>
					<td>
						<?php if ( $state['last_error'] ) : ?>
							<span class="anp-social-error"><?php echo esc_html( $state['last_error'] ); ?></span>
							<?php if ( $state['failures'] > 1 ) : ?>
								<br><span class="description">
									<?php
									/* translators: %d: number of failed attempts. */
									echo esc_html( sprintf( __( '%d failed attempts in a row.', 'advercio-news-portal-theme' ), $state['failures'] ) );
									?>
								</span>
							<?php endif; ?>
						<?php else : ?>
							<?php esc_html_e( 'None', 'advercio-news-portal-theme' ); ?>
						<?php endif; ?>
					</td>
				</tr>
			</tbody>
		</table>
		<div class="anp-social-actions">
			<?php foreach ( array( 'refresh' => __( 'Refresh now', 'advercio-news-portal-theme' ), 'test' => __( 'Test connection', 'advercio-news-portal-theme' ) ) as $do => $label ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advercio_np_social_action' ); ?>
					<input type="hidden" name="action" value="advercio_np_social_action">
					<input type="hidden" name="source" value="<?php echo esc_attr( $source ); ?>">
					<input type="hidden" name="do" value="<?php echo esc_attr( $do ); ?>">
					<?php submit_button( $label, 'refresh' === $do ? 'primary' : 'secondary', 'submit', false, 'refresh' === $do && ! advercio_np_social_enabled( $source ) ? array( 'disabled' => 'disabled' ) : array() ); ?>
				</form>
			<?php endforeach; ?>
		</div>
		<?php if ( ! advercio_np_social_enabled( $source ) ) : ?>
			<p class="description"><?php esc_html_e( '“Refresh now” is available once automatic fetching is switched on. “Test connection” works at any time and does not change what the homepage shows.', 'advercio-news-portal-theme' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Shared fields: enable, interval and the fallback (max age) setting.
 *
 * @param string $source   Source key.
 * @param array  $settings Settings.
 * @param string $label    "Enable" label.
 */
function advercio_np_social_common_fields( $source, $settings, $label ) {
	$name = ADVERCIO_NP_SOCIAL_OPTION . '[' . $source . ']';
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Automatic fetching', 'advercio-news-portal-theme' ); ?></th>
		<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( $settings['enabled'] ); ?>> <?php echo esc_html( $label ); ?></label></td>
	</tr>
	<tr>
		<th scope="row"><label for="anp-<?php echo esc_attr( $source ); ?>-interval"><?php esc_html_e( 'Check for new content every', 'advercio-news-portal-theme' ); ?></label></th>
		<td>
			<select id="anp-<?php echo esc_attr( $source ); ?>-interval" name="<?php echo esc_attr( $name ); ?>[interval]">
				<?php foreach ( advercio_np_social_intervals() as $minutes ) : ?>
					<option value="<?php echo esc_attr( $minutes ); ?>" <?php selected( (int) $settings['interval'], $minutes ); ?>>
						<?php
						if ( $minutes < 60 ) {
							/* translators: %d: minutes. */
							$anp_label = sprintf( __( '%d minutes', 'advercio-news-portal-theme' ), $minutes );
						} else {
							/* translators: %d: hours. */
							$anp_label = sprintf( _n( '%d hour', '%d hours', $minutes / 60, 'advercio-news-portal-theme' ), $minutes / 60 );
						}
						echo esc_html( $anp_label );
						?>
					</option>
				<?php endforeach; ?>
			</select>
			<p class="description"><?php esc_html_e( 'Recommended: 1 hour. Checks run in the background (WP-Cron) and never slow down visitors.', 'advercio-news-portal-theme' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="anp-<?php echo esc_attr( $source ); ?>-maxage"><?php esc_html_e( 'Fallback', 'advercio-news-portal-theme' ); ?></label></th>
		<td>
			<?php
			printf(
				/* translators: %s: number input. */
				esc_html__( 'If the last successful sync is older than %s days, stop showing the imported item (0 = always show the last successful item).', 'advercio-news-portal-theme' ),
				'<input type="number" class="small-text" min="0" max="365" id="anp-' . esc_attr( $source ) . '-maxage" name="' . esc_attr( $name ) . '[max_age_days]" value="' . esc_attr( (string) (int) $settings['max_age_days'] ) . '">'
			);
			?>
			<p class="description"><?php esc_html_e( 'When nothing has been fetched, fetching is switched off, or the item is hidden, the section shows the WordPress posts exactly as in version 1.0.0. A failed check never removes content that was fetched successfully before.', 'advercio-news-portal-theme' ); ?></p>
		</td>
	</tr>
	<?php
}

/**
 * Render the page.
 */
function advercio_np_social_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tabs = array(
		'youtube'  => __( 'YouTube', 'advercio-news-portal-theme' ),
		'facebook' => __( 'Facebook', 'advercio-news-portal-theme' ),
		'log'      => __( 'Activity log', 'advercio-news-portal-theme' ),
	);
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'youtube'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab selection only.
	$tab  = isset( $tabs[ $tab ] ) ? $tab : 'youtube';

	$notice = get_transient( 'advercio_np_social_notice_' . get_current_user_id() );
	delete_transient( 'advercio_np_social_notice_' . get_current_user_id() );
	?>
	<div class="wrap anp-admin anp-social-admin">
		<h1><?php esc_html_e( 'Advercio Social Media Feeds', 'advercio-news-portal-theme' ); ?> <span class="anp-admin__by"><?php esc_html_e( 'Powered by Advercio', 'advercio-news-portal-theme' ); ?></span></h1>
		<p class="anp-admin__intro"><?php esc_html_e( 'The theme checks your YouTube channel and Facebook Page in the background and shows the newest video in the homepage Video section and the newest Facebook post in the Vishesh (special) section. Visitors never wait for YouTube or Facebook: the homepage always uses the last successful result.', 'advercio-news-portal-theme' ); ?></p>
		<?php settings_errors( ADVERCIO_NP_SOCIAL_OPTION ); ?>
		<?php if ( is_array( $notice ) && 2 === count( $notice ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( 'success' === $notice[0] ? 'success' : 'error' ); ?> is-dismissible"><p><?php echo esc_html( $notice[1] ); ?></p></div>
		<?php endif; ?>

		<nav class="nav-tab-wrapper">
			<?php foreach ( $tabs as $key => $label ) : ?>
				<a class="nav-tab<?php echo $key === $tab ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'themes.php?page=advercio-np-social&tab=' . $key ) ); ?>" <?php echo $key === $tab ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>

		<?php
		if ( 'log' === $tab ) {
			advercio_np_social_render_log();
		} else {
			advercio_np_social_render_status( $tab );
			'youtube' === $tab ? advercio_np_social_render_youtube_form() : advercio_np_social_render_facebook_form();
		}
		?>
	</div>
	<?php
}

/**
 * YouTube settings form.
 */
function advercio_np_social_render_youtube_form() {
	$s       = advercio_np_social_settings( 'youtube' );
	$name    = ADVERCIO_NP_SOCIAL_OPTION . '[youtube]';
	$profile = advercio_np_get_setting( 'social.youtube' );
	?>
	<form method="post" action="options.php" class="anp-social-form">
		<?php settings_fields( 'advercio_np_social_group' ); ?>
		<h2><?php esc_html_e( 'YouTube settings', 'advercio-news-portal-theme' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Uses the channel’s public video feed. No API key or Google Cloud project is needed.', 'advercio-news-portal-theme' ); ?></p>
		<table class="form-table" role="presentation">
			<?php advercio_np_social_common_fields( 'youtube', $s, __( 'Show the newest YouTube video in the homepage Video section', 'advercio-news-portal-theme' ) ); ?>
			<tr>
				<th scope="row"><label for="anp-yt-url"><?php esc_html_e( 'YouTube channel URL', 'advercio-news-portal-theme' ); ?></label></th>
				<td>
					<input type="url" class="regular-text" id="anp-yt-url" name="<?php echo esc_attr( $name ); ?>[channel_url]" value="<?php echo esc_attr( $s['channel_url'] ); ?>" placeholder="<?php echo esc_attr( $profile ? $profile : 'https://www.youtube.com/@ChannelName' ); ?>">
					<p class="description"><?php esc_html_e( 'The address of your channel page, e.g. https://www.youtube.com/@ChannelName or https://www.youtube.com/channel/UC…', 'advercio-news-portal-theme' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="anp-yt-id"><?php esc_html_e( 'Channel ID (optional)', 'advercio-news-portal-theme' ); ?></label></th>
				<td>
					<input type="text" class="regular-text code" id="anp-yt-id" name="<?php echo esc_attr( $name ); ?>[channel_id]" value="<?php echo esc_attr( $s['channel_id'] ); ?>" placeholder="UC…" pattern="UC[A-Za-z0-9_\-]{22}" spellcheck="false">
					<p class="description"><?php esc_html_e( 'Only needed if the channel ID cannot be found from the URL. It starts with “UC”; in YouTube Studio see Settings → Channel → Advanced settings. When set, it is used instead of the URL.', 'advercio-news-portal-theme' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Shorts', 'advercio-news-portal-theme' ); ?></th>
				<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[exclude_shorts]" value="1" <?php checked( $s['exclude_shorts'] ); ?>> <?php esc_html_e( 'Skip YouTube Shorts (vertical videos)', 'advercio-news-portal-theme' ); ?></label></td>
			</tr>
		</table>
		<?php submit_button( __( 'Save YouTube settings', 'advercio-news-portal-theme' ) ); ?>
	</form>
	<?php
}

/**
 * Facebook settings form and setup guide.
 */
function advercio_np_social_render_facebook_form() {
	$s           = advercio_np_social_settings( 'facebook' );
	$name        = ADVERCIO_NP_SOCIAL_OPTION . '[facebook]';
	$has_token   = '' !== advercio_np_social_secret( 'fb_token' );
	$has_secret  = '' !== advercio_np_social_secret( 'fb_app_secret' );
	$const_token = advercio_np_social_secret_is_constant( 'fb_token' );
	$const_secret = advercio_np_social_secret_is_constant( 'fb_app_secret' );
	?>
	<form method="post" action="options.php" class="anp-social-form" autocomplete="off">
		<?php settings_fields( 'advercio_np_social_group' ); ?>
		<h2><?php esc_html_e( 'Facebook settings', 'advercio-news-portal-theme' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Uses the official Meta Graph API. Facebook only allows this with a Page access token from someone who manages the Page; see “How to connect Facebook” below.', 'advercio-news-portal-theme' ); ?></p>
		<table class="form-table" role="presentation">
			<?php advercio_np_social_common_fields( 'facebook', $s, __( 'Show the newest Facebook Page post in the homepage Vishesh section', 'advercio-news-portal-theme' ) ); ?>
			<tr>
				<th scope="row"><label for="anp-fb-url"><?php esc_html_e( 'Facebook Page URL', 'advercio-news-portal-theme' ); ?></label></th>
				<td><input type="url" class="regular-text" id="anp-fb-url" name="<?php echo esc_attr( $name ); ?>[page_url]" value="<?php echo esc_attr( $s['page_url'] ); ?>" placeholder="https://www.facebook.com/YourPage"></td>
			</tr>
			<tr>
				<th scope="row"><label for="anp-fb-id"><?php esc_html_e( 'Facebook Page ID', 'advercio-news-portal-theme' ); ?></label></th>
				<td>
					<input type="text" class="regular-text code" id="anp-fb-id" name="<?php echo esc_attr( $name ); ?>[page_id]" value="<?php echo esc_attr( $s['page_id'] ); ?>" placeholder="102938475610293" spellcheck="false">
					<p class="description"><?php esc_html_e( 'The Page’s number. On the Page: About → Page transparency, or in Meta Business Suite → Settings → Business assets.', 'advercio-news-portal-theme' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="anp-fb-token"><?php esc_html_e( 'Page access token', 'advercio-news-portal-theme' ); ?></label></th>
				<td>
					<?php if ( $const_token ) : ?>
						<p><span class="anp-social-badge anp-social-badge--ok"><?php esc_html_e( 'Set in wp-config.php', 'advercio-news-portal-theme' ); ?></span> <code>ADVERCIO_NP_FB_PAGE_TOKEN</code></p>
					<?php else : ?>
						<input type="password" class="regular-text code" id="anp-fb-token" name="<?php echo esc_attr( $name ); ?>[token_new]" value="" autocomplete="new-password" spellcheck="false" placeholder="<?php echo $has_token ? esc_attr__( 'Saved — leave empty to keep it', 'advercio-news-portal-theme' ) : 'EAA…'; ?>">
						<?php if ( $has_token ) : ?>
							<label class="anp-social-remove"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[token_remove]" value="1"> <?php esc_html_e( 'Remove the saved token', 'advercio-news-portal-theme' ); ?></label>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Stored on the server only and never shown again or sent to visitors. For extra safety you can instead define ADVERCIO_NP_FB_PAGE_TOKEN in wp-config.php.', 'advercio-news-portal-theme' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="anp-fb-secret"><?php esc_html_e( 'App Secret (optional)', 'advercio-news-portal-theme' ); ?></label></th>
				<td>
					<?php if ( $const_secret ) : ?>
						<p><span class="anp-social-badge anp-social-badge--ok"><?php esc_html_e( 'Set in wp-config.php', 'advercio-news-portal-theme' ); ?></span> <code>ADVERCIO_NP_FB_APP_SECRET</code></p>
					<?php else : ?>
						<input type="password" class="regular-text code" id="anp-fb-secret" name="<?php echo esc_attr( $name ); ?>[app_secret_new]" value="" autocomplete="new-password" spellcheck="false" placeholder="<?php echo $has_secret ? esc_attr__( 'Saved — leave empty to keep it', 'advercio-news-portal-theme' ) : ''; ?>">
						<?php if ( $has_secret ) : ?>
							<label class="anp-social-remove"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[app_secret_remove]" value="1"> <?php esc_html_e( 'Remove the saved App Secret', 'advercio-news-portal-theme' ); ?></label>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'If set, every request is signed with appsecret_proof. Recommended; required if “Require App Secret” is on in your Meta app.', 'advercio-news-portal-theme' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="anp-fb-version"><?php esc_html_e( 'Graph API version', 'advercio-news-portal-theme' ); ?></label></th>
				<td>
					<input type="text" class="small-text code" id="anp-fb-version" name="<?php echo esc_attr( $name ); ?>[api_version]" value="<?php echo esc_attr( $s['api_version'] ); ?>" pattern="v[0-9]{1,2}\.[0-9]">
					<p class="description"><?php esc_html_e( 'Meta retires each version about two years after release. If Facebook reports that the version is no longer supported, enter a current version from the Graph API changelog.', 'advercio-news-portal-theme' ); ?></p>
				</td>
			</tr>
		</table>
		<?php submit_button( __( 'Save Facebook settings', 'advercio-news-portal-theme' ) ); ?>
	</form>

	<details class="anp-social-guide">
		<summary><?php esc_html_e( 'How to connect Facebook (step by step)', 'advercio-news-portal-theme' ); ?></summary>
		<ol>
			<li><?php esc_html_e( 'Go to developers.facebook.com → My Apps → Create app. Choose a Business-type app (the use case for managing Pages) and link it to your Business portfolio if asked.', 'advercio-news-portal-theme' ); ?></li>
			<li><?php esc_html_e( 'In the app, add the permissions pages_show_list, pages_read_engagement and pages_read_user_content. While the app is in Development mode these work for people with a role on the app; Meta may require App Review or Business Verification before Live use.', 'advercio-news-portal-theme' ); ?></li>
			<li><?php esc_html_e( 'Open Tools → Graph API Explorer, select your app, choose “Get User Access Token”, tick the three permissions and allow access to your Page. You must have a task on the Page (for example full control or content).', 'advercio-news-portal-theme' ); ?></li>
			<li><?php esc_html_e( 'Exchange it for a long-lived user token (Access Token Debugger → “Extend access token”), then call GET /me/accounts with that token. The access_token next to your Page is the Page access token. A Page token obtained from a long-lived user token does not expire on a schedule.', 'advercio-news-portal-theme' ); ?></li>
			<li><?php esc_html_e( 'Paste the Page ID and the Page access token above (or define ADVERCIO_NP_FB_PAGE_TOKEN in wp-config.php), add the App Secret from App settings → Basic, and save.', 'advercio-news-portal-theme' ); ?></li>
			<li><?php esc_html_e( 'Click “Test connection”. It reads the Page name and its newest posts without changing what the homepage shows.', 'advercio-news-portal-theme' ); ?></li>
			<li><?php esc_html_e( 'Switch on automatic fetching, save, and click “Refresh now”. The newest post appears in the Vishesh section.', 'advercio-news-portal-theme' ); ?></li>
		</ol>
		<p><strong><?php esc_html_e( 'Token renewal:', 'advercio-news-portal-theme' ); ?></strong> <?php esc_html_e( 'The token stops working if the person who created it loses their Page role, changes their Facebook password, removes the app, or if Meta invalidates it. A short-lived token from the Explorer expires within hours, so always use the Page token from step 4. When the token stops working, this page shows “token expired/not valid”, the homepage keeps the last post, and you repeat steps 3–5.', 'advercio-news-portal-theme' ); ?></p>
	</details>
	<?php
}

/**
 * Activity log tab.
 */
function advercio_np_social_render_log() {
	$log = get_option( 'advercio_np_social_log', array() );
	?>
	<h2><?php esc_html_e( 'Activity log', 'advercio-news-portal-theme' ); ?></h2>
	<p class="description"><?php esc_html_e( 'The last 50 synchronisations, tests and errors. Access tokens are never written to this log.', 'advercio-news-portal-theme' ); ?></p>
	<?php if ( ! $log ) : ?>
		<p><?php esc_html_e( 'No activity yet.', 'advercio-news-portal-theme' ); ?></p>
		<?php
		return;
	endif;
	?>
	<table class="widefat striped anp-social-log">
		<thead><tr><th><?php esc_html_e( 'Time', 'advercio-news-portal-theme' ); ?></th><th><?php esc_html_e( 'Source', 'advercio-news-portal-theme' ); ?></th><th><?php esc_html_e( 'Result', 'advercio-news-portal-theme' ); ?></th><th><?php esc_html_e( 'Details', 'advercio-news-portal-theme' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( $log as $entry ) : ?>
				<tr>
					<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $entry['time'] ) ); ?></td>
					<td><?php echo esc_html( 'youtube' === $entry['source'] ? 'YouTube' : 'Facebook' ); ?></td>
					<td><span class="anp-social-badge anp-social-badge--<?php echo 'error' === $entry['level'] ? 'error' : 'ok'; ?>"><?php echo 'error' === $entry['level'] ? esc_html__( 'Error', 'advercio-news-portal-theme' ) : esc_html__( 'OK', 'advercio-news-portal-theme' ); ?></span></td>
					<td><?php echo esc_html( $entry['message'] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}
