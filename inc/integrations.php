<?php
/**
 * Advercio ecosystem and third-party integration points.
 *
 * The theme has no hard dependency on any plugin. Integrations happen only
 * through the documented hooks below (see ARCHITECTURE.md §Integration
 * contracts). Nothing here calls undocumented plugin internals.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Public API
 * ---------------------------------------------------------------------- */

/**
 * Public: design tokens for Advercio Visual Builder and other consumers.
 *
 * @return array<string,string>
 */
function advercio_np_get_design_tokens() {
	return advercio_np_design_tokens();
}

/**
 * Public: the request's template context string.
 *
 * @return string front-page|single|page|category|tag|author|date|search|404|home|archive
 */
function advercio_np_template_context() {
	if ( is_front_page() ) {
		return 'front-page';
	}
	if ( is_404() ) {
		return '404';
	}
	if ( is_search() ) {
		return 'search';
	}
	if ( is_singular( 'post' ) ) {
		return 'single';
	}
	if ( is_page() ) {
		return 'page';
	}
	if ( is_singular() ) {
		return 'single-' . get_post_type();
	}
	if ( is_category() ) {
		return 'category';
	}
	if ( is_tag() ) {
		return 'tag';
	}
	if ( is_author() ) {
		return 'author';
	}
	if ( is_date() ) {
		return 'date';
	}
	if ( is_home() ) {
		return 'home';
	}
	return 'archive';
}

/* -------------------------------------------------------------------------
 * Advercio Visual Builder
 * ---------------------------------------------------------------------- */

/**
 * Let Advercio Visual Builder (or any builder) take over a template it was
 * explicitly assigned. Runs early (priority 5) so plugins that hook
 * template_include at the default priority still win.
 *
 * Contract: return an absolute path to a readable PHP template from the
 * `advercio_np_builder_template` filter, or '' to keep the theme template.
 *
 * @param string $template Template path chosen by WordPress.
 * @return string
 */
function advercio_np_builder_template_include( $template ) {
	/**
	 * Filter: supply a builder template for this request.
	 *
	 * @param string $override Absolute template path or ''.
	 * @param string $context  Template context (see advercio_np_template_context()).
	 * @param string $template Theme template WordPress selected.
	 */
	$override = (string) apply_filters( 'advercio_np_builder_template', '', advercio_np_template_context(), $template );
	if ( $override && is_readable( $override ) && '.php' === substr( $override, -4 ) ) {
		return $override;
	}
	return $template;
}
add_filter( 'template_include', 'advercio_np_builder_template_include', 5 );

/* -------------------------------------------------------------------------
 * Advercio Story Studio
 * ---------------------------------------------------------------------- */

/**
 * Whether a post is rendered by an explicitly assigned Story Studio
 * immersive layout. When true the theme does not inject ads, sidebars or
 * related posts into the content.
 *
 * Contract: Story Studio sets post meta `_advercio_story_layout` (non-empty)
 * or answers the `advercio_np_is_story_studio` filter.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function advercio_np_is_story_studio( $post_id ) {
	$is = '' !== (string) get_post_meta( (int) $post_id, '_advercio_story_layout', true );

	/**
	 * Filter: whether a post uses a Story Studio immersive layout.
	 *
	 * @param bool $is      Is immersive.
	 * @param int  $post_id Post ID.
	 */
	return (bool) apply_filters( 'advercio_np_is_story_studio', $is, (int) $post_id );
}

/* -------------------------------------------------------------------------
 * SEO plugins (Advercio SEO, Yoast, Rank Math, …)
 * ---------------------------------------------------------------------- */

/**
 * The theme outputs no meta description, Open Graph tags or JSON-LD schema:
 * that is the SEO plugin's responsibility. It relies on `title-tag` support so
 * SEO plugins control <title>. This flag is exposed for plugins that want to
 * confirm the theme will not emit competing metadata.
 *
 * @return bool Always false.
 */
function advercio_np_outputs_seo_meta() {
	return (bool) apply_filters( 'advercio_np_outputs_seo_meta', false );
}

/* -------------------------------------------------------------------------
 * Template action hooks (documented layout hooks)
 * ---------------------------------------------------------------------- */

/**
 * Fire a documented layout hook. Wrapper keeps hook names consistent.
 *
 * Hooks: advercio_np_before_header, advercio_np_after_header,
 * advercio_np_before_main, advercio_np_after_main,
 * advercio_np_before_footer, advercio_np_after_footer,
 * advercio_np_before_home_section, advercio_np_after_home_section,
 * advercio_np_article_before_content, advercio_np_article_after_content.
 *
 * @param string $name Hook suffix.
 * @param mixed  ...$args Arguments.
 */
function advercio_np_hook( $name, ...$args ) {
	do_action( 'advercio_np_' . $name, ...$args );
}

/**
 * Panchang text: the editor-entered value, overridable by a provider plugin.
 *
 * @return string
 */
function advercio_np_panchang_text() {
	/**
	 * Filter the Panchang / Vikram Samvat text. Providers must supply verified
	 * data; return '' to hide.
	 *
	 * @param string $text Text from settings.
	 */
	return trim( (string) apply_filters( 'advercio_np_panchang_text', (string) advercio_np_get_setting( 'general.panchang_text' ) ) );
}
