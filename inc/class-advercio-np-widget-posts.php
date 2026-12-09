<?php
/**
 * “Advercio: News list” sidebar widget.
 *
 * Latest, related, category or popular articles as a compact list with
 * optional thumbnails. Popular articles are listed only when a real view
 * counter supplies them (Post Views Counter, or the
 * advercio_np_popular_post_ids filter); otherwise the widget prints nothing.
 * Related articles appear only on single articles. The article being read is
 * never listed.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post list widget.
 */
class Advercio_NP_Widget_Posts extends WP_Widget {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'advercio_np_posts',
			__( 'Advercio: News list', 'advercio-news-portal-theme' ),
			array(
				'classname'                   => 'anp-widget--posts',
				'description'                 => __( 'Latest, related, category or popular articles with thumbnails.', 'advercio-news-portal-theme' ),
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
			'title'     => __( 'ताज़ा ख़बरें', 'advercio-news-portal-theme' ),
			'source'    => 'latest',
			'category'  => 0,
			'count'     => 5,
			'thumbs'    => 1,
			'show_date' => 1,
			'numbered'  => 0,
		);
	}

	/**
	 * The posts to list.
	 *
	 * @param array $i Settings.
	 * @return WP_Post[]
	 */
	private function posts( $i ) {
		$count   = max( 1, min( 10, (int) $i['count'] ) );
		$current = is_singular() ? get_queried_object_id() : 0;
		$posts   = array();

		switch ( $i['source'] ) {
			case 'related':
				if ( ! is_singular( 'post' ) ) {
					return array();
				}
				$term = advercio_np_primary_category( $current );
				if ( ! $term ) {
					return array();
				}
				$posts = get_posts(
					array(
						'post_type'           => 'post',
						'post_status'         => 'publish',
						'has_password'        => false,
						'cat'                 => (int) $term->term_id,
						'post__not_in'        => array( $current ),
						'posts_per_page'      => $count,
						'ignore_sticky_posts' => true,
						'no_found_rows'       => true,
					)
				);
				break;

			case 'popular':
				$ids = array_diff( advercio_np_popular_post_ids( $count + 1 ), array( $current ) );
				if ( $ids ) {
					_prime_post_caches( $ids );
					$posts = array_filter( array_map( 'get_post', $ids ) );
				}
				break;

			case 'category':
				if ( ! (int) $i['category'] || ! term_exists( (int) $i['category'], 'category' ) ) {
					return array();
				}
				$posts = advercio_np_query_posts( array( 'source' => 'category', 'category' => (int) $i['category'], 'count' => $count + 1, 'context' => 'sidebar' ) );
				break;

			default:
				$posts = advercio_np_query_posts( array( 'source' => 'latest', 'count' => $count + 1, 'context' => 'sidebar' ) );
		}

		$posts = array_filter(
			$posts,
			static function ( $p ) use ( $current ) {
				return $p instanceof WP_Post && (int) $p->ID !== (int) $current && 'publish' === $p->post_status && '' === $p->post_password;
			}
		);
		return array_slice( array_values( $posts ), 0, $count );
	}

	/**
	 * Output.
	 *
	 * @param array $args     Sidebar args.
	 * @param array $instance Settings.
	 */
	public function widget( $args, $instance ) {
		$i     = wp_parse_args( $instance, $this->defaults() );
		$posts = $this->posts( $i );
		if ( ! $posts ) {
			return;
		}
		$title   = apply_filters( 'widget_title', $i['title'], $instance, $this->id_base );
		$classes = array( 'anp-sb-posts' );
		if ( ! $i['thumbs'] ) {
			$classes[] = 'anp-sb-posts--no-thumbs';
		}
		if ( $i['numbered'] ) {
			$classes[] = 'anp-sb-posts--numbered';
		}

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme-registered wrapper.
		if ( '' !== trim( (string) $title ) ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme-registered wrapper.
		}
		echo '<ol class="' . esc_attr( implode( ' ', $classes ) ) . '">';
		foreach ( $posts as $post ) {
			echo '<li class="anp-sb-post">';
			if ( $i['thumbs'] && ! $i['numbered'] ) {
				echo '<a class="anp-sb-post__media" href="' . esc_url( get_permalink( $post ) ) . '" tabindex="-1" aria-hidden="true">';
				advercio_np_post_image( $post, 'anp-thumb', array( 'sizes' => '92px' ) );
				echo '</a>';
			}
			echo '<div class="anp-sb-post__body"><h3 class="anp-sb-post__title"><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h3>';
			if ( $i['show_date'] ) {
				advercio_np_card_meta( $post );
			}
			echo '</div></li>';
		}
		echo '</ol>';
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
		$source = isset( $new_instance['source'] ) ? sanitize_key( $new_instance['source'] ) : 'latest';
		$cat    = absint( $new_instance['category'] ?? 0 );
		return array(
			'title'     => sanitize_text_field( $new_instance['title'] ?? '' ),
			'source'    => in_array( $source, array( 'latest', 'related', 'category', 'popular' ), true ) ? $source : 'latest',
			'category'  => ( $cat && term_exists( $cat, 'category' ) ) ? $cat : 0,
			'count'     => max( 1, min( 10, absint( $new_instance['count'] ?? 5 ) ) ),
			'thumbs'    => empty( $new_instance['thumbs'] ) ? 0 : 1,
			'show_date' => empty( $new_instance['show_date'] ) ? 0 : 1,
			'numbered'  => empty( $new_instance['numbered'] ) ? 0 : 1,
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
			'latest'   => __( 'Latest articles', 'advercio-news-portal-theme' ),
			'related'  => __( 'Related articles (same category; on articles only)', 'advercio-news-portal-theme' ),
			'category' => __( 'Articles from a category', 'advercio-news-portal-theme' ),
			'popular'  => __( 'Popular articles (needs a real view counter)', 'advercio-news-portal-theme' ),
		);
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title', 'advercio-news-portal-theme' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $i['title'] ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'source' ) ); ?>"><?php esc_html_e( 'Show', 'advercio-news-portal-theme' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'source' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'source' ) ); ?>">
				<?php foreach ( $sources as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $i['source'], $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'category' ) ); ?>"><?php esc_html_e( 'Category (for “Articles from a category”)', 'advercio-news-portal-theme' ); ?></label>
			<?php
			wp_dropdown_categories(
				array(
					'show_option_none'  => __( '— Select —', 'advercio-news-portal-theme' ),
					'option_none_value' => 0,
					'hide_empty'        => false,
					'class'             => 'widefat',
					'id'                => $this->get_field_id( 'category' ),
					'name'              => $this->get_field_name( 'category' ),
					'selected'          => (int) $i['category'],
				)
			);
			?>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>"><?php esc_html_e( 'Number of articles', 'advercio-news-portal-theme' ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'count' ) ); ?>" type="number" min="1" max="10" value="<?php echo esc_attr( (string) $i['count'] ); ?>">
		</p>
		<p>
			<?php
			foreach (
				array(
					'thumbs'    => __( 'Show thumbnails', 'advercio-news-portal-theme' ),
					'show_date' => __( 'Show the date', 'advercio-news-portal-theme' ),
					'numbered'  => __( 'Numbered list (no thumbnails)', 'advercio-news-portal-theme' ),
				) as $field => $label
			) :
				?>
				<input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( $field ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( $field ) ); ?>" value="1" <?php checked( $i[ $field ] ); ?>>
				<label for="<?php echo esc_attr( $this->get_field_id( $field ) ); ?>"><?php echo esc_html( $label ); ?></label><br>
			<?php endforeach; ?>
		</p>
		<?php if ( 'popular' === $i['source'] && ! advercio_np_popular_post_ids( 1 ) ) : ?>
			<p class="description"><?php esc_html_e( 'No view counter supplies popular articles yet, so this widget is hidden. Install Post Views Counter and choose it in News Portal → General, or use the advercio_np_popular_post_ids filter.', 'advercio-news-portal-theme' ); ?></p>
		<?php endif; ?>
		<?php
		return '';
	}
}
