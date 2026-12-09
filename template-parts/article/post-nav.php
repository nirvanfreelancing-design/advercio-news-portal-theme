<?php
/**
 * Previous / next article navigation.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

the_post_navigation(
	array(
		'prev_text'          => '<span class="anp-post-nav__dir">' . esc_html__( 'पिछली ख़बर', 'advercio-news-portal-theme' ) . '</span><span class="anp-post-nav__title">%title</span>',
		'next_text'          => '<span class="anp-post-nav__dir">' . esc_html__( 'अगली ख़बर', 'advercio-news-portal-theme' ) . '</span><span class="anp-post-nav__title">%title</span>',
		'class'              => 'anp-post-nav',
		'screen_reader_text' => __( 'Article navigation', 'advercio-news-portal-theme' ),
	)
);
