<?php
/**
 * Appearance & layout customizer (v1.2.0): WordPress Customizer integration.
 *
 * Registers the 17 panels with live preview (selective refresh of the
 * generated stylesheet), desktop / tablet / phone values, per-control and
 * per-section resets, presets and accessibility warnings. Settings of the
 * existing News Portal option are bound to the same stored value, never
 * duplicated.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Customizer setting id of an appearance key.
 *
 * @param string $key Stored key.
 * @return string
 */
function advercio_np_ap_setting_id( $key ) {
	return ADVERCIO_NP_APPEARANCE_OPTION . '[' . $key . ']';
}

/**
 * Register panels, sections, settings and controls.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function advercio_np_ap_customize_register( $wp_customize ) {
	require_once ADVERCIO_NP_DIR . '/inc/class-advercio-np-customize-bound-setting.php';
	require_once ADVERCIO_NP_DIR . '/inc/class-advercio-np-customize-size-control.php';
	require_once ADVERCIO_NP_DIR . '/inc/class-advercio-np-customize-action-control.php';

	$schema   = advercio_np_ap_schema();
	$priority = 150;
	foreach ( advercio_np_ap_panels() as $panel_id => $panel ) {
		$wp_customize->add_panel(
			'anp_' . $panel_id,
			array(
				/* translators: %s: panel name. */
				'title'       => sprintf( __( 'Advercio: %s', 'advercio-news-portal-theme' ), $panel['title'] ),
				'description' => $panel['description'],
				'priority'    => $priority++,
				'capability'  => 'custom_css' === $panel_id ? 'edit_css' : 'edit_theme_options',
			)
		);
		$sp = 10;
		foreach ( $panel['sections'] as $section_id => $section_title ) {
			$wp_customize->add_section(
				'anp_' . $section_id,
				array(
					'title'    => $section_title,
					'panel'    => 'anp_' . $panel_id,
					'priority' => $sp,
				)
			);
			$sp += 10;
		}
	}

	// Existing News Portal settings shown here too (same stored value).
	$bp = 1;
	foreach ( advercio_np_ap_bound_settings() as $path => $b ) {
		$id = 'advercio_np_bound_' . str_replace( '.', '__', $path );
		$wp_customize->add_setting(
			new Advercio_NP_Customize_Bound_Setting(
				$wp_customize,
				$id,
				array(
					'path'      => $path,
					'transport' => 'refresh',
				)
			)
		);
		$args = array(
			'label'    => $b['label'],
			'section'  => 'anp_' . $b['section'],
			'settings' => $id,
			'priority' => $bp++,
		);
		if ( 'color' === $b['type'] ) {
			$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, $args ) );
		} else {
			$args['type'] = $b['type'];
			if ( 'number' === $b['type'] ) {
				$args['input_attrs'] = array( 'min' => 0, 'step' => 1 );
			}
			$wp_customize->add_control( $id, $args );
		}
	}

	// Appearance settings.
	$live   = array();
	$order  = 20;
	$keys   = advercio_np_ap_keys();
	foreach ( $schema as $name => $def ) {
		$target = ! empty( $def['alias'] ) ? $def['alias'] : $name;
		if ( ! isset( $schema[ $target ] ) ) {
			continue;
		}
		$devices = array( 'desktop' );
		if ( ! empty( $def['responsive'] ) ) {
			$devices = ! empty( $def['alias_device'] ) ? array( $def['alias_device'] ) : array( 'desktop', 'tablet', 'mobile' );
		}
		$settings = array();
		foreach ( $devices as $device ) {
			$key = advercio_np_ap_stored_key( $name, $device );
			if ( ! isset( $keys[ $key ] ) ) {
				continue;
			}
			$sid = advercio_np_ap_setting_id( $key );
			if ( ! $wp_customize->get_setting( $sid ) ) {
				$markup = ! empty( $def['markup'] );
				$wp_customize->add_setting(
					$sid,
					array(
						'type'              => 'option',
						'capability'        => 'edit_theme_options',
						'default'           => '',
						'transport'         => $markup ? 'refresh' : 'postMessage',
						'sanitize_callback' => static function ( $value ) use ( $keys, $key ) {
							return advercio_np_ap_sanitize_value( $keys[ $key ]['def'], $value );
						},
					)
				);
				if ( ! $markup ) {
					$live[] = $sid;
				}
			}
			$settings[ $device ] = $sid;
		}
		if ( ! $settings ) {
			continue;
		}

		$section = 'anp_' . $def['section'];
		$label   = $def['label'];
		$desc    = isset( $def['description'] ) ? $def['description'] : '';
		$orig    = isset( $def['original'] ) && '' !== $def['original'] ? $def['original'] : '';
		$cid     = 'anp_ctl_' . $name;

		if ( 'color' === $def['type'] ) {
			if ( $orig ) {
				/* translators: %s: original colour. */
				$desc = trim( $desc . ' ' . sprintf( __( 'Original: %s. “Default” returns to it.', 'advercio-news-portal-theme' ), $orig ) );
			}
			$wp_customize->add_control(
				new WP_Customize_Color_Control(
					$wp_customize,
					$cid,
					array(
						'label'       => $label,
						'description' => $desc,
						'section'     => $section,
						'settings'    => $settings['desktop'],
						'priority'    => $order++,
					)
				)
			);
		} elseif ( in_array( $def['type'], array( 'size', 'number' ), true ) ) {
			$wp_customize->add_control(
				new Advercio_NP_Customize_Size_Control(
					$wp_customize,
					$cid,
					array(
						'label'       => $label,
						'description' => $desc,
						'section'     => $section,
						'settings'    => $settings,
						'priority'    => $order++,
						'unit'        => isset( $def['unit'] ) ? $def['unit'] : '',
						'original'    => $orig,
						'input_attrs' => array(
							'min'  => isset( $def['min'] ) ? $def['min'] : '',
							'max'  => isset( $def['max'] ) ? $def['max'] : '',
							'step' => isset( $def['step'] ) ? $def['step'] : 1,
						),
						'device_only' => 1 === count( $settings ) && ! empty( $def['alias_device'] ) ? $def['alias_device'] : ( isset( $def['device'] ) && 'all' !== $def['device'] && empty( $def['responsive'] ) ? $def['device'] : '' ),
					)
				)
			);
		} elseif ( 'select' === $def['type'] ) {
			$wp_customize->add_control(
				$cid,
				array(
					'type'        => 'select',
					'label'       => $label,
					'description' => $desc,
					'section'     => $section,
					'settings'    => $settings['desktop'],
					'choices'     => $def['choices'],
					'priority'    => $order++,
				)
			);
		} elseif ( 'url' === $def['type'] ) {
			$wp_customize->add_control(
				new WP_Customize_Image_Control(
					$wp_customize,
					$cid,
					array(
						'label'       => $label,
						'description' => $desc,
						'section'     => $section,
						'settings'    => $settings['desktop'],
						'priority'    => $order++,
					)
				)
			);
		} elseif ( 'font_file' === $def['type'] ) {
			$wp_customize->add_control(
				new WP_Customize_Upload_Control(
					$wp_customize,
					$cid,
					array(
						'label'       => $label,
						'description' => $desc,
						'section'     => $section,
						'settings'    => $settings['desktop'],
						'mime_type'   => 'font',
						'priority'    => $order++,
					)
				)
			);
		}
	}

	// Section reset buttons.
	foreach ( advercio_np_ap_panels() as $panel_id => $panel ) {
		if ( in_array( $panel_id, array( 'custom_css', 'presets' ), true ) ) {
			continue;
		}
		foreach ( array_keys( $panel['sections'] ) as $section_id ) {
			$wp_customize->add_control(
				new Advercio_NP_Customize_Action_Control(
					$wp_customize,
					'anp_reset_' . $section_id,
					array(
						'section'  => 'anp_' . $section_id,
						'settings' => array(),
						'priority' => 999,
						'action'   => 'reset-section',
						'label'    => __( 'Reset this section', 'advercio-news-portal-theme' ),
						'description' => __( 'Returns every setting in this section to the original theme design. Nothing is saved until you press Publish.', 'advercio-news-portal-theme' ),
					)
				)
			);
		}
	}

	// Homepage layout manager link.
	$wp_customize->add_control(
		new Advercio_NP_Customize_Action_Control(
			$wp_customize,
			'anp_home_manager',
			array(
				'section'     => 'anp_home_layout',
				'settings'    => array(),
				'priority'    => 1,
				'action'      => 'link',
				'url'         => admin_url( 'themes.php?page=advercio-np-settings#anp-tab-sections' ),
				'label'       => __( 'Open the Homepage Layout manager', 'advercio-news-portal-theme' ),
				'description' => __( 'Show or hide sections, drag them into a new order, and set each section’s title, subtitle, devices, article count, layout, width, background, spacing, columns, thumbnail position and heading style.', 'advercio-news-portal-theme' ),
			)
		)
	);

	// Custom CSS (advanced, edit_css capability, stored separately).
	$wp_customize->add_setting(
		ADVERCIO_NP_CUSTOM_CSS_OPTION,
		array(
			'type'              => 'option',
			'capability'        => 'edit_css',
			'default'           => '',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'advercio_np_sanitize_custom_css',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Code_Editor_Control(
			$wp_customize,
			'anp_custom_css',
			array(
				'label'       => __( 'Custom CSS', 'advercio-news-portal-theme' ),
				'description' => __( 'Advanced: loaded after all theme styles. Only CSS is accepted — HTML and scripts are removed. Mistakes here can break the layout; remove the CSS to undo them.', 'advercio-news-portal-theme' ),
				'section'     => 'anp_custom_css',
				'settings'    => ADVERCIO_NP_CUSTOM_CSS_OPTION,
				'code_type'   => 'text/css',
				'input_attrs' => array( 'aria-describedby' => 'anp-custom-css-help' ),
			)
		)
	);

	// Presets and backup.
	$wp_customize->add_control(
		new Advercio_NP_Customize_Action_Control(
			$wp_customize,
			'anp_presets',
			array(
				'section'     => 'anp_presets_apply',
				'settings'    => array(),
				'action'      => 'presets',
				'label'       => __( 'Component presets', 'advercio-news-portal-theme' ),
				'description' => __( 'A preset changes only the settings of its component. You can keep editing afterwards; nothing is saved until you press Publish.', 'advercio-news-portal-theme' ),
			)
		)
	);
	$wp_customize->add_control(
		new Advercio_NP_Customize_Action_Control(
			$wp_customize,
			'anp_backup_link',
			array(
				'section'     => 'anp_presets_backup',
				'settings'    => array(),
				'action'      => 'link',
				'url'         => admin_url( 'admin.php?page=advercio-np-presets' ),
				'label'       => __( 'Open Presets & Backup', 'advercio-news-portal-theme' ),
				'description' => __( 'Export or import a JSON file, keep backups, restore an earlier configuration and save your own presets.', 'advercio-news-portal-theme' ),
			)
		)
	);

	// Live preview: re-render the generated stylesheet.
	if ( isset( $wp_customize->selective_refresh ) ) {
		$wp_customize->selective_refresh->add_partial(
			'advercio_np_appearance_css',
			array(
				'selector'            => '#advercio-np-appearance-css',
				'settings'            => $live,
				'container_inclusive' => false,
				'fallback_refresh'    => true,
				'render_callback'     => static function () {
					echo wp_strip_all_tags( advercio_np_ap_generate_css( advercio_np_appearance_values( true ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitised CSS.
				},
			)
		);
	}
}
add_action( 'customize_register', 'advercio_np_ap_customize_register' );

/**
 * Controls script and styles.
 */
function advercio_np_ap_customize_controls_assets() {
	wp_enqueue_style( 'advercio-np-customizer', ADVERCIO_NP_URI . '/assets/css/customizer.css', array(), advercio_np_asset_version( 'assets/css/customizer.css' ) );
	wp_enqueue_script( 'advercio-np-customizer', ADVERCIO_NP_URI . '/assets/js/customizer-controls.js', array( 'customize-controls', 'jquery' ), advercio_np_asset_version( 'assets/js/customizer-controls.js' ), true );

	$schema   = advercio_np_ap_schema();
	$sections = array();
	$warn     = array();
	$orig     = array();
	foreach ( advercio_np_ap_keys() as $key => $k ) {
		$sections[ 'anp_' . $k['def']['section'] ][] = advercio_np_ap_setting_id( $key );
		if ( ! empty( $k['def']['warn'] ) ) {
			$warn[ advercio_np_ap_setting_id( $key ) ] = $k['def']['warn'];
		}
		if ( 'color' === $k['def']['type'] && ! empty( $k['def']['original'] ) ) {
			$orig[ $key ] = $k['def']['original'];
		}
	}
	// Alias controls live in other sections: reset them there too.
	foreach ( $schema as $name => $def ) {
		if ( empty( $def['alias'] ) ) {
			continue;
		}
		$devices = ! empty( $def['responsive'] ) ? ( ! empty( $def['alias_device'] ) ? array( $def['alias_device'] ) : array( 'desktop', 'tablet', 'mobile' ) ) : array( 'desktop' );
		foreach ( $devices as $device ) {
			$sections[ 'anp_' . $def['section'] ][] = advercio_np_ap_setting_id( advercio_np_ap_stored_key( $name, $device ) );
		}
	}
	$presets = array();
	foreach ( advercio_np_ap_presets() as $group => $p ) {
		$choices = array();
		foreach ( $p['choices'] as $cid => $c ) {
			$values = array();
			foreach ( $c['values'] as $k => $v ) {
				$values[ advercio_np_ap_setting_id( $k ) ] = $v;
			}
			$choices[ $cid ] = array( 'label' => $c['label'], 'values' => $values );
		}
		$presets[ $group ] = array( 'label' => $p['label'], 'choices' => $choices );
	}
	$pairs = array();
	foreach ( advercio_np_ap_contrast_pairs() as $pair ) {
		$pairs[] = array(
			'fg'    => 0 === strpos( $pair[0], 'design.' ) ? 'advercio_np_bound_' . str_replace( '.', '__', $pair[0] ) : advercio_np_ap_setting_id( $pair[0] ),
			'bg'    => 0 === strpos( $pair[1], 'design.' ) ? 'advercio_np_bound_' . str_replace( '.', '__', $pair[1] ) : advercio_np_ap_setting_id( $pair[1] ),
			'fgo'   => advercio_np_ap_effective_color( $pair[0], array() ),
			'bgo'   => advercio_np_ap_effective_color( $pair[1], array() ),
			'label' => $pair[2],
			'min'   => $pair[3],
		);
	}

	wp_localize_script(
		'advercio-np-customizer',
		'advercioNPCustomizer',
		array(
			'sections' => $sections,
			'warn'     => $warn,
			'presets'  => $presets,
			'contrast' => $pairs,
			'i18n'     => array(
				'confirmReset'  => __( 'Return every setting in this section to the original theme design?', 'advercio-news-portal-theme' ),
				/* translators: %s: preset name. */
				'confirmPreset' => __( 'Apply the “%s” preset? It replaces your custom values for this component (other settings are not touched).', 'advercio-news-portal-theme' ),
				/* translators: 1: what is checked, 2: ratio, 3: minimum. */
				'contrast'      => __( '%1$s: contrast %2$s : 1 is below the recommended %3$s : 1.', 'advercio-news-portal-theme' ),
				'apply'         => __( 'Apply', 'advercio-news-portal-theme' ),
				'desktop'       => __( 'Desktop', 'advercio-news-portal-theme' ),
				'tablet'        => __( 'Tablet', 'advercio-news-portal-theme' ),
				'mobile'        => __( 'Phone', 'advercio-news-portal-theme' ),
				'cssProblem'    => __( 'Check your CSS: the numbers of “{” and “}” do not match.', 'advercio-news-portal-theme' ),
				'cssMarkup'     => __( 'HTML tags are not allowed in CSS and will be removed when you publish.', 'advercio-news-portal-theme' ),
			),
		)
	);
}
add_action( 'customize_controls_enqueue_scripts', 'advercio_np_ap_customize_controls_assets' );

/**
 * Preview script: instant custom CSS preview.
 */
function advercio_np_ap_customize_preview_assets() {
	wp_add_inline_script(
		'customize-preview',
		"(function(api){api('" . esc_js( ADVERCIO_NP_CUSTOM_CSS_OPTION ) . "',function(s){s.bind(function(css){var el=document.getElementById('advercio-np-custom-css');if(el){el.textContent=String(css||'').replace(/</g,'');}});});})(wp.customize);"
	);
}
add_action( 'customize_preview_init', 'advercio_np_ap_customize_preview_assets' );

/**
 * Flush the CSS cache once the Customizer has saved.
 */
function advercio_np_ap_customize_saved() {
	advercio_np_appearance_values( true );
	advercio_np_ap_flush_css();
}
add_action( 'customize_save_after', 'advercio_np_ap_customize_saved' );
