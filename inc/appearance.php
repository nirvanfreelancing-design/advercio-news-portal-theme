<?php
/**
 * Appearance & layout customizer (v1.2.0): stored values, sanitisation,
 * CSS generation, caching and front-end output.
 *
 * Values live in their own option (ADVERCIO_NP_APPEARANCE_OPTION) as a flat
 * key → value map that only ever holds keys declared in the schema. An empty
 * map produces no CSS at all, so the original design is untouched until an
 * administrator changes something.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

define( 'ADVERCIO_NP_APPEARANCE_OPTION', 'advercio_np_appearance' );
define( 'ADVERCIO_NP_CUSTOM_CSS_OPTION', 'advercio_np_custom_css' );
define( 'ADVERCIO_NP_APPEARANCE_CACHE', 'advercio_np_appearance_css' );

/**
 * Device media queries. Devices never cascade into each other.
 *
 * @return array<string,string>
 */
function advercio_np_ap_media() {
	return array(
		'desktop' => '(min-width: 1024px)',
		'tablet'  => '(min-width: 768px) and (max-width: 1023px)',
		'mobile'  => '(max-width: 767px)',
	);
}

/* -------------------------------------------------------------------------
 * Values
 * ---------------------------------------------------------------------- */

/**
 * All stored appearance values (only non-empty, known keys).
 *
 * @param bool $refresh Re-read the option.
 * @return array<string,string>
 */
function advercio_np_appearance_values( $refresh = false ) {
	static $values = null;
	if ( null === $values || $refresh || is_customize_preview() ) {
		$stored = get_option( ADVERCIO_NP_APPEARANCE_OPTION, array() );
		$values = is_array( $stored ) ? $stored : array();
	}
	/**
	 * Filter the appearance values (used by the Customizer preview).
	 *
	 * @param array $values Key => value.
	 */
	return apply_filters( 'advercio_np_appearance_values', $values );
}

/**
 * One appearance value.
 *
 * @param string $key    Stored key (e.g. 'body_size' or 'body_size_mobile').
 * @param string $device Optional device suffix: '', 'tablet', 'mobile'.
 * @return string '' = theme default.
 */
function advercio_np_ap( $key, $device = '' ) {
	$values = advercio_np_appearance_values();
	$key    = $device && 'desktop' !== $device ? $key . '_' . $device : $key;
	return isset( $values[ $key ] ) ? (string) $values[ $key ] : '';
}

/**
 * Every storable key with its definition and device.
 * Alias settings share the stored value of their target and are skipped.
 *
 * @return array<string,array{def:array,base:string,device:string}>
 */
function advercio_np_ap_keys() {
	static $keys = null;
	if ( null !== $keys ) {
		return $keys;
	}
	$keys = array();
	foreach ( advercio_np_ap_schema() as $base => $def ) {
		if ( ! empty( $def['alias'] ) ) {
			continue;
		}
		if ( ! empty( $def['responsive'] ) ) {
			$keys[ $base ]             = array( 'def' => $def, 'base' => $base, 'device' => 'desktop' );
			$keys[ $base . '_tablet' ] = array( 'def' => $def, 'base' => $base, 'device' => 'tablet' );
			$keys[ $base . '_mobile' ] = array( 'def' => $def, 'base' => $base, 'device' => 'mobile' );
		} else {
			$keys[ $base ] = array( 'def' => $def, 'base' => $base, 'device' => isset( $def['device'] ) ? $def['device'] : 'all' );
		}
	}
	return $keys;
}

/**
 * The stored key a (possibly alias) control edits for a device.
 *
 * @param string $setting Schema key.
 * @param string $device  desktop | tablet | mobile.
 * @return string
 */
function advercio_np_ap_stored_key( $setting, $device = 'desktop' ) {
	$schema = advercio_np_ap_schema();
	if ( ! isset( $schema[ $setting ] ) ) {
		return '';
	}
	$def    = $schema[ $setting ];
	$target = ! empty( $def['alias'] ) ? $def['alias'] : $setting;
	if ( ! empty( $def['alias_device'] ) ) {
		$device = $def['alias_device'];
	}
	if ( empty( $def['responsive'] ) || 'desktop' === $device ) {
		return $target;
	}
	return $target . '_' . $device;
}

/* -------------------------------------------------------------------------
 * Sanitisation
 * ---------------------------------------------------------------------- */

/**
 * Whether a URL points to this site (its uploads or theme folder).
 *
 * @param string $url URL.
 * @return bool
 */
