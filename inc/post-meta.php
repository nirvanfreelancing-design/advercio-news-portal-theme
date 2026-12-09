<?php
/**
 * Per-post editorial fields: featured/breaking flags, subtitle, video.
 *
 * Fields are registered with register_post_meta (REST-enabled, capability
 * checked) and edited through a classic meta box that works in both the block
 * editor and the classic editor.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Field definitions for the editorial meta box.
 *
 * @return array<string,array{type:string,label:string,description?:string}>
 */
function advercio_np_post_meta_fields() {
	return array(
		ADVERCIO_NP_META_FEATURED => array( 'type' => 'boolean', 'label' => __( 'Show in homepage featured slider', 'advercio-news-portal-theme' ) ),
		ADVERCIO_NP_META_PRIORITY => array( 'type' => 'integer', 'label' => __( 'Slider priority (1 = first)', 'advercio-news-portal-theme' ) ),
		ADVERCIO_NP_META_BREAKING => array( 'type' => 'boolean', 'label' => __( 'Show in breaking-news ticker', 'advercio-news-portal-theme' ) ),
		'_advercio_np_subtitle'   => array( 'type' => 'string', 'label' => __( 'Subtitle / standfirst', 'advercio-news-portal-theme' ) ),
		ADVERCIO_NP_META_VIDEO    => array( 'type' => 'string', 'label' => __( 'Video URL (YouTube, Vimeo, or .mp4)', 'advercio-news-portal-theme' ) ),
		ADVERCIO_NP_META_DURATION => array( 'type' => 'string', 'label' => __( 'Video duration (e.g. 4:35)', 'advercio-news-portal-theme' ) ),
	);
}

/**
 * Register post meta.
 */
function advercio_np_register_post_meta() {
	foreach ( advercio_np_post_meta_fields() as $key => $field ) {
		register_post_meta(
			'post',
			$key,
			array(
				'type'              => $field['type'],
				'single'            => true,
				'show_in_rest'      => true,
				'default'           => 'boolean' === $field['type'] ? false : ( 'integer' === $field['type'] ? 10 : '' ),
				'sanitize_callback' => static function ( $value ) use ( $key, $field ) {
					return advercio_np_sanitize_post_meta( $key, $field['type'], $value );
				},
				'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);
	}
}
add_action( 'init', 'advercio_np_register_post_meta' );

/**
 * Sanitise a meta value.
 *
 * @param string $key   Meta key.
 * @param string $type  Type.
 * @param mixed  $value Value.
 * @return mixed
 */
function advercio_np_sanitize_post_meta( $key, $type, $value ) {
	switch ( $type ) {
		case 'boolean':
			return (bool) $value;
		case 'integer':
			return min( 99, max( 1, (int) $value ) );
		default:
			if ( ADVERCIO_NP_META_VIDEO === $key ) {
				return esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) );
			}
			return sanitize_text_field( (string) $value );
	}
}

/**
 * Add the meta box.
 */
function advercio_np_add_meta_box() {
	add_meta_box(
		'advercio-np-editorial',
		__( 'Homepage & article options', 'advercio-news-portal-theme' ),
		'advercio_np_render_meta_box',
		'post',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'advercio_np_add_meta_box' );

/**
 * Render the meta box.
 *
 * @param WP_Post $post Post.
 */
function advercio_np_render_meta_box( $post ) {
	wp_nonce_field( 'advercio_np_meta', 'advercio_np_meta_nonce' );
	$fields = advercio_np_post_meta_fields();

	echo '<div class="advercio-np-metabox">';
	foreach ( $fields as $key => $field ) {
		$value = get_post_meta( $post->ID, $key, true );
		$id    = 'anp-' . sanitize_html_class( trim( $key, '_' ) );
		echo '<p>';
		if ( 'boolean' === $field['type'] ) {
			printf(
				'<label for="%1$s"><input type="checkbox" id="%1$s" name="advercio_np_meta[%2$s]" value="1" %3$s> %4$s</label>',
				esc_attr( $id ),
				esc_attr( $key ),
				checked( (bool) $value, true, false ),
				esc_html( $field['label'] )
			);
		} else {
			printf( '<label for="%1$s" style="display:block;font-weight:600;margin-bottom:4px">%2$s</label>', esc_attr( $id ), esc_html( $field['label'] ) );
			$input_type = 'integer' === $field['type'] ? 'number' : ( ADVERCIO_NP_META_VIDEO === $key ? 'url' : 'text' );
			printf(
				'<input class="widefat" type="%1$s" id="%2$s" name="advercio_np_meta[%3$s]" value="%4$s" %5$s>',
				esc_attr( $input_type ),
				esc_attr( $id ),
				esc_attr( $key ),
				esc_attr( '' === $value && 'integer' === $field['type'] ? 10 : $value ),
				'integer' === $field['type'] ? 'min="1" max="99"' : ''
			);
		}
		echo '</p>';
	}
	echo '<p class="description">' . esc_html__( 'Flags only apply when the matching homepage source is set to “Posts flagged in the editor” (Appearance → News Portal).', 'advercio-news-portal-theme' ) . '</p>';
	echo '</div>';
}

/**
 * Save the meta box.
 *
 * @param int $post_id Post ID.
 */
function advercio_np_save_meta_box( $post_id ) {
	if ( ! isset( $_POST['advercio_np_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['advercio_np_meta_nonce'] ) ), 'advercio_np_meta' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Sanitised per field via advercio_np_sanitize_post_meta() below.
	$raw = isset( $_POST['advercio_np_meta'] ) && is_array( $_POST['advercio_np_meta'] ) ? wp_unslash( $_POST['advercio_np_meta'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

	foreach ( advercio_np_post_meta_fields() as $key => $field ) {
		$value = isset( $raw[ $key ] ) ? $raw[ $key ] : ( 'boolean' === $field['type'] ? false : '' );
		$value = advercio_np_sanitize_post_meta( $key, $field['type'], $value );

		if ( 'boolean' === $field['type'] ) {
			if ( $value ) {
				update_post_meta( $post_id, $key, '1' );
			} else {
				delete_post_meta( $post_id, $key );
			}
			continue;
		}
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}

	// A flagged post always carries a priority so ordering by it is complete.
	if ( get_post_meta( $post_id, ADVERCIO_NP_META_FEATURED, true ) && '' === get_post_meta( $post_id, ADVERCIO_NP_META_PRIORITY, true ) ) {
		update_post_meta( $post_id, ADVERCIO_NP_META_PRIORITY, 10 );
	}
}
add_action( 'save_post_post', 'advercio_np_save_meta_box' );

/**
 * Ensure flagged posts saved via REST/CLI also get a priority.
 *
 * @param int    $meta_id  Meta ID.
 * @param int    $post_id  Post ID.
 * @param string $meta_key Key.
 */
function advercio_np_ensure_priority( $meta_id, $post_id, $meta_key ) {
	if ( ADVERCIO_NP_META_FEATURED === $meta_key && '' === get_post_meta( $post_id, ADVERCIO_NP_META_PRIORITY, true ) ) {
		update_post_meta( $post_id, ADVERCIO_NP_META_PRIORITY, 10 );
	}
}
add_action( 'added_post_meta', 'advercio_np_ensure_priority', 10, 3 );
