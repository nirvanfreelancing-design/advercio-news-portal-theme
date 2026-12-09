<?php
/**
 * Appearance & layout customizer (v1.2.0): admin screens.
 *
 * Advercio Theme → Theme Customizer: a dashboard of the 17 panels (each opens
 * in the WordPress Customizer with live preview), warnings and per-panel
 * resets. Advercio Theme → Presets & Backup: JSON export / import, backups,
 * restore and saved presets. Imports accept known appearance keys only,
 * are sanitised exactly like the Customizer, never contain code, and are
 * applied only after the administrator confirms.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

define( 'ADVERCIO_NP_AP_BACKUPS', 'advercio_np_appearance_backups' );
define( 'ADVERCIO_NP_AP_PRESETS', 'advercio_np_appearance_presets' );

/**
 * Register the menu.
 */
function advercio_np_ap_admin_menu() {
	add_menu_page(
		__( 'Advercio Theme', 'advercio-news-portal-theme' ),
		__( 'Advercio Theme', 'advercio-news-portal-theme' ),
		'edit_theme_options',
		'advercio-np-theme',
		'advercio_np_ap_render_dashboard',
		'dashicons-admin-appearance',
		61
	);
	add_submenu_page( 'advercio-np-theme', __( 'Theme Customizer', 'advercio-news-portal-theme' ), __( 'Theme Customizer', 'advercio-news-portal-theme' ), 'edit_theme_options', 'advercio-np-theme', 'advercio_np_ap_render_dashboard' );
	add_submenu_page( 'advercio-np-theme', __( 'Presets & Backup', 'advercio-news-portal-theme' ), __( 'Presets & Backup', 'advercio-news-portal-theme' ), 'edit_theme_options', 'advercio-np-presets', 'advercio_np_ap_render_presets' );
	add_submenu_page( 'advercio-np-theme', __( 'News Portal Settings', 'advercio-news-portal-theme' ), __( 'News Portal Settings', 'advercio-news-portal-theme' ), 'edit_theme_options', 'themes.php?page=advercio-np-settings' );
	add_submenu_page( 'advercio-np-theme', __( 'Social Media Feeds', 'advercio-news-portal-theme' ), __( 'Social Media Feeds', 'advercio-news-portal-theme' ), 'edit_theme_options', 'themes.php?page=advercio-np-social' );
}
add_action( 'admin_menu', 'advercio_np_ap_admin_menu' );

/**
 * Admin styles for the two screens.
 *
 * @param string $hook Hook suffix.
 */
function advercio_np_ap_admin_assets( $hook ) {
	if ( false === strpos( $hook, 'advercio-np-theme' ) && false === strpos( $hook, 'advercio-np-presets' ) ) {
		return;
	}
	wp_enqueue_style( 'advercio-np-customizer', ADVERCIO_NP_URI . '/assets/css/customizer.css', array(), advercio_np_asset_version( 'assets/css/customizer.css' ) );
}
add_action( 'admin_enqueue_scripts', 'advercio_np_ap_admin_assets' );

/**
 * Customizer URL that opens a panel and returns to the dashboard.
 *
 * @param string $panel Panel id.
 * @return string
 */
function advercio_np_ap_customize_url( $panel ) {
	return add_query_arg(
		array(
			'autofocus[panel]' => 'anp_' . $panel,
			'return'           => rawurlencode( admin_url( 'admin.php?page=advercio-np-theme' ) ),
		),
		admin_url( 'customize.php' )
	);
}

/**
 * Number of customised values per panel.
 *
 * @return array<string,int>
 */
function advercio_np_ap_panel_counts() {
	$counts = array();
	$keys   = advercio_np_ap_keys();
	foreach ( advercio_np_appearance_values() as $key => $v ) {
		if ( isset( $keys[ $key ] ) ) {
			$panel            = $keys[ $key ]['def']['panel'];
			$counts[ $panel ] = isset( $counts[ $panel ] ) ? $counts[ $panel ] + 1 : 1;
		}
	}
	return $counts;
}

/**
 * Admin notice redirect helper.
 *
 * @param string $page   Page slug.
 * @param string $notice Notice code.
 */
function advercio_np_ap_redirect( $page, $notice ) {
	wp_safe_redirect( add_query_arg( array( 'page' => $page, 'anp-notice' => $notice ), admin_url( 'admin.php' ) ) );
	exit;
}

/**
 * Print a notice from the anp-notice query arg.
 */
