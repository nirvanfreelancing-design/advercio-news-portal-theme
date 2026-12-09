<?php
/**
 * Article & archive sidebar (v1.2.0).
 *
 * The sidebar is the WordPress widget area `sidebar-1` (sidebar.php prints the
 * sidebar ad slot, then dynamic_sidebar()). This module:
 *
 * - loads assets/css/sidebar.css where the sidebar is shown;
 * - gives the core Search block a Hindi placeholder when it has none;
 * - shows YouTube embeds in the sidebar as a thumbnail with a play button
 *   (the same card as the homepage), which plays the video on click;
 * - adds a “Show on” (all / desktop / phones) field to classic widgets;
 * - registers the theme's sidebar widgets (video, posts, social links).
 *
 * Customizer → Advercio → Sidebar → “Sidebar design: Classic” turns the
 * styling and the YouTube card off and keeps the v1.1.1 look.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the v1.2.0 sidebar design is on (not “Classic”).
 *
 * @return bool
 */
function advercio_np_sidebar_enhanced() {
	$on = ! function_exists( 'advercio_np_ap' ) || 'classic' !== advercio_np_ap( 'sidebar_style' );
	/**
	 * Turn the v1.2.0 sidebar design on or off.
	 *
	 * @param bool $on Enabled.
	 */
	return (bool) apply_filters( 'advercio_np_sidebar_enhanced', $on );
}

/**
 * Whether the page shows the article/archive sidebar.
 *
 * @return bool
 */
function advercio_np_sidebar_shown() {
	if ( ! is_active_sidebar( 'sidebar-1' ) || ( is_front_page() && advercio_np_is_managed_home() ) ) {
		return false;
	}
	if ( is_singular() ) {
		return ! advercio_np_is_story_studio( get_queried_object_id() );
	}
	return is_archive() || is_search() || is_home();
}

/**
 * Enqueue the sidebar stylesheet.
 */
