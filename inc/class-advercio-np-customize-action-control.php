<?php
/**
 * Customizer class for the appearance customizer (loaded only inside the
 * Customizer, where WP_Customize_* classes exist).
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Buttons and links without a setting: section reset, presets, links.
 */
class Advercio_NP_Customize_Action_Control extends WP_Customize_Control {

	/**
	 * Control type.
	 *
	 * @var string
	 */
	public $type = 'advercio_np_action';

	/**
	 * Action: reset-section | presets | link.
	 *
	 * @var string
	 */
	public $action = '';

	/**
	 * Link URL.
	 *
	 * @var string
	 */
	public $url = '';

	/**
	 * Render.
	 */
	protected function render_content() {
		if ( 'link' === $this->action ) {
			?>
			<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<a class="button" href="<?php echo esc_url( $this->url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $this->label ); ?> <span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'advercio-news-portal-theme' ); ?></span></a>
			<?php
			return;
		}
		if ( 'presets' === $this->action ) {
			?>
			<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<div class="anp-presets">
				<?php foreach ( advercio_np_ap_presets() as $group => $p ) : ?>
					<?php $sel = 'anp-preset-' . $group; ?>
					<div class="anp-presets__row">
						<label for="<?php echo esc_attr( $sel ); ?>"><?php echo esc_html( $p['label'] ); ?></label>
						<select id="<?php echo esc_attr( $sel ); ?>" data-anp-preset-group="<?php echo esc_attr( $group ); ?>">
							<?php foreach ( $p['choices'] as $cid => $c ) : ?>
								<option value="<?php echo esc_attr( $cid ); ?>"><?php echo esc_html( $c['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<button type="button" class="button" data-anp-preset-apply="<?php echo esc_attr( $group ); ?>"><?php esc_html_e( 'Apply', 'advercio-news-portal-theme' ); ?></button>
					</div>
				<?php endforeach; ?>
			</div>
			<?php
			return;
		}
		?>
		<div class="anp-reset">
			<button type="button" class="button anp-reset__btn" data-anp-reset-section="<?php echo esc_attr( $this->section ); ?>"><?php echo esc_html( $this->label ); ?></button>
			<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
		</div>
		<?php
	}
}
