<?php
/**
 * Customizer class for the appearance customizer (loaded only inside the
 * Customizer, where WP_Customize_* classes exist).
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Number / size control with separate desktop, tablet and phone values.
 */
class Advercio_NP_Customize_Size_Control extends WP_Customize_Control {

	/**
	 * Control type.
	 *
	 * @var string
	 */
	public $type = 'advercio_np_size';

	/**
	 * Unit shown after the field.
	 *
	 * @var string
	 */
	public $unit = '';

	/**
	 * Original theme value(s), shown as a hint.
	 *
	 * @var string
	 */
	public $original = '';

	/**
	 * Device when the value applies to one device only.
	 *
	 * @var string
	 */
	public $device_only = '';

	/**
	 * Render.
	 */
	protected function render_content() {
		$labels = array(
			'desktop' => __( 'Desktop', 'advercio-news-portal-theme' ),
			'tablet'  => __( 'Tablet', 'advercio-news-portal-theme' ),
			'mobile'  => __( 'Phone', 'advercio-news-portal-theme' ),
		);
		$multi  = count( $this->settings ) > 1;
		?>
		<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
		<?php if ( $this->description ) : ?>
			<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
		<?php endif; ?>
		<div class="anp-size<?php echo $multi ? ' anp-size--responsive' : ''; ?>">
			<?php foreach ( $this->settings as $device => $setting ) : ?>
				<?php
				$input_id = '_customize-input-' . $this->id . '-' . $device;
				$show     = $multi ? $labels[ $device ] : ( $this->device_only && isset( $labels[ $this->device_only ] ) ? $labels[ $this->device_only ] : '' );
				?>
				<div class="anp-size__row" data-device="<?php echo esc_attr( $multi ? $device : $this->device_only ); ?>">
					<?php if ( $show ) : ?>
						<label class="anp-size__device" for="<?php echo esc_attr( $input_id ); ?>">
							<span class="dashicons dashicons-<?php echo esc_attr( array( 'desktop' => 'desktop', 'tablet' => 'tablet', 'mobile' => 'smartphone' )[ $multi ? $device : $this->device_only ] ); ?>" aria-hidden="true"></span>
							<?php echo esc_html( $show ); ?>
						</label>
					<?php else : ?>
						<label class="screen-reader-text" for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $this->label ); ?></label>
					<?php endif; ?>
					<input type="number" id="<?php echo esc_attr( $input_id ); ?>" placeholder="<?php esc_attr_e( 'default', 'advercio-news-portal-theme' ); ?>" <?php $this->input_attrs(); ?> <?php $this->link( $device ); ?>>
					<?php if ( $this->unit ) : ?>
						<span class="anp-size__unit"><?php echo esc_html( $this->unit ); ?></span>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
			<div class="anp-size__foot">
				<?php if ( '' !== $this->original ) : ?>
					<span class="anp-size__orig">
						<?php
						/* translators: %s: original value(s). */
						echo esc_html( sprintf( __( 'Original: %s', 'advercio-news-portal-theme' ), $this->original . ( $this->unit && 'em' !== $this->unit ? ' ' . $this->unit : '' ) ) );
						?>
					</span>
				<?php endif; ?>
				<button type="button" class="button-link anp-size__reset"><?php esc_html_e( 'Default', 'advercio-news-portal-theme' ); ?></button>
			</div>
		</div>
		<?php
	}
}
