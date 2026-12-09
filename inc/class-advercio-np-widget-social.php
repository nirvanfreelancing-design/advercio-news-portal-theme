<?php
/**
 * “Advercio: Social links” sidebar widget.
 *
 * The social profile links configured in News Portal → Social. Nothing is
 * printed when none are configured.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Social links widget.
 */
class Advercio_NP_Widget_Social extends WP_Widget {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'advercio_np_social',
			__( 'Advercio: Social links', 'advercio-news-portal-theme' ),
			array(
				'classname'                   => 'anp-widget--social',
				'description'                 => __( 'Links to the social profiles set in News Portal settings.', 'advercio-news-portal-theme' ),
				'customize_selective_refresh' => true,
				'show_instance_in_rest'       => true,
			)
		);
	}

	/**
	 * Output.
	 *
	 * @param array $args     Sidebar args.
	 * @param array $instance Settings.
	 */
	public function widget( $args, $instance ) {
		if ( ! advercio_np_social_links() ) {
			return;
		}
		$i     = wp_parse_args( $instance, array( 'title' => __( 'हमसे जुड़ें', 'advercio-news-portal-theme' ), 'text' => '' ) );
		$title = apply_filters( 'widget_title', $i['title'], $instance, $this->id_base );

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme-registered wrapper.
		if ( '' !== trim( (string) $title ) ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme-registered wrapper.
		}
		if ( '' !== trim( $i['text'] ) ) {
			echo '<p>' . esc_html( $i['text'] ) . '</p>';
		}
		advercio_np_social_list( 'anp-social anp-social--sidebar', 18, true );
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme-registered wrapper.
	}

	/**
	 * Save.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return array(
			'title' => sanitize_text_field( $new_instance['title'] ?? '' ),
			'text'  => sanitize_text_field( $new_instance['text'] ?? '' ),
		);
	}

	/**
	 * Settings form.
	 *
	 * @param array $instance Settings.
	 * @return string
	 */
	public function form( $instance ) {
		$i = wp_parse_args( $instance, array( 'title' => __( 'हमसे जुड़ें', 'advercio-news-portal-theme' ), 'text' => '' ) );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title', 'advercio-news-portal-theme' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $i['title'] ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'text' ) ); ?>"><?php esc_html_e( 'Short text (optional)', 'advercio-news-portal-theme' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'text' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'text' ) ); ?>" type="text" value="<?php echo esc_attr( $i['text'] ); ?>">
		</p>
		<?php if ( ! advercio_np_social_links() ) : ?>
			<p class="description"><?php esc_html_e( 'No social profiles are set yet (News Portal → Social), so this widget is hidden.', 'advercio-news-portal-theme' ); ?></p>
		<?php endif; ?>
		<?php
		return '';
	}
}