function advercio_np_ap_notices() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$code     = isset( $_GET['anp-notice'] ) ? sanitize_key( wp_unslash( $_GET['anp-notice'] ) ) : '';
	$messages = array(
		'reset'        => array( 'success', __( 'The panel was reset to the original design. A backup was saved first.', 'advercio-news-portal-theme' ) ),
		'reset-all'    => array( 'success', __( 'All appearance settings were reset to the original design. A backup was saved first.', 'advercio-news-portal-theme' ) ),
		'imported'     => array( 'success', __( 'The settings were imported. A backup of the previous settings was saved first.', 'advercio-news-portal-theme' ) ),
		'cancelled'    => array( 'info', __( 'The import was cancelled. Nothing was changed.', 'advercio-news-portal-theme' ) ),
		'backup'       => array( 'success', __( 'Backup saved.', 'advercio-news-portal-theme' ) ),
		'restored'     => array( 'success', __( 'Backup restored. A backup of the settings before the restore was saved first.', 'advercio-news-portal-theme' ) ),
		'deleted'      => array( 'success', __( 'Deleted.', 'advercio-news-portal-theme' ) ),
		'preset-saved' => array( 'success', __( 'Preset saved.', 'advercio-news-portal-theme' ) ),
		'preset-applied' => array( 'success', __( 'Preset applied. A backup of the previous settings was saved first.', 'advercio-news-portal-theme' ) ),
		'expired'      => array( 'error', __( 'The import confirmation expired. Please upload the file again.', 'advercio-news-portal-theme' ) ),
		'notfound'     => array( 'error', __( 'That item no longer exists.', 'advercio-news-portal-theme' ) ),
	);
	if ( isset( $messages[ $code ] ) ) {
		printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $code ][0] ), esc_html( $messages[ $code ][1] ) );
	}
}

/* -------------------------------------------------------------------------
 * Dashboard
 * ---------------------------------------------------------------------- */

/**
 * Render Advercio Theme → Theme Customizer.
 */
