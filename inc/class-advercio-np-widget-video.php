<?php
/**
 * “Advercio: Video” sidebar widget.
 *
 * Shows one real video as the theme's video card: thumbnail, centred play
 * button, title and (when known) the publication date. Sources:
 *
 * - auto:    the newest YouTube channel video (Social Media Feeds), else the
 *            newest video post;
 * - youtube: the newest YouTube channel video only;
 * - post:    the newest video post only;
 * - url:     a YouTube URL entered here.
 *
 * Nothing is printed when the source has no video.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Video widget.
 */
class Advercio_NP_Widget_Video extends WP_Widget {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'advercio_np_video',
			__( 'Advercio: Video', 'advercio-news-portal-theme' ),
			array(
				'classname'                   => 'anp-widget--video',
				'description'                 => __( 'The newest video (YouTube channel or video posts) with a play button.', 'advercio-news-portal-theme' ),
				'customize_selective_refresh' => true,
				'show_instance_in_rest'       => true,
			)
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	private function defaults() {
		return array(
			'title'       => __( 'वीडियो', 'advercio-news-portal-theme' ),
			'source'      => 'auto',
			'url'         => '',
			'video_title' => '',
			'show_date'   => 1,
			'more'        => 1,
		);
	}

	/**
	 * Output.
	 *
	 * @param array $args     Sidebar args.
	 * @param array $instance Settings.
	 */
	public function widget( $args, $instance ) {
		$i    = wp_parse_args( $instance, $this->defaults() );
		$html = $this->card( $i );
		if ( '' === $html ) {
			return;
		}
		$title = apply_filters( 'widget_title', $i['title'], $instance, $this->id_base );

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme-registered wrapper.
		if ( '' !== trim( (string) $title ) ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme-registered wrapper.
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the card templates.
		$more = $i['more'] ? advercio_np_media_archive_url( 'video' ) : '';
		if ( $more ) {
			printf(
				'<a class="anp-widget__more" href="%1$s">%2$s %3$s</a>',
				esc_url( $more ),
				esc_html__( 'सभी वीडियो', 'advercio-news-portal-theme' ),
				advercio_np_get_icon( 'arrow-right', array( 'size' => 14 ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses'd SVG.
			);
		}
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme-registered wrapper.
	}

	/**
	 * Card HTML for the configured source, or '' when there is no video.
	 *
	 * @param array $i Settings.
	 * @return string
	 */
	private function card( $i ) {
		$item = null;
		$post = null;

		if ( 'url' === $i['source'] ) {
			$id = advercio_np_youtube_id( $i['url'] );
			if ( '' === $id ) {
				return '';
			}
			$title = '' !== trim( $i['video_title'] ) ? $i['video_title'] : $this->oembed_title( $i['url'] );
			$item  = advercio_np_youtube_item( $id, '' !== $title ? $title : __( 'YouTube वीडियो', 'advercio-news-portal-theme' ), $i['url'] );
		} else {
			if ( in_array( $i['source'], array( 'auto', 'youtube' ), true ) ) {
				$item = advercio_np_social_latest( 'youtube' );
			}
			if ( ! $item && in_array( $i['source'], array( 'auto', 'post' ), true ) ) {
				$posts = advercio_np_media_posts( 'video' );
				$post  = $posts ? $posts[0] : null;
			}
		}

		if ( $item && empty( $i['show_date'] ) ) {
			$item['published'] = 0;
		}

		ob_start();
		if ( $item ) {
			get_template_part( 'template-parts/cards/card-social-video', null, array( 'item' => $item ) );
		} elseif ( $post ) {
			echo '<div class="anp-sb-video' . ( empty( $i['show_date'] ) ? ' anp-sb-video--no-date' : '' ) . '">';
			advercio_np_card( $post, 'video', array( 'size' => 'anp-card' ) );
			echo '</div>';
		}
		return (string) ob_get_clean();
	}

	/**
	 * The video's title from YouTube oEmbed, cached for a week. '' on failure.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private function oembed_title( $url ) {
		$key   = 'anp_yt_title_' . md5( $url );
		$title = get_transient( $key );
		if ( false === $title ) {
			// The player markup YouTube returns carries the video's title.
			$title = '';
			$embed = wp_oembed_get( $url );
			if ( $embed ) {
				$p = new WP_HTML_Tag_Processor( $embed );
				if ( $p->next_tag( 'IFRAME' ) ) {
					$title = sanitize_text_field( (string) $p->get_attribute( 'title' ) );
				}
			}
			set_transient( $key, $title, $title ? WEEK_IN_SECONDS : HOUR_IN_SECONDS );
		}
		return (string) $title;
	}

	/**
	 * Save.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		$source = isset( $new_instance['source'] ) ? sanitize_key( $new_instance['source'] ) : 'auto';
		$url    = isset( $new_instance['url'] ) ? esc_url_raw( trim( $new_instance['url'] ) ) : '';
		return array(
			'title'       => sanitize_text_field( $new_instance['title'] ?? '' ),
			'source'      => in_array( $source, array( 'auto', 'youtube', 'post', 'url' ), true ) ? $source : 'auto',
			'url'         => advercio_np_youtube_id( $url ) ? $url : '',
			'video_title' => sanitize_text_field( $new_instance['video_title'] ?? '' ),
			'show_date'   => empty( $new_instance['show_date'] ) ? 0 : 1,
			'more'        => empty( $new_instance['more'] ) ? 0 : 1,
		);
	}

	/**
	 * Settings form.
	 *
	 * @param array $instance Settings.
	 * @return string
	 */
	public function form( $instance ) {
		$i       = wp_parse_args( $instance, $this->defaults() );
		$sources = array(
			'auto'    => __( 'Newest YouTube video, else newest video post', 'advercio-news-portal-theme' ),
			'youtube' => __( 'Newest YouTube video (Social Media Feeds)', 'advercio-news-portal-theme' ),
			'post'    => __( 'Newest video post', 'advercio-news-portal-theme' ),
			'url'     => __( 'A YouTube video (enter the URL)', 'advercio-news-portal-theme' ),
		);
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title', 'advercio-news-portal-theme' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $i['title'] ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'source' ) ); ?>"><?php esc_html_e( 'Video', 'advercio-news-portal-theme' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'source' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'source' ) ); ?>">
				<?php foreach ( $sources as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $i['source'], $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'url' ) ); ?>"><?php esc_html_e( 'YouTube URL (only for “A YouTube video”)', 'advercio-news-portal-theme' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'url' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'url' ) ); ?>" type="url" value="<?php echo esc_attr( $i['url'] ); ?>" placeholder="https://www.youtube.com/watch?v=…">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'video_title' ) ); ?>"><?php esc_html_e( 'Video title (optional; otherwise YouTube’s title)', 'advercio-news-portal-theme' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'video_title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'video_title' ) ); ?>" type="text" value="<?php echo esc_attr( $i['video_title'] ); ?>">
		</p>
		<p>
			<input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'show_date' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show_date' ) ); ?>" value="1" <?php checked( $i['show_date'] ); ?>>
			<label for="<?php echo esc_attr( $this->get_field_id( 'show_date' ) ); ?>"><?php esc_html_e( 'Show the publication date (when known)', 'advercio-news-portal-theme' ); ?></label><br>
			<input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'more' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'more' ) ); ?>" value="1" <?php checked( $i['more'] ); ?>>
			<label for="<?php echo esc_attr( $this->get_field_id( 'more' ) ); ?>"><?php esc_html_e( 'Link to all videos', 'advercio-news-portal-theme' ); ?></label>
		</p>
		<p class="description"><?php esc_html_e( 'Nothing is shown when there is no video. The video plays only when a visitor presses play.', 'advercio-news-portal-theme' ); ?></p>
		<?php
		return '';
	}
}
