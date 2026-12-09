<?php
/**
 * Navigation helpers: accessible dropdown toggles and menu fallbacks.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add a keyboard-operable submenu toggle button to parent items in the
 * primary menu.
 *
 * @param string   $item_output Item HTML.
 * @param WP_Post  $item        Menu item.
 * @param int      $depth       Depth.
 * @param stdClass $args        Menu args.
 * @return string
 */
function advercio_np_submenu_toggle( $item_output, $item, $depth, $args ) {
	if ( ! isset( $args->theme_location ) || 'primary' !== $args->theme_location ) {
		return $item_output;
	}
	if ( in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
		$item_output .= sprintf(
			'<button class="anp-submenu-toggle" type="button" aria-expanded="false" aria-label="%1$s">%2$s</button>',
			/* translators: %s: menu item title. */
			esc_attr( sprintf( __( '%s submenu', 'advercio-news-portal-theme' ), wp_strip_all_tags( $item->title ) ) ),
			advercio_np_get_icon( 'chevron-down', array( 'size' => 14 ) )
		);
	}
	return $item_output;
}
add_filter( 'walker_nav_menu_start_el', 'advercio_np_submenu_toggle', 10, 4 );

/**
 * Mark the "Home" item current on the front page when menus point at home_url.
 *
 * @param string[] $classes Classes.
 * @param WP_Post  $item    Item.
 * @return string[]
 */
function advercio_np_menu_classes( $classes, $item ) {
	if ( in_array( 'current-menu-item', $classes, true ) || in_array( 'current-menu-ancestor', $classes, true ) ) {
		$classes[] = 'is-active';
	}
	// Article pages: highlight the item for the article's primary category.
	if ( is_singular( 'post' ) && 'taxonomy' === $item->type && 'category' === $item->object ) {
		$term = advercio_np_primary_category( get_queried_object() );
		if ( $term && ( (int) $item->object_id === (int) $term->term_id || term_is_ancestor_of( (int) $item->object_id, $term, 'category' ) ) ) {
			$classes[] = 'is-active';
		}
	}
	return $classes;
}
add_filter( 'nav_menu_css_class', 'advercio_np_menu_classes', 10, 2 );

/**
 * Is this menu item a link to the homepage?
 *
 * @param WP_Post $item Menu item.
 * @return bool
 */
function advercio_np_is_home_item( $item ) {
	if ( in_array( 'anp-menu-home', (array) $item->classes, true ) ) {
		return true;
	}
	return isset( $item->url ) && untrailingslashit( $item->url ) === untrailingslashit( home_url( '/' ) );
}

/**
 * Menu item classes for header menus: the home item becomes an icon box and
 * `anp-icon-{name}` CSS classes (set under Appearance → Menus → CSS Classes)
 * add an icon from the theme library.
 *
 * @param string[] $classes Classes.
 * @param WP_Post  $item    Item.
 * @param stdClass $args    Menu args.
 * @param int      $depth   Depth.
 * @return string[]
 */
function advercio_np_header_menu_classes( $classes, $item, $args, $depth = 0 ) {
	if ( 0 === (int) $depth && isset( $args->theme_location ) && in_array( $args->theme_location, array( 'primary', 'mobile' ), true ) && advercio_np_is_home_item( $item ) ) {
		$classes[] = 'anp-menu-home';
	}
	return array_unique( $classes );
}
add_filter( 'nav_menu_css_class', 'advercio_np_header_menu_classes', 11, 4 );

/**
 * Prepend icons to header menu item titles.
 *
 * @param string   $title Item title (already escaped by core).
 * @param WP_Post  $item  Item.
 * @param stdClass $args  Menu args.
 * @param int      $depth Depth.
 * @return string
 */
function advercio_np_menu_item_title( $title, $item, $args, $depth ) {
	if ( 0 !== (int) $depth || ! isset( $args->theme_location ) || ! in_array( $args->theme_location, array( 'primary', 'mobile' ), true ) ) {
		return $title;
	}
	if ( advercio_np_is_home_item( $item ) ) {
		return advercio_np_get_icon( 'home-solid', array( 'size' => 22 ) ) . '<span class="screen-reader-text">' . $title . '</span>';
	}
	foreach ( (array) $item->classes as $class ) {
		if ( 0 === strpos( (string) $class, 'anp-icon-' ) ) {
			$icon = advercio_np_get_icon( substr( $class, 9 ), array( 'size' => 20 ) );
			if ( $icon ) {
				return $icon . '<span>' . $title . '</span>';
			}
		}
	}
	return $title;
}
add_filter( 'nav_menu_item_title', 'advercio_np_menu_item_title', 10, 4 );

/**
 * Fallback for the primary/mobile menus when no menu is assigned: home + top
 * categories. Uses live category data, never hardcoded IDs.
 *
 * @param array $args wp_nav_menu args.
 */
function advercio_np_menu_fallback( $args ) {
	$args  = (array) $args;
	$terms = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => true,
			'parent'     => 0,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => 11,
			'exclude'    => array( (int) get_option( 'default_category' ) ),
		)
	);
	$class = ! empty( $args['menu_class'] ) ? $args['menu_class'] : 'menu';
	$id    = ! empty( $args['menu_id'] ) ? ' id="' . esc_attr( $args['menu_id'] ) . '"' : '';

	echo '<ul' . $id . ' class="' . esc_attr( $class ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	printf(
		'<li class="menu-item anp-menu-home%1$s"><a href="%2$s"%3$s>%4$s<span class="screen-reader-text">%5$s</span></a></li>',
		is_front_page() ? ' current-menu-item is-active' : '',
		esc_url( home_url( '/' ) ),
		is_front_page() ? ' aria-current="page"' : '',
		advercio_np_get_icon( 'home-solid', array( 'size' => 22 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses'd SVG.
		esc_html__( 'होम', 'advercio-news-portal-theme' )
	);
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$current = is_category( $term->term_id );
			printf(
				'<li class="menu-item%1$s"><a href="%2$s"%3$s>%4$s</a></li>',
				$current ? ' current-menu-item is-active' : '',
				esc_url( get_category_link( $term ) ),
				$current ? ' aria-current="page"' : '',
				esc_html( $term->name )
			);
		}
	}
	echo '</ul>';
}