function advercio_np_ap_render_dashboard() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$counts   = advercio_np_ap_panel_counts();
	$warnings = advercio_np_ap_warnings();
	$css      = (string) get_option( ADVERCIO_NP_CUSTOM_CSS_OPTION, '' );
	?>
	<div class="wrap anp-ap">
		<h1><?php esc_html_e( 'Theme Customizer', 'advercio-news-portal-theme' ); ?></h1>
		<?php advercio_np_ap_notices(); ?>
		<p class="anp-ap__intro"><?php esc_html_e( 'Every panel opens in the WordPress Customizer with a live preview on desktop, tablet and phone. Nothing changes on the website until you press Publish there. Empty settings keep the original VSK Awadh design.', 'advercio-news-portal-theme' ); ?></p>

		<?php if ( $warnings ) : ?>
			<div class="notice notice-warning inline anp-ap__warnings">
				<p><strong><?php esc_html_e( 'Readability and usability warnings', 'advercio-news-portal-theme' ); ?></strong> — <?php esc_html_e( 'your choices are kept; please check them.', 'advercio-news-portal-theme' ); ?></p>
				<ul>
					<?php foreach ( $warnings as $w ) : ?>
						<li><?php echo esc_html( $w['message'] ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<?php foreach ( advercio_np_custom_css_problems( $css ) as $problem ) : ?>
			<div class="notice notice-warning inline"><p><?php echo esc_html( __( 'Custom CSS:', 'advercio-news-portal-theme' ) . ' ' . $problem ); ?></p></div>
		<?php endforeach; ?>

		<div class="anp-ap__grid">
			<?php foreach ( advercio_np_ap_panels() as $panel => $p ) : ?>
				<?php
				$n = 'custom_css' === $panel ? ( '' !== $css ? 1 : 0 ) : ( isset( $counts[ $panel ] ) ? $counts[ $panel ] : 0 );
				if ( 'custom_css' === $panel && ! current_user_can( 'edit_css' ) ) {
					continue;
				}
				?>
				<div class="anp-ap__card" data-panel="<?php echo esc_attr( $panel ); ?>">
					<h2><?php echo esc_html( $p['title'] ); ?></h2>
					<p><?php echo esc_html( $p['description'] ); ?></p>
					<p class="anp-ap__status">
						<?php
						if ( 'presets' === $panel ) {
							esc_html_e( 'Presets, backups, import and export.', 'advercio-news-portal-theme' );
						} elseif ( $n ) {
							/* translators: %d: number of customised settings. */
							echo esc_html( sprintf( _n( '%d customised setting', '%d customised settings', $n, 'advercio-news-portal-theme' ), $n ) );
						} else {
							esc_html_e( 'Original design', 'advercio-news-portal-theme' );
						}
						?>
					</p>
					<div class="anp-ap__actions">
						<a class="button button-primary" href="<?php echo esc_url( advercio_np_ap_customize_url( $panel ) ); ?>"><?php esc_html_e( 'Customize', 'advercio-news-portal-theme' ); ?></a>
						<?php if ( 'presets' === $panel ) : ?>
							<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=advercio-np-presets' ) ); ?>"><?php esc_html_e( 'Backup & import', 'advercio-news-portal-theme' ); ?></a>
						<?php elseif ( 'homepage' === $panel ) : ?>
							<a class="button" href="<?php echo esc_url( admin_url( 'themes.php?page=advercio-np-settings#anp-tab-sections' ) ); ?>"><?php esc_html_e( 'Homepage manager', 'advercio-news-portal-theme' ); ?></a>
						<?php endif; ?>
						<?php if ( $n && 'presets' !== $panel ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return window.confirm(<?php echo esc_attr( wp_json_encode( __( 'Reset this panel to the original design? A backup is saved first.', 'advercio-news-portal-theme' ) ) ); ?>);">
								<input type="hidden" name="action" value="advercio_np_ap_reset">
								<input type="hidden" name="panel" value="<?php echo esc_attr( $panel ); ?>">
								<?php wp_nonce_field( 'advercio_np_ap_reset' ); ?>
								<button type="submit" class="button-link anp-ap__reset"><?php esc_html_e( 'Reset panel', 'advercio-news-portal-theme' ); ?></button>
							</form>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( $counts || '' !== $css ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="anp-ap__reset-all" onsubmit="return window.confirm(<?php echo esc_attr( wp_json_encode( __( 'Reset ALL appearance settings and custom CSS to the original design? A backup is saved first.', 'advercio-news-portal-theme' ) ) ); ?>);">
				<input type="hidden" name="action" value="advercio_np_ap_reset">
				<input type="hidden" name="panel" value="all">
				<?php wp_nonce_field( 'advercio_np_ap_reset' ); ?>
				<button type="submit" class="button"><?php esc_html_e( 'Reset everything to the original design', 'advercio-news-portal-theme' ); ?></button>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Handle panel / full reset.
 */
function advercio_np_ap_handle_reset() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'advercio-news-portal-theme' ), 403 );
	}
	check_admin_referer( 'advercio_np_ap_reset' );
	$panel = isset( $_POST['panel'] ) ? sanitize_key( wp_unslash( $_POST['panel'] ) ) : '';
	advercio_np_ap_backup_create( __( 'Automatic backup before reset', 'advercio-news-portal-theme' ), true );
	if ( 'all' === $panel ) {
		advercio_np_ap_save( array(), true );
		if ( current_user_can( 'edit_css' ) ) {
			update_option( ADVERCIO_NP_CUSTOM_CSS_OPTION, '' );
		}
		advercio_np_ap_redirect( 'advercio-np-theme', 'reset-all' );
	}
	if ( 'custom_css' === $panel ) {
		if ( current_user_can( 'edit_css' ) ) {
			update_option( ADVERCIO_NP_CUSTOM_CSS_OPTION, '' );
		}
		advercio_np_ap_redirect( 'advercio-np-theme', 'reset' );
	}
	$keys    = advercio_np_ap_keys();
	$changes = array();
	foreach ( advercio_np_appearance_values( true ) as $key => $v ) {
		if ( isset( $keys[ $key ] ) && $keys[ $key ]['def']['panel'] === $panel ) {
			$changes[ $key ] = '';
		}
	}
	advercio_np_ap_save( $changes );
	advercio_np_ap_redirect( 'advercio-np-theme', 'reset' );
}
add_action( 'admin_post_advercio_np_ap_reset', 'advercio_np_ap_handle_reset' );

/* -------------------------------------------------------------------------
 * Backups, export & import
 * ---------------------------------------------------------------------- */

/**
 * Current configuration as a portable array.
 *
 * @return array
 */
function advercio_np_ap_snapshot() {
	$design = (array) advercio_np_get_setting( 'design', array() );
	return array(
		'generator'  => 'advercio-news-portal-theme',
		'type'       => 'appearance',
		'version'    => ADVERCIO_NP_VERSION,
		'created'    => gmdate( 'c' ),
		'appearance' => advercio_np_appearance_values( true ),
		'design'     => $design,
		'custom_css' => (string) get_option( ADVERCIO_NP_CUSTOM_CSS_OPTION, '' ),
	);
}

/**
 * Validate an imported / stored configuration. Only known keys pass; every
 * value is sanitised against the schema.
 *
 * @param mixed $data Decoded JSON.
 * @return array|WP_Error {appearance, design, custom_css, rejected}
 */
