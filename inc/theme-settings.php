<?php
/**
 * Admin: Appearance → News Portal settings page.
 *
 * Rendered from the schema in settings-schema.php. Uses the Settings API, so
 * saving is protected by the options.php nonce and the edit_theme_options
 * capability; every value passes through advercio_np_sanitize_settings().
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the option with the Settings API.
 */
function advercio_np_register_settings() {
	register_setting(
		'advercio_np_settings_group',
		ADVERCIO_NP_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'advercio_np_sanitize_settings',
			'default'           => array(),
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'advercio_np_register_settings' );

/**
 * Capability required to save the option (default: edit_theme_options).
 */
add_filter(
	'option_page_capability_advercio_np_settings_group',
	static function () {
		return 'edit_theme_options';
	}
);

/**
 * Add the menu page.
 */
function advercio_np_add_settings_page() {
	add_theme_page(
		__( 'News Portal Settings', 'advercio-news-portal-theme' ),
		__( 'News Portal', 'advercio-news-portal-theme' ),
		'edit_theme_options',
		'advercio-np-settings',
		'advercio_np_render_settings_page'
	);
}
add_action( 'admin_menu', 'advercio_np_add_settings_page' );

/**
 * Which section-row fields are relevant to each section type (admin UI only).
 *
 * @return array<string,string[]>
 */
function advercio_np_section_field_visibility() {
	// v1.2.0 appearance options.
	$look     = array( 'show_on', 'spacing_top', 'spacing_bottom', 'bg_color', 'content_width' );
	$heading  = array_merge( $look, array( 'subtitle', 'heading_style' ) );
	$cards    = array_merge( $heading, array( 'columns', 'image_position' ) );
	$cat_like = array_merge( array( 'title', 'icon', 'limit', 'layout', 'width', 'show_excerpt', 'background', 'more_label' ), $cards );
	return array(
		'category'  => array_merge( $cat_like, array( 'category', 'source', 'manual_ids' ) ),
		'latest'    => $cat_like,
		'video'     => array_merge( array( 'title', 'icon', 'width', 'background', 'more_label' ), $heading ),
		'gallery'   => array_merge( array( 'title', 'background' ), $heading ),
		'special'   => array_merge( array( 'title', 'icon', 'limit', 'width', 'background', 'more_label' ), $cards ),
		'featured'  => $look,
		'shortcuts' => $look,
		'banner'    => array_merge( array( 'width' ), $look ),
		'ad'        => $look,
	);
}

/**
 * Render the settings page.
 */
function advercio_np_render_settings_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$schema   = advercio_np_settings_schema();
	$settings = advercio_np_settings( true );
	?>
	<div class="wrap anp-admin">
		<h1><?php esc_html_e( 'Advercio News Portal Theme', 'advercio-news-portal-theme' ); ?> <span class="anp-admin__by"><?php esc_html_e( 'Powered by Advercio', 'advercio-news-portal-theme' ); ?></span></h1>
		<?php settings_errors(); ?>
		<p class="anp-admin__intro">
			<?php
			printf(
				/* translators: 1: Menus screen URL, 2: Customizer logo URL. */
				wp_kses_post( __( 'Homepage content is drawn from your published posts. Menus are managed under <a href="%1$s">Appearance → Menus</a>; the logo under <a href="%2$s">Customize → Site Identity</a>.', 'advercio-news-portal-theme' ) ),
				esc_url( admin_url( 'nav-menus.php' ) ),
				esc_url( admin_url( 'customize.php?autofocus[section]=title_tagline' ) )
			);
			?>
		</p>

		<nav class="nav-tab-wrapper anp-tabs" role="tablist">
			<?php foreach ( $schema as $section => $def ) : ?>
				<a href="#anp-tab-<?php echo esc_attr( $section ); ?>" class="nav-tab" role="tab" data-tab="<?php echo esc_attr( $section ); ?>"><?php echo esc_html( $def['title'] ); ?></a>
			<?php endforeach; ?>
		</nav>

		<form method="post" action="options.php" class="anp-form">
			<?php settings_fields( 'advercio_np_settings_group' ); ?>
			<?php foreach ( $schema as $section => $def ) : ?>
				<section id="anp-tab-<?php echo esc_attr( $section ); ?>" class="anp-panel" role="tabpanel" data-panel="<?php echo esc_attr( $section ); ?>">
					<h2><?php echo esc_html( $def['title'] ); ?></h2>
					<?php if ( ! empty( $def['description'] ) ) : ?>
						<p class="description"><?php echo esc_html( $def['description'] ); ?></p>
					<?php endif; ?>
					<?php
					foreach ( $def['fields'] as $key => $field ) {
						advercio_np_render_field( ADVERCIO_NP_OPTION . '[' . $section . '][' . $key . ']', $field, isset( $settings[ $section ][ $key ] ) ? $settings[ $section ][ $key ] : null, $section . '-' . $key, $section . '.' . $key );
					}
					?>
				</section>
			<?php endforeach; ?>
			<?php submit_button( __( 'Save settings', 'advercio-news-portal-theme' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Render a field of any schema type.
 *
 * @param string $name  Input name.
 * @param array  $field Field definition.
 * @param mixed  $value Current value.
 * @param string $id    Element ID.
 * @param string $path  Dotted schema path (for repeaters' context).
 */
function advercio_np_render_field( $name, $field, $value, $id, $path = '' ) {
	$id    = sanitize_html_class( str_replace( array( '[', ']', '.' ), '-', $id ) );
	$value = null === $value && isset( $field['default'] ) ? $field['default'] : $value;
	$type  = $field['type'];

	if ( 'group' === $type ) {
		echo '<fieldset class="anp-group"><legend>' . esc_html( $field['label'] ) . '</legend>';
		foreach ( $field['fields'] as $key => $sub ) {
			advercio_np_render_field( $name . '[' . $key . ']', $sub, is_array( $value ) && isset( $value[ $key ] ) ? $value[ $key ] : null, $id . '-' . $key );
		}
		echo '</fieldset>';
		return;
	}

	if ( 'repeater' === $type ) {
		advercio_np_render_repeater( $name, $field, is_array( $value ) ? $value : array(), $id, $path );
		return;
	}

	$data_field = '';
	if ( preg_match( '/\[([a-z_]+)\]$/', $name, $m ) ) {
		$data_field = $m[1];
	}

	printf( '<div class="anp-field anp-field--%1$s" data-field="%2$s">', esc_attr( $type ), esc_attr( $data_field ) );

	if ( 'checkbox' === $type ) {
		printf(
			'<label for="%1$s"><input type="hidden" name="%2$s" value="0"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> %4$s</label>',
			esc_attr( $id ),
			esc_attr( $name ),
			checked( (bool) $value, true, false ),
			esc_html( $field['label'] )
		);
	} else {
		printf( '<label class="anp-field__label" for="%1$s">%2$s</label>', esc_attr( $id ), esc_html( $field['label'] ) );

		switch ( $type ) {
			case 'number':
				printf(
					'<input type="number" class="small-text" id="%1$s" name="%2$s" value="%3$s" min="%4$s" max="%5$s">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					esc_attr( isset( $field['min'] ) ? (string) $field['min'] : '' ),
					esc_attr( isset( $field['max'] ) ? (string) $field['max'] : '' )
				);
				break;

			case 'select':
			case 'icon':
				$choices = 'icon' === $type ? advercio_np_icon_choices() : $field['choices'];
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $choices as $k => $label ) {
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $k ), selected( (string) $value, (string) $k, false ), esc_html( $label ) );
				}
				echo '</select>';
				if ( 'icon' === $type ) {
					echo '<span class="anp-icon-preview" aria-hidden="true">' . advercio_np_get_icon( (string) $value, array( 'size' => 20 ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses'd SVG.
				}
				break;

			case 'category':
				wp_dropdown_categories(
					array(
						'name'              => $name,
						'id'                => $id,
						'selected'          => (int) $value,
						'show_option_none'  => __( '— Select category —', 'advercio-news-portal-theme' ),
						'option_none_value' => 0,
						'hide_empty'        => false,
						'hierarchical'      => true,
						'orderby'           => 'name',
					)
				);
				break;

			case 'posts':
				advercio_np_render_posts_picker( $name, is_array( $value ) ? $value : array(), $id );
				break;

			case 'image':
				$img_id = absint( $value );
				printf( '<div class="anp-image" data-target="%s">', esc_attr( $id ) );
				printf( '<input type="hidden" id="%1$s" name="%2$s" value="%3$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $img_id ? (string) $img_id : '' ) );
				echo '<span class="anp-image__preview">' . ( $img_id ? wp_get_attachment_image( $img_id, 'thumbnail' ) : '' ) . '</span>';
				printf( '<button type="button" class="button anp-image__choose">%s</button> ', esc_html__( 'Choose image', 'advercio-news-portal-theme' ) );
				printf( '<button type="button" class="button-link anp-image__remove" %2$s>%1$s</button>', esc_html__( 'Remove', 'advercio-news-portal-theme' ), $img_id ? '' : 'hidden' );
				echo '</div>';
				break;

			case 'color':
				printf( '<input type="text" class="anp-color" id="%1$s" name="%2$s" value="%3$s" data-default-color="%4$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ), esc_attr( $field['default'] ) );
				break;

			case 'textarea':
				printf( '<textarea class="large-text" rows="3" id="%1$s" name="%2$s">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $value ) );
				break;

			case 'code':
				printf( '<textarea class="large-text code" rows="5" id="%1$s" name="%2$s" spellcheck="false">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $value ) );
				if ( ! current_user_can( 'unfiltered_html' ) ) {
					echo '<p class="description anp-warning">' . esc_html__( 'Your account cannot save scripts; code will be filtered to safe HTML.', 'advercio-news-portal-theme' ) . '</p>';
				}
				break;

			case 'url':
			case 'email':
			case 'text':
			default:
				printf(
					'<input type="%1$s" class="regular-text" id="%2$s" name="%3$s" value="%4$s">',
					esc_attr( in_array( $type, array( 'url', 'email' ), true ) ? $type : 'text' ),
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
		}
	}

	if ( ! empty( $field['description'] ) ) {
		echo '<p class="description">' . esc_html( $field['description'] ) . '</p>';
	}
	echo '</div>';
}

/**
 * Render a sortable repeater with a <template> row for adding.
 *
 * @param string $name  Input name.
 * @param array  $field Field definition.
 * @param array  $rows  Current rows.
 * @param string $id    Base ID.
 * @param string $path  Dotted path.
 */
function advercio_np_render_repeater( $name, $field, $rows, $id, $path ) {
	$visibility = 'sections.items' === $path ? advercio_np_section_field_visibility() : array();
	$max        = ! empty( $field['max'] ) ? (int) $field['max'] : 0;

	printf(
		'<div class="anp-repeater" data-name="%1$s" data-max="%2$d" data-visibility="%3$s">',
		esc_attr( $name ),
		esc_attr( (string) $max ),
		esc_attr( $visibility ? wp_json_encode( $visibility ) : '' )
	);
	echo '<h3 class="anp-repeater__title">' . esc_html( $field['label'] ) . '</h3>';
	echo '<ol class="anp-repeater__rows">';
	foreach ( array_values( $rows ) as $i => $row ) {
		advercio_np_render_repeater_row( $name . '[' . $i . ']', $field['fields'], $row, $id . '-' . $i );
	}
	echo '</ol>';
	echo '<template class="anp-repeater__template">';
	advercio_np_render_repeater_row( $name . '[__i__]', $field['fields'], array(), $id . '-__i__' );
	echo '</template>';
	printf( '<button type="button" class="button anp-repeater__add">%s</button>', esc_html__( '+ Add row', 'advercio-news-portal-theme' ) );
	echo '</div>';
}

/**
 * Render one repeater row.
 *
 * @param string $name   Row name prefix.
 * @param array  $fields Sub-field definitions.
 * @param array  $row    Row values.
 * @param string $id     Row ID prefix.
 */
function advercio_np_render_repeater_row( $name, $fields, $row, $id ) {
	echo '<li class="anp-row">';
	echo '<div class="anp-row__bar"><span class="anp-row__handle dashicons dashicons-menu" aria-hidden="true"></span><span class="anp-row__summary"></span>';
	echo '<button type="button" class="button-link anp-row__toggle" aria-expanded="true">' . esc_html__( 'Collapse', 'advercio-news-portal-theme' ) . '</button> ';
	echo '<button type="button" class="button-link button-link-delete anp-row__remove">' . esc_html__( 'Remove', 'advercio-news-portal-theme' ) . '</button></div>';
	echo '<div class="anp-row__fields">';
	foreach ( $fields as $key => $sub ) {
		advercio_np_render_field( $name . '[' . $key . ']', $sub, array_key_exists( $key, $row ) ? $row[ $key ] : null, $id . '-' . $key );
	}
	echo '</div></li>';
}

/**
 * Sortable post picker with REST search.
 *
 * @param string $name  Base input name (values posted as name[]).
 * @param int[]  $ids   Selected IDs.
 * @param string $id    Element ID.
 */
function advercio_np_render_posts_picker( $name, $ids, $id ) {
	printf( '<div class="anp-posts" data-name="%s">', esc_attr( $name . '[]' ) );
	echo '<ol class="anp-posts__list">';
	foreach ( $ids as $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			continue;
		}
		$status = 'publish' !== $post->post_status ? ' (' . $post->post_status . ')' : '';
		printf(
			'<li data-id="%1$d"><span class="dashicons dashicons-menu" aria-hidden="true"></span> <span class="anp-posts__title">%2$s</span><input type="hidden" name="%3$s" value="%1$d"> <button type="button" class="button-link anp-posts__remove" aria-label="%4$s">×</button></li>',
			(int) $post_id,
			esc_html( get_the_title( $post ) . $status ),
			esc_attr( $name . '[]' ),
			esc_attr__( 'Remove post', 'advercio-news-portal-theme' )
		);
	}
	echo '</ol>';
	printf(
		'<input type="search" class="regular-text anp-posts__search" id="%1$s" placeholder="%2$s" autocomplete="off"><ul class="anp-posts__results" role="listbox"></ul>',
		esc_attr( $id ),
		esc_attr__( 'Search posts to add…', 'advercio-news-portal-theme' )
	);
	echo '</div>';
}

/**
 * Admin notice after activation pointing to the settings page.
 */
function advercio_np_activation_notice() {
	global $pagenow;
	if ( 'themes.php' !== $pagenow || ! isset( $_GET['activated'] ) || ! current_user_can( 'edit_theme_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	printf(
		'<div class="notice notice-success is-dismissible"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
		esc_html__( 'Advercio News Portal Theme is active.', 'advercio-news-portal-theme' ),
		esc_url( admin_url( 'themes.php?page=advercio-np-settings' ) ),
		esc_html__( 'Configure the homepage →', 'advercio-news-portal-theme' )
	);
}
add_action( 'admin_notices', 'advercio_np_activation_notice' );