function advercio_np_ap_is_local_url( $url ) {
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! $host ) {
		return false;
	}
	$hosts = array( wp_parse_url( home_url(), PHP_URL_HOST ), wp_parse_url( site_url(), PHP_URL_HOST ) );
	$up    = wp_get_upload_dir();
	if ( ! empty( $up['baseurl'] ) ) {
		$hosts[] = wp_parse_url( $up['baseurl'], PHP_URL_HOST );
	}
	return in_array( strtolower( $host ), array_map( 'strtolower', array_filter( $hosts ) ), true );
}

/**
 * Sanitise one value against its definition.
 *
 * @param array $def   Setting definition.
 * @param mixed $value Raw value.
 * @return string '' when invalid or empty (= theme default).
 */
function advercio_np_ap_sanitize_value( $def, $value ) {
	if ( is_array( $value ) || is_object( $value ) || null === $value ) {
		return '';
	}
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	switch ( $def['type'] ) {
		case 'color':
			$c = sanitize_hex_color( $value );
			return $c ? strtoupper( $c ) : '';

		case 'size':
		case 'number':
			$value = str_replace( ',', '.', $value );
			if ( ! is_numeric( $value ) ) {
				return '';
			}
			$n = (float) $value;
			if ( isset( $def['min'] ) && $n < $def['min'] ) {
				$n = (float) $def['min'];
			}
			if ( isset( $def['max'] ) && $n > $def['max'] ) {
				$n = (float) $def['max'];
			}
			// Trim to at most 3 decimals without trailing zeros.
			$out = rtrim( rtrim( number_format( $n, 3, '.', '' ), '0' ), '.' );
			return '-0' === $out ? '0' : $out;

		case 'select':
			return isset( $def['choices'] ) && array_key_exists( $value, $def['choices'] ) ? $value : '';

		case 'url':
		case 'font_file':
			$url = esc_url_raw( $value, array( 'http', 'https' ) );
			if ( ! $url || ! advercio_np_ap_is_local_url( $url ) || preg_match( '/["\'()\\\\\s<>]/', $url ) ) {
				return '';
			}
			if ( 'font_file' === $def['type'] && ! preg_match( '/\.woff2?$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
				return '';
			}
			if ( 'url' === $def['type'] && ! preg_match( '/\.(jpe?g|png|gif|webp|avif|svg)$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
				return '';
			}
			return $url;

		case 'text':
			return sanitize_text_field( $value );
	}
	return '';
}

/**
 * Sanitise a whole appearance map: unknown keys are dropped, empty values
 * are removed so they fall back to the theme default.
 *
 * @param mixed $input Raw map.
 * @return array<string,string>
 */
function advercio_np_ap_sanitize( $input ) {
	$out = array();
	if ( ! is_array( $input ) ) {
		return $out;
	}
	$keys = advercio_np_ap_keys();
	// While the Customizer previews (not saves), WordPress sanitises the whole
	// option and reads one key back: a cleared value must stay present as ''.
	$keep_empty = is_customize_preview() && ! did_action( 'customize_save' );
	foreach ( $input as $key => $value ) {
		$key = (string) $key;
		if ( ! isset( $keys[ $key ] ) ) {
			continue;
		}
		$clean = advercio_np_ap_sanitize_value( $keys[ $key ]['def'], $value );
		if ( '' !== $clean || $keep_empty ) {
			$out[ $key ] = $clean;
		}
	}
	ksort( $out );
	return $out;
}

/**
 * Register the options so they are sanitised however they are saved.
 */
function advercio_np_ap_register_settings() {
	register_setting(
		'advercio_np_appearance',
		ADVERCIO_NP_APPEARANCE_OPTION,
		array(
			'type'              => 'object',
			'sanitize_callback' => 'advercio_np_ap_sanitize',
			'default'           => array(),
			'show_in_rest'      => false,
		)
	);
	register_setting(
		'advercio_np_appearance',
		ADVERCIO_NP_CUSTOM_CSS_OPTION,
		array(
			'type'              => 'string',
			'sanitize_callback' => 'advercio_np_sanitize_custom_css',
			'default'           => '',
			'show_in_rest'      => false,
		)
	);
}
add_action( 'init', 'advercio_np_ap_register_settings' );

/**
 * Save appearance values (merging into the stored map).
 *
 * @param array $changes Key => value ('' removes the key).
 * @param bool  $replace Replace the whole map instead of merging.
 * @return array The stored map.
 */
function advercio_np_ap_save( $changes, $replace = false ) {
	$current = $replace ? array() : (array) get_option( ADVERCIO_NP_APPEARANCE_OPTION, array() );
	foreach ( (array) $changes as $k => $v ) {
		$current[ $k ] = $v;
	}
	$clean = advercio_np_ap_sanitize( $current );
	update_option( ADVERCIO_NP_APPEARANCE_OPTION, $clean, true );
	advercio_np_appearance_values( true );
	return $clean;
}

/**
 * Validate custom CSS: plain CSS only, never markup or scripts.
 *
 * @param mixed $css Raw CSS.
 * @return string
 */
function advercio_np_sanitize_custom_css( $css ) {
	if ( ! is_string( $css ) ) {
		return '';
	}
	$css = wp_check_invalid_utf8( $css );
	$css = str_replace( "\0", '', $css );
	if ( strlen( $css ) > 60000 ) {
		$css = substr( $css, 0, 60000 );
	}
	// Markup (e.g. a closing </style>) is never valid in a stylesheet.
	if ( false !== strpos( $css, '<' ) ) {
		$css = wp_strip_all_tags( $css );
		$css = str_replace( '<', '', $css );
	}
	// Legacy script vectors in CSS.
	$css = preg_replace( '/expression\s*\(|javascript\s*:|vbscript\s*:|-moz-binding|behavior\s*:/i', '/* removed */', $css );
	return trim( $css );
}

/**
 * Problems in custom CSS worth telling the administrator about.
 *
 * @param string $css CSS.
 * @return string[]
 */
function advercio_np_custom_css_problems( $css ) {
	$problems = array();
	if ( substr_count( $css, '{' ) !== substr_count( $css, '}' ) ) {
		$problems[] = __( 'The numbers of “{” and “}” do not match: some rules may be ignored by browsers.', 'advercio-news-portal-theme' );
	}
	if ( substr_count( preg_replace( '/[^\/*]/', '', $css ), '/*' ) !== substr_count( $css, '*/' ) ) {
		$problems[] = __( 'A comment (/* … */) is not closed.', 'advercio-news-portal-theme' );
	}
	if ( preg_match( '/@import/i', $css ) ) {
		$problems[] = __( '@import loads another file and slows the page down; paste the CSS itself instead.', 'advercio-news-portal-theme' );
	}
	return $problems;
}

/* -------------------------------------------------------------------------
 * CSS generation
 * ---------------------------------------------------------------------- */

/**
 * CSS value for a setting value (adds the unit).
 *
 * @param array  $def   Definition.
 * @param string $value Sanitised value.
 * @return string
 */
function advercio_np_ap_css_value( $def, $value ) {
	if ( in_array( $def['type'], array( 'size', 'number' ), true ) ) {
		return $value . ( isset( $def['unit'] ) ? $def['unit'] : '' );
	}
	return $value;
}

/**
 * Add declarations to a device bucket.
 *
 * @param array  $buckets  Buckets (by reference).
 * @param string $device   all | desktop | tablet | mobile.
 * @param string $selector Selector (may start with '@desktop ' / '@mobile ').
 * @param string $decls    Declarations without braces.
 */
function advercio_np_ap_add( &$buckets, $device, $selector, $decls ) {
	foreach ( array( 'desktop', 'tablet', 'mobile' ) as $d ) {
		if ( false !== strpos( $selector, '@' . $d . ' ' ) ) {
			$device   = $d;
			$selector = str_replace( '@' . $d . ' ', '', $selector );
		}
	}
	$selector = trim( $selector );
	if ( '' === $selector || '' === trim( $decls ) ) {
		return;
	}
	if ( ! isset( $buckets[ $device ][ $selector ] ) ) {
		$buckets[ $device ][ $selector ] = array();
	}
	$buckets[ $device ][ $selector ][] = rtrim( trim( $decls ), ';' );
}

/**
 * Generate the appearance CSS for a value map.
 *
 * @param array|null $values Values (null = stored values).
 * @return string Minified CSS ('' when nothing is customised).
 */
function advercio_np_ap_generate_css( $values = null ) {
	$values  = null === $values ? advercio_np_appearance_values() : $values;
	$keys    = advercio_np_ap_keys();
	$buckets = array( 'all' => array(), 'desktop' => array(), 'tablet' => array(), 'mobile' => array() );
	$extra   = '';

	foreach ( $values as $key => $value ) {
		if ( ! isset( $keys[ $key ] ) || '' === (string) $value ) {
			continue;
		}
		$def    = $keys[ $key ]['def'];
		$device = $keys[ $key ]['device'];
		if ( ! empty( $def['rules'] ) ) {
			$v = advercio_np_ap_css_value( $def, (string) $value );
			foreach ( $def['rules'] as $rule ) {
				$tpl = isset( $rule[2] ) ? $rule[2] : '{v}';
				advercio_np_ap_add( $buckets, $device, $rule[0], $rule[1] . ':' . str_replace( '{v}', $v, $tpl ) );
			}
		}
		if ( ! empty( $def['css'][ $value ] ) ) {
			foreach ( $def['css'][ $value ] as $selector => $decls ) {
				advercio_np_ap_add( $buckets, $device, $selector, $decls );
			}
		}
	}

	// Fonts.
	$fonts   = advercio_np_ap_fonts();
	$stack   = static function ( $k ) use ( $fonts ) {
		return isset( $fonts[ $k ] ) ? $fonts[ $k ]['stack'] : '';
	};
	$primary = isset( $values['font_primary'] ) ? $values['font_primary'] : '';
	$hindi   = isset( $values['font_hindi'] ) ? $values['font_hindi'] : '';
	$english = isset( $values['font_english'] ) ? $values['font_english'] : '';
	$second  = isset( $values['font_secondary'] ) ? $values['font_secondary'] : '';
	if ( $primary || $hindi || $english ) {
		$base = $hindi ? $stack( $hindi ) : ( $primary ? $stack( $primary ) : '' );
		if ( ! $base ) {
			$base = '"Noto Sans Devanagari", "Nirmala UI", "Mangal", "Kohinoor Devanagari", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif';
		}
		$body = $english ? advercio_np_ap_stack_lead( $stack( $english ) ) . ', ' . $base : $base;
		advercio_np_ap_add( $buckets, 'all', ':root', '--anp-font:' . $body );
	}
	if ( $second ) {
		$head = $english && 'custom' !== $second ? advercio_np_ap_stack_lead( $stack( $english ) ) . ', ' . $stack( $second ) : $stack( $second );
		advercio_np_ap_add( $buckets, 'all', '.anp-card__title, .anp-slide__title, .anp-section-head__title, .anp-article__title, .anp-brand__title, .anp-widget__title, .anp-sidebar .wp-block-heading, .anp-sidebar .wp-block-search__label, .entry-content h2, .entry-content h3', 'font-family:' . $head );
	}
	$uses_custom = in_array( 'custom', array( $primary, $hindi, $english, $second ), true );
	if ( $uses_custom && ! empty( $values['font_file'] ) ) {
		$format = preg_match( '/\.woff2$/i', $values['font_file'] ) ? 'woff2' : 'woff';
		$extra .= '@font-face{font-family:"Advercio Custom";font-display:swap;src:url("' . $values['font_file'] . '") format("' . $format . '")}';
	}

	// Background image wins over the gradient.
	if ( ! empty( $values['bg_image'] ) && isset( $buckets['all']['body'] ) ) {
		$buckets['all']['body'] = array_values(
			array_filter(
				$buckets['all']['body'],
				static function ( $d ) {
					return 0 !== strpos( $d, 'background-image:linear-gradient' );
				}
			)
		);
	}

	// Mobile drawer animations.
	if ( ! empty( $values['mobile_menu_anim'] ) ) {
		$extra .= '@keyframes anp-drawer-slide{from{transform:translateX(' . ( isset( $values['mobile_menu_style'] ) && 'right' === $values['mobile_menu_style'] ? '' : '-' ) . '100%)}to{transform:none}}@keyframes anp-drawer-fade{from{opacity:0}to{opacity:1}}';
	}

	// Per-section styling from the Homepage Layout manager.
	advercio_np_ap_sections_css( $buckets );

	$css = $extra . advercio_np_ap_bucket_css( $buckets['all'] );
	if ( '' !== $css || array_filter( $buckets ) ) {
		// Overflow protection for customised designs: long menus wrap to a
		// second row, dropdowns and branding never push the page sideways.
		$css = advercio_np_ap_guard_css() . $css;
	}
	foreach ( advercio_np_ap_media() as $device => $query ) {
		$inner = advercio_np_ap_bucket_css( $buckets[ $device ] );
		if ( '' !== $inner ) {
			$css .= '@media ' . $query . '{' . $inner . '}';
		}
	}

	/**
	 * Filter the generated appearance CSS.
	 *
	 * @param string $css    CSS.
	 * @param array  $values Values.
	 */
	return (string) apply_filters( 'advercio_np_appearance_css', $css, $values );
}

/**
 * Families of a stack without the generic fallbacks (so a stack can lead
 * another one).
 *
 * @param string $stack Font stack.
 * @return string
 */
function advercio_np_ap_stack_lead( $stack ) {
	$generic = array( 'serif', 'sans-serif', 'system-ui', 'monospace', '-apple-system' );
	$parts   = array_filter(
		array_map( 'trim', explode( ',', $stack ) ),
		static function ( $f ) use ( $generic ) {
			return ! in_array( $f, $generic, true );
		}
	);
	return implode( ', ', $parts );
}

/**
 * Serialise one bucket.
 *
 * @param array $bucket selector => declarations[].
 * @return string
 */
function advercio_np_ap_bucket_css( $bucket ) {
	$css = '';
	foreach ( $bucket as $selector => $decls ) {
		$css .= $selector . '{' . implode( ';', $decls ) . '}';
	}
	return $css;
}

/**
 * Homepage sections with their stable keys (index in the stored list).
 *
 * @return array<int,array>
 */
function advercio_np_ap_home_sections() {
	$items = (array) advercio_np_get_setting( 'sections.items', array() );
	$out   = array();
	foreach ( $items as $k => $row ) {
		if ( is_array( $row ) ) {
			$out[ (int) $k ] = $row;
		}
	}
	return $out;
}

/**
 * CSS for the per-section options of the Homepage Layout manager.
 *
 * @param array $buckets Buckets (by reference).
 */
function advercio_np_ap_sections_css( &$buckets ) {
	foreach ( advercio_np_ap_home_sections() as $k => $row ) {
		$sel = '.anp-hs-' . $k;
		if ( isset( $row['spacing_top'] ) && is_numeric( $row['spacing_top'] ) ) {
			advercio_np_ap_add( $buckets, 'all', $sel, 'margin-top:' . (int) $row['spacing_top'] . 'px' );
		}
		if ( isset( $row['spacing_bottom'] ) && is_numeric( $row['spacing_bottom'] ) ) {
			advercio_np_ap_add( $buckets, 'all', $sel, 'margin-bottom:' . (int) $row['spacing_bottom'] . 'px' );
		}
		$bg = ! empty( $row['bg_color'] ) ? sanitize_hex_color( $row['bg_color'] ) : '';
		if ( $bg ) {
			advercio_np_ap_add( $buckets, 'all', $sel, 'background:' . $bg );
			advercio_np_ap_add( $buckets, 'all', '.anp-home-grid > ' . $sel, 'padding:14px;border-radius:var(--anp-radius)' );
		}
		if ( ! empty( $row['heading_style'] ) && 'theme' !== $row['heading_style'] ) {
			$styles = advercio_np_ap_heading_css( $sel . ' ' );
			if ( 'original' === $row['heading_style'] ) {
				// Undo a global heading style for this section only.
				$styles['original'] = array( $sel . ' .anp-section-head' => 'border:0;border-bottom:1px solid #E6E1DC;padding-left:0;background:none', $sel . ' .anp-section-head__title' => 'color:var(--anp-red);box-shadow:none', $sel . ' .anp-section-head__icon' => 'display:inline-flex' );
			}
			if ( ! empty( $styles[ $row['heading_style'] ] ) ) {
				foreach ( $styles[ $row['heading_style'] ] as $s => $d ) {
					advercio_np_ap_add( $buckets, 'all', $s, $d );
				}
			}
		}
		if ( ! empty( $row['columns'] ) && in_array( (int) $row['columns'], array( 1, 2, 3, 4 ), true ) ) {
			advercio_np_ap_add( $buckets, 'desktop', $sel . ' .anp-block__list--grid, ' . $sel . ' .anp-special__grid', 'grid-template-columns:repeat(' . (int) $row['columns'] . ',minmax(0,1fr))' );
		}
		if ( ! empty( $row['image_position'] ) ) {
			if ( 'right' === $row['image_position'] ) {
				advercio_np_ap_add( $buckets, 'all', $sel . ' .anp-card--row > .anp-card__media', 'order:2' );
			} elseif ( 'none' === $row['image_position'] ) {
				advercio_np_ap_add( $buckets, 'all', $sel . ' .anp-card--row', 'grid-template-columns:minmax(0,1fr)' );
				advercio_np_ap_add( $buckets, 'all', $sel . ' .anp-card--row > .anp-card__media', 'display:none' );
			}
		}
		if ( ! empty( $row['content_width'] ) && is_numeric( $row['content_width'] ) ) {
			advercio_np_ap_add( $buckets, 'desktop', $sel . '.anp-band > .anp-container, ' . $sel . ' > .anp-container, .anp-container' . $sel, 'max-width:' . (int) $row['content_width'] . 'px' );
		}
	}
}

/* -------------------------------------------------------------------------
 * Cache & output
 * ---------------------------------------------------------------------- */

/**
 * Fingerprint of everything the CSS depends on.
 *
 * @param array $values Values.
 * @return string
 */
function advercio_np_ap_fingerprint( $values ) {
	$sections = array();
	foreach ( advercio_np_ap_home_sections() as $k => $row ) {
		$sections[ $k ] = array_intersect_key( $row, array_flip( array( 'spacing_top', 'spacing_bottom', 'bg_color', 'heading_style', 'columns', 'image_position', 'content_width' ) ) );
	}
	return md5( ADVERCIO_NP_VERSION . '|' . wp_json_encode( $values ) . '|' . wp_json_encode( array_filter( $sections ) ) );
}

/**
 * The CSS for the current request: cached, regenerated only when a value,
 * a homepage section option or the theme version changes.
 *
 * @return string
 */
function advercio_np_appearance_css() {
	$values  = advercio_np_appearance_values();
	$preview = is_customize_preview();
	$hash    = advercio_np_ap_fingerprint( $values );
	if ( ! $preview ) {
		$cache = get_option( ADVERCIO_NP_APPEARANCE_CACHE );
		if ( is_array( $cache ) && isset( $cache['hash'], $cache['css'] ) && $cache['hash'] === $hash ) {
			return (string) $cache['css'];
		}
	}
	$css = advercio_np_ap_generate_css( $values );
	if ( ! $preview ) {
		update_option( ADVERCIO_NP_APPEARANCE_CACHE, array( 'hash' => $hash, 'css' => $css ), true );
	}
	return $css;
}

/**
 * Drop the cached CSS.
 */
function advercio_np_ap_flush_css() {
	delete_option( ADVERCIO_NP_APPEARANCE_CACHE );
}
foreach ( array( 'update_option_' . ADVERCIO_NP_APPEARANCE_OPTION, 'add_option_' . ADVERCIO_NP_APPEARANCE_OPTION, 'update_option_' . ADVERCIO_NP_OPTION, 'switch_theme' ) as $advercio_np_ap_hook ) {
	add_action( $advercio_np_ap_hook, 'advercio_np_ap_flush_css' );
}
unset( $advercio_np_ap_hook );

/**
 * Print the appearance CSS and custom CSS after the theme stylesheets.
 */
function advercio_np_print_appearance_css() {
	$css = advercio_np_appearance_css();
	// Always present in the Customizer so live preview has a target.
	if ( '' !== $css || is_customize_preview() ) {
		echo '<style id="advercio-np-appearance-css">' . wp_strip_all_tags( $css ) . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated from sanitised, schema-validated values; tags stripped.
	}
	$custom = (string) get_option( ADVERCIO_NP_CUSTOM_CSS_OPTION, '' );
	/** This filter is documented in inc/appearance.php */
	$custom = (string) apply_filters( 'advercio_np_custom_css', $custom );
	if ( '' !== $custom || is_customize_preview() ) {
		echo '<style id="advercio-np-custom-css">' . str_replace( '<', '', wp_strip_all_tags( $custom ) ) . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitised CSS; markup removed.
	}
}
add_action( 'wp_head', 'advercio_np_print_appearance_css', 101 );

/* -------------------------------------------------------------------------
 * Markup changes driven by appearance settings
 * ---------------------------------------------------------------------- */

/**
 * Body classes for behaviour handled in theme.js.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function advercio_np_ap_body_class( $classes ) {
	if ( 'hide' === advercio_np_ap( 'header_scroll' ) ) {
		$classes[] = 'anp-hide-on-scroll';
	}
	return $classes;
}
add_filter( 'body_class', 'advercio_np_ap_body_class' );

/**
 * Lazy loading switch.
 *
 * @param bool $enabled Whether lazy loading is enabled.
 * @return bool
 */
function advercio_np_ap_lazy_loading( $enabled ) {
	return 'off' === advercio_np_ap( 'media_lazy' ) ? false : $enabled;
}
add_filter( 'wp_lazy_loading_enabled', 'advercio_np_ap_lazy_loading' );

/**
 * Remove the theme's own loading="lazy" when lazy loading is off.
 *
 * @param array $attr Image attributes.
 * @return array
 */
function advercio_np_ap_image_attributes( $attr ) {
	if ( 'off' === advercio_np_ap( 'media_lazy' ) && isset( $attr['loading'] ) && 'lazy' === $attr['loading'] ) {
		unset( $attr['loading'] );
	}
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'advercio_np_ap_image_attributes', 20 );

/**
 * Current homepage section (set while it renders).
 *
 * @param array|null $section Section to set, or null to read.
 * @param bool       $clear   Clear.
 * @return array|null
 */
function advercio_np_ap_current_section( $section = null, $clear = false ) {
	static $current = null;
	if ( $clear ) {
		$current = null;
	} elseif ( null !== $section ) {
		$current = $section;
	}
	return $current;
}

/**
 * Start rendering a homepage section: remember it and buffer its markup so
 * the per-section classes can be added to its outer element.
 *
 * @param array $section Section.
 */
function advercio_np_ap_before_section( $section ) {
	advercio_np_ap_current_section( $section );
	ob_start();
}
add_action( 'advercio_np_before_home_section', 'advercio_np_ap_before_section', 1 );

/**
 * Classes for a homepage section.
 *
 * @param array $section Section.
 * @return string
 */
function advercio_np_ap_section_classes( $section ) {
	$classes = array();
	if ( isset( $section['_key'] ) ) {
		$classes[] = 'anp-hs-' . (int) $section['_key'];
	}
	if ( ! empty( $section['show_on'] ) && in_array( $section['show_on'], array( 'desktop', 'mobile' ), true ) ) {
		$classes[] = 'anp-only-' . $section['show_on'];
	}
	return implode( ' ', $classes );
}

/**
 * Finish a homepage section: add its classes to the first element.
 *
 * @param array $section Section.
 */
function advercio_np_ap_after_section( $section ) {
	$html    = (string) ob_get_clean();
	$classes = advercio_np_ap_section_classes( $section );
	if ( $classes && '' !== trim( $html ) ) {
		$html = preg_replace( '/class="/', 'class="' . esc_attr( $classes ) . ' ', $html, 1 );
	}
	advercio_np_ap_current_section( null, true );
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the section template's own escaped output.
}
add_action( 'advercio_np_after_home_section', 'advercio_np_ap_after_section', 99 );

/**
 * Section heading icon override for the Video and Vishesh sections.
 *
 * @param string $icon Icon name.
 * @return string
 */
function advercio_np_ap_heading_icon( $icon ) {
	$section = advercio_np_ap_current_section();
	if ( ! $section || empty( $section['type'] ) ) {
		return $icon;
	}
	$map = array( 'video' => 'video_icon', 'special' => 'special_icon' );
	if ( ! isset( $map[ $section['type'] ] ) ) {
		return $icon;
	}
	$choice = advercio_np_ap( $map[ $section['type'] ] );
	if ( 'none' === $choice ) {
		return '';
	}
	return $choice ? $choice : $icon;
}
add_filter( 'advercio_np_section_heading_icon', 'advercio_np_ap_heading_icon' );

/**
 * Section subtitle (homepage manager) printed under the heading.
 *
 * @return string
 */
function advercio_np_ap_section_subtitle() {
	$section = advercio_np_ap_current_section();
	return $section && ! empty( $section['subtitle'] ) ? (string) $section['subtitle'] : '';
}

/* -------------------------------------------------------------------------
 * Warnings (accessibility & usability) — never change the user's choice
 * ---------------------------------------------------------------------- */

/**
 * Relative luminance of a hex colour.
 *
 * @param string $hex #RGB or #RRGGBB.
 * @return float|null
 */
function advercio_np_ap_luminance( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( ! preg_match( '/^[0-9a-f]{6}$/i', $hex ) ) {
		return null;
	}
	$rgb = array();
	foreach ( array( 0, 2, 4 ) as $i ) {
		$c     = hexdec( substr( $hex, $i, 2 ) ) / 255;
		$rgb[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
	}
	return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
}

/**
 * WCAG contrast ratio of two colours.
 *
 * @param string $a Colour.
 * @param string $b Colour.
 * @return float|null
 */
function advercio_np_ap_contrast( $a, $b ) {
	$la = advercio_np_ap_luminance( $a );
	$lb = advercio_np_ap_luminance( $b );
	if ( null === $la || null === $lb ) {
		return null;
	}
	return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
}

/**
 * Effective colour of a key (custom value, else the original colour).
 *
 * @param string $key    Appearance key or design.* path.
 * @param array  $values Values.
 * @return string
 */
function advercio_np_ap_effective_color( $key, $values ) {
	if ( 0 === strpos( $key, 'design.' ) ) {
		return (string) advercio_np_get_setting( $key );
	}
	if ( ! empty( $values[ $key ] ) ) {
		return $values[ $key ];
	}
	$schema = advercio_np_ap_schema();
	if ( 'bg_color' === $key && ! empty( $values['color_desktop_page_bg'] ) ) {
		return $values['color_desktop_page_bg'];
	}
	return isset( $schema[ $key ]['original'] ) && '' !== $schema[ $key ]['original'] ? $schema[ $key ]['original'] : ( in_array( $key, array( 'widget_bg', 'bg_color' ), true ) ? '#FFFFFF' : '' );
}

/**
 * Warnings for a value map.
 *
 * @param array|null $values Values (null = stored).
 * @return array<int,array{key:string,message:string}>
 */
function advercio_np_ap_warnings( $values = null ) {
	$values = null === $values ? advercio_np_appearance_values() : $values;
	$keys   = advercio_np_ap_keys();
	$out    = array();
	foreach ( $values as $key => $value ) {
		if ( ! isset( $keys[ $key ] ) || empty( $keys[ $key ]['def']['warn'] ) ) {
			continue;
		}
		$w   = $keys[ $key ]['def']['warn'];
		$hit = ( isset( $w['below'] ) && is_numeric( $value ) && (float) $value < $w['below'] )
			|| ( isset( $w['above'] ) && is_numeric( $value ) && (float) $value > $w['above'] )
			|| ( isset( $w['value'] ) && $value === $w['value'] );
		if ( $hit ) {
			$out[] = array(
				'key'     => $key,
				'message' => $keys[ $key ]['def']['label'] . ( 'desktop' !== $keys[ $key ]['device'] && 'all' !== $keys[ $key ]['device'] ? ' (' . $keys[ $key ]['device'] . ')' : '' ) . ': ' . $w['message'],
			);
		}
	}
	foreach ( advercio_np_ap_contrast_pairs() as $pair ) {
		list( $fg, $bg, $label, $min ) = $pair;
		if ( empty( $values[ $fg ] ) && empty( $values[ $bg ] ) && 0 !== strpos( $fg, 'design.' ) ) {
			continue; // Original pairs were checked when the theme was designed.
		}
		if ( 0 === strpos( $fg, 'design.' ) && empty( $values[ $bg ] ) ) {
			continue;
		}
		$ratio = advercio_np_ap_contrast( advercio_np_ap_effective_color( $fg, $values ), advercio_np_ap_effective_color( $bg, $values ) );
		if ( null !== $ratio && $ratio < $min ) {
			$out[] = array(
				'key'     => ! empty( $values[ $fg ] ) ? $fg : $bg,
				/* translators: 1: what is checked, 2: contrast ratio, 3: recommended minimum. */
				'message' => sprintf( __( '%1$s: contrast %2$s : 1 is below the recommended %3$s : 1. Some visitors may not be able to read it.', 'advercio-news-portal-theme' ), $label, number_format_i18n( $ratio, 2 ), number_format_i18n( $min, 1 ) ),
			);
		}
	}
	return $out;
}

/**
 * Homepage sections as stored, each tagged with its stable key so the
 * per-section styling survives disabled sections being skipped.
 *
 * @return array<int,array>
 */
function advercio_np_keyed_sections() {
	$out = array();
	foreach ( advercio_np_ap_home_sections() as $k => $row ) {
		$row['_key'] = $k;
		$out[ $k ]   = $row;
	}
	return $out;
}

/**
 * Whether video cards show their title over the video (theme default) or
 * below it (Appearance → News Sections → Video section → card layout).
 *
 * @param bool $pair The video sits beside the Vishesh section (v1.2.0).
 * @return bool
 */
function advercio_np_ap_video_overlay( $pair = false ) {
	$layout = advercio_np_ap( 'video_layout' );
	if ( 'below' === $layout || 'overlay' === $layout ) {
		return 'overlay' === $layout;
	}
	// Theme default: title over the video, or below it when the video sits
	// beside the Vishesh featured card, so both columns have the same structure.
	return ! $pair;
}

/**
 * Allow .woff / .woff2 uploads for administrators who may edit the theme's
 * appearance (used by Typography → Uploaded font file).
 *
 * @param array $mimes Allowed mime types.
 * @return array
 */
function advercio_np_ap_font_mimes( $mimes ) {
	if ( current_user_can( 'edit_theme_options' ) ) {
		$mimes['woff']  = 'font/woff';
		$mimes['woff2'] = 'font/woff2';
	}
	return $mimes;
}
add_filter( 'upload_mimes', 'advercio_np_ap_font_mimes' );

/**
 * Print the loading="lazy" attribute for theme-built <img> tags unless lazy
 * loading is turned off (Images and Media → Lazy loading).
 */
function advercio_np_lazy_attr() {
	if ( 'off' !== advercio_np_ap( 'media_lazy' ) ) {
		echo ' loading="lazy"';
	}
}

/**
 * Overflow protection prepended to every customised design (never to the
 * original design, which needs none).
 *
 * @return string
 */
function advercio_np_ap_guard_css() {
	return '.anp-menu{flex-wrap:wrap}.anp-primary-nav{overflow-x:clip}.anp-menu .sub-menu{max-width:calc(100vw - 2 * var(--anp-gutter))}.anp-brand,.anp-brand__text,.anp-masthead__inner > *{min-width:0}.anp-brand__title,.anp-brand__tagline{overflow-wrap:anywhere}.anp-layout > *,.anp-layout--sidebar > *,.anp-article > *{min-width:0}.anp-article,.anp-card__title,.anp-widget{overflow-wrap:break-word}@media (max-width: 767px){.anp-brand__tagline{overflow:hidden;text-overflow:ellipsis}}';
}