function advercio_np_ap_validate_import( $data ) {
	if ( ! is_array( $data ) || ( isset( $data['generator'] ) && 'advercio-news-portal-theme' !== $data['generator'] ) || ! isset( $data['appearance'] ) || ! is_array( $data['appearance'] ) ) {
		return new WP_Error( 'anp_invalid', __( 'This is not an Advercio appearance export file.', 'advercio-news-portal-theme' ) );
	}
	$keys       = advercio_np_ap_keys();
	$appearance = array();
	$rejected   = 0;
	foreach ( $data['appearance'] as $k => $v ) {
		if ( ! is_string( $k ) || ! isset( $keys[ $k ] ) || ! is_scalar( $v ) ) {
			++$rejected;
			continue;
		}
		$clean = advercio_np_ap_sanitize_value( $keys[ $k ]['def'], $v );
		if ( '' === $clean && '' !== trim( (string) $v ) ) {
			++$rejected;
			continue;
		}
		if ( '' !== $clean ) {
			$appearance[ $k ] = $clean;
		}
	}
	$design = array();
	if ( isset( $data['design'] ) && is_array( $data['design'] ) ) {
		$fields = advercio_np_settings_schema()['design']['fields'];
		foreach ( $data['design'] as $k => $v ) {
			if ( ! is_string( $k ) || ! isset( $fields[ $k ] ) || ! is_scalar( $v ) ) {
				++$rejected;
				continue;
			}
			$design[ $k ] = advercio_np_sanitize_field( $fields[ $k ], $v );
		}
	}
	$css = isset( $data['custom_css'] ) && is_string( $data['custom_css'] ) ? $data['custom_css'] : '';
	if ( '' !== $css && advercio_np_sanitize_custom_css( $css ) !== $css ) {
		++$rejected; // Markup or script fragments were removed.
	}
	return array(
		'appearance' => $appearance,
		'design'     => $design,
		'custom_css' => advercio_np_sanitize_custom_css( $css ),
		'rejected'   => $rejected,
	);
}

/**
 * Apply a validated configuration.
 *
 * @param array $clean   From advercio_np_ap_validate_import().
 * @param bool  $replace Replace (true) or merge into the current settings.
 */
function advercio_np_ap_apply( $clean, $replace = true ) {
	advercio_np_ap_save( $clean['appearance'], $replace );
	if ( $clean['design'] ) {
		$all           = advercio_np_settings( true );
		$all['design'] = array_merge( (array) $all['design'], $clean['design'] );
		update_option( ADVERCIO_NP_OPTION, advercio_np_sanitize_settings( $all ) );
		advercio_np_settings( true );
	}
	if ( current_user_can( 'edit_css' ) && ( $replace || '' !== $clean['custom_css'] ) ) {
		update_option( ADVERCIO_NP_CUSTOM_CSS_OPTION, $clean['custom_css'] );
	}
	advercio_np_ap_flush_css();
}

/**
 * Stored backups (newest first).
 *
 * @return array
 */
function advercio_np_ap_backups() {
	$b = get_option( ADVERCIO_NP_AP_BACKUPS, array() );
	return is_array( $b ) ? $b : array();
}

/**
 * Create a backup of the current configuration (at most 10 are kept).
 *
 * @param string $label Label.
 * @param bool   $auto  Automatic (skipped when nothing is customised).
 * @return string Backup id ('' when skipped).
 */
function advercio_np_ap_backup_create( $label, $auto = false ) {
	$snap = advercio_np_ap_snapshot();
	if ( $auto && ! $snap['appearance'] && '' === $snap['custom_css'] ) {
		return '';
	}
	$id      = wp_generate_password( 12, false );
	$backups = advercio_np_ap_backups();
	array_unshift(
		$backups,
		array(
			'id'    => $id,
			'time'  => time(),
			'label' => sanitize_text_field( $label ),
			'auto'  => (bool) $auto,
			'data'  => $snap,
		)
	);
	/**
	 * Filter how many appearance backups are kept.
	 *
	 * @param int $max Maximum.
	 */
	$max = (int) apply_filters( 'advercio_np_appearance_backups_max', 10 );
	update_option( ADVERCIO_NP_AP_BACKUPS, array_slice( $backups, 0, max( 1, $max ) ), false );
	return $id;
}

/**
 * Find a stored item by id.
 *
 * @param string $option Option name.
 * @param string $id     Id.
 * @return array|null
 */
function advercio_np_ap_find( $option, $id ) {
	foreach ( (array) get_option( $option, array() ) as $item ) {
		if ( isset( $item['id'] ) && hash_equals( (string) $item['id'], (string) $id ) ) {
			return $item;
		}
	}
	return null;
}

/**
 * Remove a stored item by id.
 *
 * @param string $option Option name.
 * @param string $id     Id.
 */