function advercio_np_sidebar_assets() {
	if ( advercio_np_sidebar_enhanced() && advercio_np_sidebar_shown() ) {
		wp_enqueue_style( 'advercio-np-sidebar', ADVERCIO_NP_URI . '/assets/css/sidebar.css', array( 'advercio-np-main' ), advercio_np_asset_version( 'assets/css/sidebar.css' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'advercio_np_sidebar_assets', 20 );

/**
 * Track whether widgets are being rendered for the article sidebar.
 *
 * @param bool|null $set Set the state (null: read).
 * @return bool
 */
function advercio_np_in_sidebar( $set = null ) {
	static $inside = false;
	if ( null !== $set ) {
		$inside = (bool) $set;
	}
	return $inside;
}
add_action(
	'dynamic_sidebar_before',
	static function ( $index ) {
		advercio_np_in_sidebar( 'sidebar-1' === $index );
	}
);
add_action(
	'dynamic_sidebar_after',
	static function () {
		advercio_np_in_sidebar( false );
	}
);

/**
 * Core Search block in the sidebar: a Hindi placeholder when none is set.
 * The block keeps its own form, action and query parameter.
 *
 * @param string $html  Block HTML.
 * @param array  $block Block.
 * @return string
 */
function advercio_np_sidebar_search_block( $html, $block ) {
	if ( ! advercio_np_in_sidebar() || ! advercio_np_sidebar_enhanced() || ! empty( $block['attrs']['placeholder'] ) ) {
		return $html;
	}
	$p = new WP_HTML_Tag_Processor( $html );
	if ( $p->next_tag( array( 'tag_name' => 'INPUT', 'class_name' => 'wp-block-search__input' ) ) && '' === (string) $p->get_attribute( 'placeholder' ) ) {
		$p->set_attribute( 'placeholder', __( 'समाचार खोजें…', 'advercio-news-portal-theme' ) );
		return $p->get_updated_html();
	}
	return $html;
}
add_filter( 'render_block_core/search', 'advercio_np_sidebar_search_block', 10, 2 );

/**
 * YouTube thumbnail URL. hqdefault.jpg exists for every video.
 *
 * @param string $id YouTube video ID.
 * @return string
 */
function advercio_np_youtube_thumbnail( $id ) {
	$src = 'https://i.ytimg.com/vi/' . rawurlencode( $id ) . '/hqdefault.jpg';
	/**
	 * Filter a YouTube thumbnail URL.
	 *
	 * @param string $src URL.
	 * @param string $id  Video ID.
	 */
	return (string) apply_filters( 'advercio_np_youtube_thumbnail', $src, $id );
}

/**
 * A YouTube item (the shape used by card-social-video.php) for a video ID.
 * Uses the channel feed's own entry when it is the same video, so the
 * publication date is real; otherwise there is no date.
 *
 * @param string $id    Video ID.
 * @param string $title Title.
 * @param string $url   Watch URL.
 * @return array
 */
function advercio_np_youtube_item( $id, $title, $url = '' ) {
	$feed = function_exists( 'advercio_np_social_latest' ) ? advercio_np_social_latest( 'youtube' ) : null;
	if ( $feed && $feed['id'] === $id ) {
		return $feed;
	}
	return array(
		'id'        => $id,
		'title'     => $title,
		'url'       => $url ? $url : 'https://www.youtube.com/watch?v=' . rawurlencode( $id ),
		'published' => 0,
		'thumbnail' => advercio_np_youtube_thumbnail( $id ),
		'is_short'  => false,
	);
}

/**
 * Render a YouTube video card.
 *
 * @param array $item Item (see advercio_np_youtube_item()).
 * @return string
 */
function advercio_np_youtube_card_html( $item ) {
	ob_start();
	get_template_part( 'template-parts/cards/card-social-video', null, array( 'item' => $item ) );
	return (string) ob_get_clean();
}

/**
 * Block widgets in the sidebar: show YouTube embeds as the theme's video card
 * (thumbnail, centred play button, title). Runs after WordPress has turned
 * the URL into the player (autoembed, priority 8), so the video's own title
 * is known. Unless inline playback is off in News Portal → Media, the play
 * button loads the same player, muted autoplay is never used.
 *
 * @param string $content Widget HTML.
 * @return string
 */
function advercio_np_sidebar_youtube_cards( $content ) {
	if ( ! advercio_np_in_sidebar() || ! advercio_np_sidebar_enhanced() || 'player' === advercio_np_ap( 'sidebar_youtube' ) || false === strpos( $content, 'is-provider-youtube' ) ) {
		return $content;
	}
	return preg_replace_callback(
		'#<figure\b[^>]*\bis-provider-youtube\b[^>]*>(.*?)</figure>#s',
		static function ( $m ) {
			$p = new WP_HTML_Tag_Processor( $m[1] );
			if ( ! $p->next_tag( 'IFRAME' ) ) {
				return $m[0]; // Not embedded (e.g. oEmbed failed): leave WordPress's output.
			}
			$src   = (string) $p->get_attribute( 'src' );
			$title = trim( (string) $p->get_attribute( 'title' ) );
			$id    = advercio_np_youtube_id( $src );
			if ( '' === $id ) {
				return $m[0];
			}
			if ( preg_match( '#<figcaption[^>]*>(.*?)</figcaption>#s', $m[1], $cap ) && '' !== trim( wp_strip_all_tags( $cap[1] ) ) ) {
				$title = trim( wp_strip_all_tags( $cap[1] ) );
			}
			if ( '' === $title ) {
				$title = __( 'YouTube वीडियो', 'advercio-news-portal-theme' );
			}
			return advercio_np_youtube_card_html( advercio_np_youtube_item( $id, $title ) );
		},
		$content
	);
}
add_filter( 'widget_block_content', 'advercio_np_sidebar_youtube_cards', 20 );

/* -------------------------------------------------------------------------
 * “Show on” field for classic widgets
 * ---------------------------------------------------------------------- */

/**
 * Visibility choices.
 *
 * @return array<string,string>
 */
function advercio_np_widget_visibility_choices() {
	return array(
		''        => __( 'All devices', 'advercio-news-portal-theme' ),
		'desktop' => __( 'Tablets and computers only', 'advercio-news-portal-theme' ),
		'mobile'  => __( 'Phones only', 'advercio-news-portal-theme' ),
	);
}

/**
 * Print the field in classic widget forms.
 *
 * @param WP_Widget $widget   Widget.
 * @param null      $unused   Return value.
 * @param array     $instance Settings.
 */
function advercio_np_widget_visibility_field( $widget, $unused, $instance ) {
	$value = isset( $instance['anp_show_on'] ) ? $instance['anp_show_on'] : '';
	$id    = $widget->get_field_id( 'anp_show_on' );
	echo '<p class="anp-widget-visibility"><label for="' . esc_attr( $id ) . '">' . esc_html__( 'Show on', 'advercio-news-portal-theme' ) . '</label> ';
	echo '<select class="widefat" id="' . esc_attr( $id ) . '" name="' . esc_attr( $widget->get_field_name( 'anp_show_on' ) ) . '">';
	foreach ( advercio_np_widget_visibility_choices() as $key => $label ) {
		printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $key ), selected( $value, $key, false ), esc_html( $label ) );
	}
	echo '</select></p>';
}
add_action( 'in_widget_form', 'advercio_np_widget_visibility_field', 10, 3 );

/**
 * Save the field.
 *
 * @param array $instance  New settings (after the widget's own update()).
 * @param array $submitted Submitted settings.
 * @return array
 */
function advercio_np_widget_visibility_save( $instance, $submitted ) {
	if ( is_array( $instance ) ) {
		$value                   = isset( $submitted['anp_show_on'] ) ? sanitize_key( $submitted['anp_show_on'] ) : '';
		$instance['anp_show_on'] = isset( advercio_np_widget_visibility_choices()[ $value ] ) ? $value : '';
	}
	return $instance;
}
add_filter( 'widget_update_callback', 'advercio_np_widget_visibility_save', 10, 2 );

/**
 * Add the visibility class (and a marker class for ad-like widgets) to the
 * widget wrapper.
 *
 * @param array $params Sidebar params.
 * @return array
 */
function advercio_np_widget_wrapper_classes( $params ) {
	global $wp_registered_widgets;
	$id = $params[0]['widget_id'];
	if ( empty( $wp_registered_widgets[ $id ]['callback'][0] ) || ! $wp_registered_widgets[ $id ]['callback'][0] instanceof WP_Widget ) {
		return $params;
	}
	$widget   = $wp_registered_widgets[ $id ]['callback'][0];
	$settings = $widget->get_settings();
	$number   = $wp_registered_widgets[ $id ]['params'][0]['number'] ?? 0;
	$show_on  = isset( $settings[ $number ]['anp_show_on'] ) ? $settings[ $number ]['anp_show_on'] : '';
	$classes  = array();
	if ( 'desktop' === $show_on ) {
		$classes[] = 'anp-only-desktop';
	} elseif ( 'mobile' === $show_on ) {
		$classes[] = 'anp-only-mobile';
	}
	if ( $classes ) {
		$params[0]['before_widget'] = preg_replace( '/class="/', 'class="' . esc_attr( implode( ' ', $classes ) ) . ' ', $params[0]['before_widget'], 1 );
	}
	return $params;
}
add_filter( 'dynamic_sidebar_params', 'advercio_np_widget_wrapper_classes' );

/* -------------------------------------------------------------------------
 * Theme widgets
 * ---------------------------------------------------------------------- */

/**
 * Register the theme's sidebar widgets.
 */
function advercio_np_register_widgets() {
	require_once ADVERCIO_NP_DIR . '/inc/class-advercio-np-widget-video.php';
	require_once ADVERCIO_NP_DIR . '/inc/class-advercio-np-widget-posts.php';
	require_once ADVERCIO_NP_DIR . '/inc/class-advercio-np-widget-social.php';
	register_widget( 'Advercio_NP_Widget_Video' );
	register_widget( 'Advercio_NP_Widget_Posts' );
	register_widget( 'Advercio_NP_Widget_Social' );
}
add_action( 'widgets_init', 'advercio_np_register_widgets' );

/**
 * Popular post IDs from a genuine view counter. Empty when no counter is
 * available: the theme never ranks posts by invented numbers.
 *
 * @param int $count Number.
 * @return int[]
 */
function advercio_np_popular_post_ids( $count ) {
	$ids = null;
	if ( 'post-views-counter' === advercio_np_get_setting( 'general.view_provider', 'none' ) && function_exists( 'pvc_get_post_views' ) ) {
		$ids = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'has_password'        => false,
				'orderby'             => 'post_views', // Provided by Post Views Counter.
				'order'               => 'DESC',
				'posts_per_page'      => $count,
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
				'suppress_filters'    => false,
				'fields'              => 'ids',
				'date_query'          => array( array( 'after' => '30 days ago' ) ),
			)
		);
	}
	/**
	 * Supply popular post IDs from a real analytics source. Return an array of
	 * post IDs (most popular first), or null for “not available”.
	 *
	 * @param int[]|null $ids   IDs.
	 * @param int        $count Number wanted.
	 */
	$ids = apply_filters( 'advercio_np_popular_post_ids', $ids, $count );
	return is_array( $ids ) ? array_slice( array_map( 'intval', $ids ), 0, $count ) : array();
}
