<?php
/**
 * Staging only: a long [TEST] article (as on the live site: long Hindi text,
 * share bar, previous/next links, related news and comments) for the
 * sticky-sidebar and related-news tests of v1.2.2.
 *
 *   wp eval-file tests/seed/seed-article.php       # create (prints the URL)
 *   wp eval-file tests/seed/seed-article.php off   # delete it again
 *
 * The article goes into the category with the most posts, so related news
 * comes from real staging posts. It is marked with the meta key
 * _anp_test_article and dated in the past, so it never becomes the newest post.
 *
 * @package Advercio_News_Portal_Theme
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

$anp_existing = get_posts(
	array(
		'post_type'   => 'post',
		'post_status' => 'any',
		'meta_key'    => '_anp_test_article', // phpcs:ignore WordPress.DB.SlowDBQuery
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);

if ( in_array( 'off', isset( $args ) ? (array) $args : array(), true ) ) {
	foreach ( $anp_existing as $anp_id ) {
		wp_delete_post( $anp_id, true );
	}
	WP_CLI::success( sprintf( 'Deleted %d test article(s).', count( $anp_existing ) ) );
	return;
}

if ( $anp_existing ) {
	WP_CLI::line( get_permalink( $anp_existing[0] ) );
	return;
}

$anp_cats = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 1, 'hide_empty' => true ) );
if ( ! $anp_cats ) {
	WP_CLI::error( 'No categories with posts: run tests/seed/seed.php first.' );
}

$anp_para = '[TEST] यह परीक्षण हेतु बनाया गया लंबा लेख है। इसका उद्देश्य लेख पृष्ठ पर साइडबार और संबंधित ख़बरों की जाँच करना है। इस अनुच्छेद में कई पंक्तियाँ हैं ताकि लेख उतना ही लंबा हो जितना वास्तविक वेबसाइट पर होता है, और पाठक को पढ़ते समय पूरे पृष्ठ पर दाहिनी ओर साइडबार दिखाई दे।';
$anp_body = '';
for ( $anp_i = 1; $anp_i <= 22; $anp_i++ ) {
	$anp_body .= "<!-- wp:paragraph -->\n<p>" . $anp_para . ' (' . $anp_i . ")</p>\n<!-- /wp:paragraph -->\n\n";
	if ( 0 === $anp_i % 7 ) {
		$anp_body .= "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">[TEST] उपशीर्षक " . $anp_i . "</h2>\n<!-- /wp:heading -->\n\n";
	}
}

$anp_id = wp_insert_post(
	array(
		'post_title'     => '[TEST] लंबा लेख — साइडबार और संबंधित ख़बरों की जाँच',
		'post_content'   => $anp_body,
		'post_status'    => 'publish',
		'post_category'  => array( $anp_cats[0]->term_id ),
		'post_date'      => gmdate( 'Y-m-d H:i:s', strtotime( '-40 days' ) ),
		'comment_status' => 'open',
		'meta_input'     => array( '_anp_test_article' => 1 ),
	),
	true
);
if ( is_wp_error( $anp_id ) ) {
	WP_CLI::error( $anp_id->get_error_message() );
}
wp_insert_comment(
	array(
		'comment_post_ID'  => $anp_id,
		'comment_author'   => '[TEST] पाठक',
		'comment_content'  => '[TEST] परीक्षण टिप्पणी।',
		'comment_approved' => 1,
	)
);
WP_CLI::line( get_permalink( $anp_id ) );