function advercio_np_ap_remove( $option, $id ) {
	$items = array_values(
		array_filter(
			(array) get_option( $option, array() ),
			static function ( $item ) use ( $id ) {
				return ! isset( $item['id'] ) || (string) $item['id'] !== (string) $id;
			}
		)
	);
	update_option( $option, $items, false );
}

/**
 * Send a configuration as a JSON download.
 *
 * @param array  $data     Data.
 * @param string $filename File name.
 */
function advercio_np_ap_send_json_file( $data, $filename ) {
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download.
	exit;
}

/**
 * Handle all Presets & Backup actions.
 */
function advercio_np_ap_handle_backup_action() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'advercio-news-portal-theme' ), 403 );
	}
	check_admin_referer( 'advercio_np_ap_backup' );
	$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	$id   = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
	$page = 'advercio-np-presets';

	switch ( $do ) {
		case 'export':
			advercio_np_ap_send_json_file( advercio_np_ap_snapshot(), 'advercio-appearance-' . gmdate( 'Y-m-d' ) . '.json' );
			break;

		case 'backup':
			$label = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
			advercio_np_ap_backup_create( '' !== $label ? $label : __( 'Manual backup', 'advercio-news-portal-theme' ) );
			advercio_np_ap_redirect( $page, 'backup' );
			break;

		case 'download':
			$item = advercio_np_ap_find( ADVERCIO_NP_AP_BACKUPS, $id );
			if ( ! $item ) {
				$item = advercio_np_ap_find( ADVERCIO_NP_AP_PRESETS, $id );
			}
			if ( ! $item ) {
				advercio_np_ap_redirect( $page, 'notfound' );
			}
			advercio_np_ap_send_json_file( $item['data'], 'advercio-appearance-' . gmdate( 'Y-m-d', (int) $item['time'] ) . '-' . sanitize_title( $item['label'] ) . '.json' );
			break;

		case 'restore':
		case 'apply-preset':
			$item = advercio_np_ap_find( 'restore' === $do ? ADVERCIO_NP_AP_BACKUPS : ADVERCIO_NP_AP_PRESETS, $id );
			if ( ! $item ) {
				advercio_np_ap_redirect( $page, 'notfound' );
			}
			$clean = advercio_np_ap_validate_import( $item['data'] );
			if ( is_wp_error( $clean ) ) {
				advercio_np_ap_redirect( $page, 'notfound' );
			}
			advercio_np_ap_backup_create( 'restore' === $do ? __( 'Automatic backup before restore', 'advercio-news-portal-theme' ) : __( 'Automatic backup before applying a preset', 'advercio-news-portal-theme' ), true );
			advercio_np_ap_apply( $clean, true );
			advercio_np_ap_redirect( $page, 'restore' === $do ? 'restored' : 'preset-applied' );
			break;

		case 'delete-backup':
			advercio_np_ap_remove( ADVERCIO_NP_AP_BACKUPS, $id );
			advercio_np_ap_redirect( $page, 'deleted' );
			break;

		case 'delete-preset':
			advercio_np_ap_remove( ADVERCIO_NP_AP_PRESETS, $id );
			advercio_np_ap_redirect( $page, 'deleted' );
			break;

		case 'save-preset':
		case 'backup-to-preset':
			$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
			$data = advercio_np_ap_snapshot();
			if ( 'backup-to-preset' === $do ) {
				$item = advercio_np_ap_find( ADVERCIO_NP_AP_BACKUPS, $id );
				if ( ! $item ) {
					advercio_np_ap_redirect( $page, 'notfound' );
				}
				$data = $item['data'];
				$name = '' !== $name ? $name : $item['label'];
			}
			$presets = (array) get_option( ADVERCIO_NP_AP_PRESETS, array() );
			array_unshift(
				$presets,
				array(
					'id'    => wp_generate_password( 12, false ),
					'time'  => time(),
					'label' => '' !== $name ? $name : __( 'My preset', 'advercio-news-portal-theme' ),
					'data'  => $data,
				)
			);
			update_option( ADVERCIO_NP_AP_PRESETS, array_slice( $presets, 0, 20 ), false );
			advercio_np_ap_redirect( $page, 'preset-saved' );
			break;

		case 'import':
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- file upload checked below.
			$file = isset( $_FILES['file'] ) ? $_FILES['file'] : null;
			$err  = '';
			if ( ! $file || ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
				$err = __( 'No file was uploaded.', 'advercio-news-portal-theme' );
			} elseif ( (int) $file['size'] > 512 * 1024 ) {
				$err = __( 'The file is too large (max. 512 KB).', 'advercio-news-portal-theme' );
			} elseif ( ! preg_match( '/\.json$/i', (string) $file['name'] ) ) {
				$err = __( 'Please choose a .json file exported from this page.', 'advercio-news-portal-theme' );
			}
			$clean = null;
			if ( ! $err ) {
				$raw   = file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local uploaded temp file.
				$data  = json_decode( (string) $raw, true );
				$clean = advercio_np_ap_validate_import( $data );
				if ( is_wp_error( $clean ) ) {
					$err = $clean->get_error_message();
				}
			}
			if ( $err ) {
				set_transient( 'advercio_np_ap_import_error_' . get_current_user_id(), $err, 300 );
				advercio_np_ap_redirect( $page, 'import-error' );
			}
			$token = wp_generate_password( 20, false );
			set_transient( 'advercio_np_ap_import_' . get_current_user_id(), array( 'token' => $token, 'clean' => $clean, 'name' => sanitize_file_name( (string) $file['name'] ) ), 900 );
			wp_safe_redirect( add_query_arg( array( 'page' => $page, 'anp-confirm' => $token ), admin_url( 'admin.php' ) ) );
			exit;

		case 'confirm-import':
			$pending = get_transient( 'advercio_np_ap_import_' . get_current_user_id() );
			$token   = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
			delete_transient( 'advercio_np_ap_import_' . get_current_user_id() );
			if ( ! is_array( $pending ) || ! hash_equals( (string) $pending['token'], $token ) ) {
				advercio_np_ap_redirect( $page, 'expired' );
			}
			if ( empty( $_POST['confirm'] ) ) {
				advercio_np_ap_redirect( $page, 'cancelled' );
			}
			$mode = isset( $_POST['mode'] ) && 'merge' === $_POST['mode'] ? 'merge' : 'replace';
			advercio_np_ap_backup_create( __( 'Automatic backup before import', 'advercio-news-portal-theme' ), true );
			advercio_np_ap_apply( $pending['clean'], 'replace' === $mode );
			advercio_np_ap_redirect( $page, 'imported' );
			break;
	}
	advercio_np_ap_redirect( $page, '' );
}
add_action( 'admin_post_advercio_np_ap_backup', 'advercio_np_ap_handle_backup_action' );

