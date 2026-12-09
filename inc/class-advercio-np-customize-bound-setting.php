<?php
/**
 * Customizer class for the appearance customizer (loaded only inside the
 * Customizer, where WP_Customize_* classes exist).
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * A Customizer setting bound to one value of the existing News Portal option
 * (ADVERCIO_NP_OPTION). Saving merges into the full, sanitised settings so
 * no other value — notably unchecked checkboxes elsewhere — is touched.
 */
class Advercio_NP_Customize_Bound_Setting extends WP_Customize_Setting {

	/**
	 * Setting type.
	 *
	 * @var string
	 */
	public $type = 'advercio_np_bound';

	/**
	 * Dotted path inside the option, e.g. design.navy.
	 *
	 * @var string
	 */
	public $path = '';

	/**
	 * Previewed values, path => value.
	 *
	 * @var array
	 */
	protected static $previewed = array();

	/**
	 * Field definition from the settings schema.
	 *
	 * @return array|null
	 */
	protected function field() {
		list( $section, $field ) = array_pad( explode( '.', $this->path, 2 ), 2, '' );
		$schema                  = advercio_np_settings_schema();
		return isset( $schema[ $section ]['fields'][ $field ] ) ? $schema[ $section ]['fields'][ $field ] : null;
	}

	/**
	 * Current value.
	 *
	 * @return mixed
	 */
	public function value() {
		$value = advercio_np_get_setting( $this->path );
		$field = $this->field();
		if ( $field && 'checkbox' === $field['type'] ) {
			return (bool) $value;
		}
		return $value;
	}

	/**
	 * Sanitise against the settings schema.
	 *
	 * @param mixed $value Raw value.
	 * @return mixed
	 */
	public function sanitize( $value ) {
		$field = $this->field();
		if ( ! $field ) {
			return null;
		}
		return advercio_np_sanitize_field( $field, $value );
	}

	/**
	 * Preview: override the value through the advercio_np_setting filter.
	 *
	 * @return bool
	 */
	public function preview() {
		if ( $this->is_previewed ) {
			return true;
		}
		$value = $this->post_value( null );
		if ( null === $value ) {
			return false;
		}
		$this->is_previewed               = true;
		self::$previewed[ $this->path ] = $value;
		if ( ! has_filter( 'advercio_np_setting', array( __CLASS__, 'filter_setting' ) ) ) {
			add_filter( 'advercio_np_setting', array( __CLASS__, 'filter_setting' ), 5, 2 );
		}
		return true;
	}

	/**
	 * Apply previewed values (also inside parent arrays such as "design").
	 *
	 * @param mixed  $value Value.
	 * @param string $path  Path.
	 * @return mixed
	 */
	public static function filter_setting( $value, $path ) {
		foreach ( self::$previewed as $p => $v ) {
			if ( $p === $path ) {
				return $v;
			}
			if ( 0 === strpos( $p, $path . '.' ) && is_array( $value ) ) {
				$ref = &$value;
				foreach ( explode( '.', substr( $p, strlen( $path ) + 1 ) ) as $seg ) {
					if ( ! is_array( $ref ) ) {
						$ref = array();
					}
					$ref = &$ref[ $seg ];
				}
				$ref = $v;
				unset( $ref );
			}
		}
		return $value;
	}

	/**
	 * Save into the full option.
	 *
	 * @param mixed $value Sanitised value.
	 * @return bool
	 */
	protected function update( $value ) {
		$all                    = advercio_np_settings( true );
		list( $section, $field ) = explode( '.', $this->path, 2 );
		if ( ! isset( $all[ $section ] ) || ! is_array( $all[ $section ] ) ) {
			return false;
		}
		$all[ $section ][ $field ] = $value;
		update_option( ADVERCIO_NP_OPTION, advercio_np_sanitize_settings( $all ) );
		advercio_np_settings( true );
		return true;
	}
}