/**
 * A small POST button for the Presets & Backup screen.
 *
 * @param string $task    Action.
 * @param string $label   Button label.
 * @param string $id      Item id.
 * @param string $confirm Confirmation text ('' = none).
 * @param string $css_class Button class.
 */
function advercio_np_ap_action_button( $task, $label, $id = '', $confirm = '', $css_class = 'button' ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="anp-ap__inline"<?php echo $confirm ? ' onsubmit="return window.confirm(' . esc_attr( wp_json_encode( $confirm ) ) . ');"' : ''; ?>>
		<input type="hidden" name="action" value="advercio_np_ap_backup">
		<input type="hidden" name="do" value="<?php echo esc_attr( $task ); ?>">
		<input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>">
		<?php wp_nonce_field( 'advercio_np_ap_backup' ); ?>
		<button type="submit" class="<?php echo esc_attr( $css_class ); ?>"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
}

/**
 * Render Advercio Theme → Presets & Backup.
 */
function advercio_np_ap_render_presets() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$uid     = get_current_user_id();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only; the confirm form carries its own nonce + token.
	$confirm = isset( $_GET['anp-confirm'] ) ? sanitize_text_field( wp_unslash( $_GET['anp-confirm'] ) ) : '';
	$pending = $confirm ? get_transient( 'advercio_np_ap_import_' . $uid ) : false;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$err     = isset( $_GET['anp-notice'] ) && 'import-error' === $_GET['anp-notice'] ? get_transient( 'advercio_np_ap_import_error_' . $uid ) : '';
	$fmt     = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
	?>
	<div class="wrap anp-ap">
		<h1><?php esc_html_e( 'Presets & Backup', 'advercio-news-portal-theme' ); ?></h1>
		<?php advercio_np_ap_notices(); ?>
		<?php if ( $err ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $err ); ?></p></div>
			<?php delete_transient( 'advercio_np_ap_import_error_' . $uid ); ?>
		<?php endif; ?>

		<?php if ( is_array( $pending ) && hash_equals( (string) $pending['token'], $confirm ) ) : ?>
			<?php $c = $pending['clean']; ?>
			<div class="anp-ap__box anp-ap__confirm">
				<h2><?php esc_html_e( 'Confirm import', 'advercio-news-portal-theme' ); ?></h2>
				<ul>
					<li><?php echo esc_html( sprintf( /* translators: %s: file name. */ __( 'File: %s', 'advercio-news-portal-theme' ), $pending['name'] ) ); ?></li>
					<li><?php echo esc_html( sprintf( /* translators: %d: count. */ _n( '%d appearance setting', '%d appearance settings', count( $c['appearance'] ), 'advercio-news-portal-theme' ), count( $c['appearance'] ) ) ); ?></li>
					<li><?php echo esc_html( sprintf( /* translators: %d: count. */ _n( '%d brand colour / width setting', '%d brand colour / width settings', count( $c['design'] ), 'advercio-news-portal-theme' ), count( $c['design'] ) ) ); ?></li>
					<li><?php echo '' !== $c['custom_css'] ? esc_html__( 'Custom CSS included', 'advercio-news-portal-theme' ) : esc_html__( 'No custom CSS', 'advercio-news-portal-theme' ); ?><?php echo '' !== $c['custom_css'] && ! current_user_can( 'edit_css' ) ? ' — ' . esc_html__( 'skipped: your account may not edit CSS', 'advercio-news-portal-theme' ) : ''; ?></li>
					<?php if ( $c['rejected'] ) : ?>
						<li><strong><?php echo esc_html( sprintf( /* translators: %d: count. */ _n( '%d unknown or invalid value was rejected and will not be imported.', '%d unknown or invalid values were rejected and will not be imported.', $c['rejected'], 'advercio-news-portal-theme' ), $c['rejected'] ) ); ?></strong></li>
					<?php endif; ?>
				</ul>
				<p><?php esc_html_e( 'Only appearance settings change. Content, menus, widgets and other WordPress settings are never touched. A backup of the current settings is saved first.', 'advercio-news-portal-theme' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="advercio_np_ap_backup">
					<input type="hidden" name="do" value="confirm-import">
					<input type="hidden" name="token" value="<?php echo esc_attr( $confirm ); ?>">
					<?php wp_nonce_field( 'advercio_np_ap_backup' ); ?>
					<fieldset>
						<label><input type="radio" name="mode" value="replace" checked> <?php esc_html_e( 'Replace all current appearance settings', 'advercio-news-portal-theme' ); ?></label><br>
						<label><input type="radio" name="mode" value="merge"> <?php esc_html_e( 'Merge: change only the settings contained in the file', 'advercio-news-portal-theme' ); ?></label>
					</fieldset>
					<p>
						<button type="submit" name="confirm" value="1" class="button button-primary"><?php esc_html_e( 'Import now', 'advercio-news-portal-theme' ); ?></button>
						<button type="submit" name="cancel" value="1" class="button"><?php esc_html_e( 'Cancel', 'advercio-news-portal-theme' ); ?></button>
					</p>
				</form>
			</div>
		<?php endif; ?>

		<div class="anp-ap__cols">
			<div class="anp-ap__box">
				<h2><?php esc_html_e( 'Export', 'advercio-news-portal-theme' ); ?></h2>
				<p><?php esc_html_e( 'Download the current appearance settings, brand colours and custom CSS as a JSON file. It contains no content and no passwords or access tokens.', 'advercio-news-portal-theme' ); ?></p>
				<?php advercio_np_ap_action_button( 'export', __( 'Download JSON', 'advercio-news-portal-theme' ), '', '', 'button button-primary' ); ?>
			</div>
			<div class="anp-ap__box">
				<h2><?php esc_html_e( 'Import', 'advercio-news-portal-theme' ); ?></h2>
				<p><?php esc_html_e( 'Upload a JSON file exported from this page. You will see a summary and must confirm before anything changes.', 'advercio-news-portal-theme' ); ?></p>
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="advercio_np_ap_backup">
					<input type="hidden" name="do" value="import">
					<?php wp_nonce_field( 'advercio_np_ap_backup' ); ?>
					<label class="screen-reader-text" for="anp-import-file"><?php esc_html_e( 'JSON file', 'advercio-news-portal-theme' ); ?></label>
					<input type="file" id="anp-import-file" name="file" accept=".json,application/json" required>
					<button type="submit" class="button"><?php esc_html_e( 'Upload and review', 'advercio-news-portal-theme' ); ?></button>
				</form>
			</div>
		</div>

		<div class="anp-ap__box">
			<h2><?php esc_html_e( 'Backups', 'advercio-news-portal-theme' ); ?></h2>
			<p><?php esc_html_e( 'The ten newest backups are kept. A backup is made automatically before every reset, import, restore and preset.', 'advercio-news-portal-theme' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="anp-ap__inline">
				<input type="hidden" name="action" value="advercio_np_ap_backup">
				<input type="hidden" name="do" value="backup">
				<?php wp_nonce_field( 'advercio_np_ap_backup' ); ?>
				<label for="anp-backup-label"><?php esc_html_e( 'Name', 'advercio-news-portal-theme' ); ?></label>
				<input type="text" id="anp-backup-label" name="label" maxlength="80" placeholder="<?php esc_attr_e( 'Manual backup', 'advercio-news-portal-theme' ); ?>">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Back up now', 'advercio-news-portal-theme' ); ?></button>
			</form>
			<?php advercio_np_ap_items_table( advercio_np_ap_backups(), 'backup', $fmt ); ?>
		</div>

		<div class="anp-ap__box">
			<h2><?php esc_html_e( 'My presets', 'advercio-news-portal-theme' ); ?></h2>
			<p><?php esc_html_e( 'Save the current configuration under a name and switch back to it later. Ready-made component presets (header, navigation, cards, headings, buttons) are in the Customizer under Presets and Backup.', 'advercio-news-portal-theme' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="anp-ap__inline">
				<input type="hidden" name="action" value="advercio_np_ap_backup">
				<input type="hidden" name="do" value="save-preset">
				<?php wp_nonce_field( 'advercio_np_ap_backup' ); ?>
				<label for="anp-preset-name"><?php esc_html_e( 'Preset name', 'advercio-news-portal-theme' ); ?></label>
				<input type="text" id="anp-preset-name" name="name" maxlength="80" required>
				<button type="submit" class="button"><?php esc_html_e( 'Save current settings as preset', 'advercio-news-portal-theme' ); ?></button>
			</form>
			<?php advercio_np_ap_items_table( (array) get_option( ADVERCIO_NP_AP_PRESETS, array() ), 'preset', $fmt ); ?>
			<p><a class="button" href="<?php echo esc_url( add_query_arg( 'autofocus[panel]', 'anp_presets', admin_url( 'customize.php' ) ) ); ?>"><?php esc_html_e( 'Component presets in the Customizer', 'advercio-news-portal-theme' ); ?></a></p>
		</div>
	</div>
	<?php
}

/**
 * Backups / presets table.
 *
 * @param array  $items Items.
 * @param string $kind  backup | preset.
 * @param string $fmt   Date format.
 */
function advercio_np_ap_items_table( $items, $kind, $fmt ) {
	if ( ! $items ) {
		echo '<p class="description">' . ( 'backup' === $kind ? esc_html__( 'No backups yet.', 'advercio-news-portal-theme' ) : esc_html__( 'No saved presets yet.', 'advercio-news-portal-theme' ) ) . '</p>';
		return;
	}
	?>
	<table class="widefat striped anp-ap__table">
		<thead><tr><th><?php esc_html_e( 'Name', 'advercio-news-portal-theme' ); ?></th><th><?php esc_html_e( 'Date', 'advercio-news-portal-theme' ); ?></th><th><?php esc_html_e( 'Settings', 'advercio-news-portal-theme' ); ?></th><th><?php esc_html_e( 'Actions', 'advercio-news-portal-theme' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( $items as $item ) : ?>
				<?php
				if ( ! isset( $item['id'], $item['data'] ) ) {
					continue;
				}
				$n = isset( $item['data']['appearance'] ) && is_array( $item['data']['appearance'] ) ? count( $item['data']['appearance'] ) : 0;
				?>
				<tr>
					<td><?php echo esc_html( $item['label'] ); ?></td>
					<td><?php echo esc_html( wp_date( $fmt, (int) $item['time'] ) ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $n ) ); ?></td>
					<td class="anp-ap__row-actions">
						<?php
						if ( 'backup' === $kind ) {
							advercio_np_ap_action_button( 'restore', __( 'Restore', 'advercio-news-portal-theme' ), $item['id'], __( 'Restore this backup? The current settings are backed up first.', 'advercio-news-portal-theme' ) );
							advercio_np_ap_action_button( 'download', __( 'Download', 'advercio-news-portal-theme' ), $item['id'] );
							advercio_np_ap_action_button( 'backup-to-preset', __( 'Save as preset', 'advercio-news-portal-theme' ), $item['id'] );
							advercio_np_ap_action_button( 'delete-backup', __( 'Delete', 'advercio-news-portal-theme' ), $item['id'], __( 'Delete this backup?', 'advercio-news-portal-theme' ), 'button-link button-link-delete' );
						} else {
							advercio_np_ap_action_button( 'apply-preset', __( 'Apply', 'advercio-news-portal-theme' ), $item['id'], __( 'Apply this preset? It replaces the current appearance settings, which are backed up first.', 'advercio-news-portal-theme' ) );
							advercio_np_ap_action_button( 'download', __( 'Download', 'advercio-news-portal-theme' ), $item['id'] );
							advercio_np_ap_action_button( 'delete-preset', __( 'Delete', 'advercio-news-portal-theme' ), $item['id'], __( 'Delete this preset?', 'advercio-news-portal-theme' ), 'button-link button-link-delete' );
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}
