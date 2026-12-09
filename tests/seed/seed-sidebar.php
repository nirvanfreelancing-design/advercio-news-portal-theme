<?php
/**
 * Staging only: fill the article sidebar with real widgets for the sidebar tests.
 *
 *   wp eval-file tests/seed/seed-sidebar.php          # reported layout (search, YouTube, links)
 *   wp eval-file tests/seed/seed-sidebar.php full     # every supported widget type
 *   wp eval-file tests/seed/seed-sidebar.php off      # restore the widgets saved on the first run
 *
 * The YouTube oEmbed request is answered by tests/seed/mu-anp-test-oembed.php,
 * so no network is needed. Pages and the menu it creates are marked as test
 * fixtures ([TEST] in the content) and are reused on later runs.
 *
 * Never run against production.
 *
 * @package Advercio_News_Portal_Theme
 */

// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- WP-CLI script scope.

$anp_mode   = isset( $args[0] ) ? $args[0] : 'reported';
$anp_backup = 'anp_test_sidebar_backup';

if ( 'off' === $anp_mode ) {
	$saved = get_option( $anp_backup );
	if ( $saved ) {
		update_option( 'sidebars_widgets', $saved['sidebars'] );
		foreach ( $saved['options'] as $name => $value ) {
			update_option( $name, $value );
		}
		delete_option( $anp_backup );
	}
	$s           = get_option( 'advercio_np_settings', array() );
	$s['ads']    = isset( $s['ads'] ) ? $s['ads'] : array();
	$s['ads']['sidebar'] = array( 'enabled' => false, 'device' => 'all', 'label' => true, 'code' => '' );
	update_option( 'advercio_np_settings', $s );
	WP_CLI::success( 'Sidebar widgets restored.' );
	return;
}

$anp_widget_options = array( 'widget_block', 'widget_nav_menu', 'widget_media_video', 'widget_custom_html', 'widget_text', 'widget_advercio_np_video', 'widget_advercio_np_posts', 'widget_advercio_np_social' );
if ( ! get_option( $anp_backup ) ) {
	$options = array();
	foreach ( $anp_widget_options as $name ) {
		$options[ $name ] = get_option( $name, array() );
	}
	add_option( $anp_backup, array( 'sidebars' => get_option( 'sidebars_widgets' ), 'options' => $options ), '', false );
}

/**
 * Find or create a fixture page.
 *
 * @param string $title Title.
 * @param string $slug  Slug.
 * @return int
 */
function anp_test_sidebar_page( $title, $slug ) {
	$page = get_page_by_path( $slug );
	if ( $page ) {
		return $page->ID;
	}
	return (int) wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => '[TEST] ' . $title,
		)
	);
}

// Important links menu from real pages.
$anp_menu = wp_get_nav_menu_object( 'महत्वपूर्ण लिंक' );
$anp_menu_id = $anp_menu ? $anp_menu->term_id : wp_create_nav_menu( 'महत्वपूर्ण लिंक' );
if ( ! wp_get_nav_menu_items( $anp_menu_id ) ) {
	wp_update_nav_menu_item( $anp_menu_id, 0, array( 'menu-item-title' => 'होम', 'menu-item-url' => home_url( '/' ), 'menu-item-type' => 'custom', 'menu-item-status' => 'publish' ) );
	foreach ( array( array( 'हमारे बारे में', 'about-us' ), array( 'गोपनीयता नीति', 'privacy-policy-test' ), array( 'वेब स्टोरीज़', 'web-stories-test' ), array( 'संपर्क करें', 'contact-test' ) ) as $anp_p ) {
		wp_update_nav_menu_item(
			$anp_menu_id,
			0,
			array(
				'menu-item-object-id' => anp_test_sidebar_page( $anp_p[0], $anp_p[1] ),
				'menu-item-object'    => 'page',
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
			)
		);
	}
}

$anp_yt_url = 'https://www.youtube.com/watch?v=TESTsidebar';

$anp_blocks = array(
	2 => array( 'content' => '<!-- wp:search {"label":"खोजें","buttonText":"खोजें"} /-->' ),
	3 => array( 'content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2 class="wp-block-heading">वीडियो</h2><!-- /wp:heading --><!-- wp:embed {"url":"' . $anp_yt_url . '","type":"video","providerNameSlug":"youtube","responsive":true,"className":"wp-embed-aspect-16-9 wp-has-aspect-ratio"} --><figure class="wp-block-embed is-type-video is-provider-youtube wp-block-embed-youtube wp-embed-aspect-16-9 wp-has-aspect-ratio"><div class="wp-block-embed__wrapper">' . "\n" . $anp_yt_url . "\n" . '</div></figure><!-- /wp:embed --></div><!-- /wp:group -->' ),
	4 => array( 'content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2 class="wp-block-heading">ताज़ा ख़बरें</h2><!-- /wp:heading --><!-- wp:latest-posts {"postsToShow":4,"displayPostDate":true} /--></div><!-- /wp:group -->' ),
	5 => array( 'content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2 class="wp-block-heading">श्रेणियाँ</h2><!-- /wp:heading --><!-- wp:categories {"showPostCounts":true} /--></div><!-- /wp:group -->' ),
	6 => array( 'content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2 class="wp-block-heading">पृष्ठ</h2><!-- /wp:heading --><!-- wp:page-list /--></div><!-- /wp:group -->' ),
	7 => array( 'content' => '<!-- wp:image {"sizeSlug":"full","linkDestination":"custom"} --><figure class="wp-block-image size-full"><a href="' . esc_url( home_url( '/' ) ) . '"><img src="' . esc_url( get_theme_root_uri() . '/advercio-news-portal-theme/tests/fixtures/social/media/fb-tall.jpg' ) . '" alt="[TEST] विज्ञापन"/></a></figure><!-- /wp:image -->' ),
	8 => array( 'content' => '<!-- wp:social-links --><ul class="wp-block-social-links"><!-- wp:social-link {"url":"https://www.youtube.com/@test","service":"youtube"} /--><!-- wp:social-link {"url":"https://www.facebook.com/test","service":"facebook"} /--></ul><!-- /wp:social-links -->' ),
	'_multiwidget' => 1,
);
update_option( 'widget_block', $anp_blocks );
update_option( 'widget_nav_menu', array( 2 => array( 'title' => 'महत्वपूर्ण लिंक', 'nav_menu' => $anp_menu_id ), '_multiwidget' => 1 ) );
update_option( 'widget_media_video', array( 2 => array( 'title' => 'वीडियो (Video widget)', 'url' => $anp_yt_url, 'attachment_id' => 0, 'preload' => 'metadata', 'loop' => false, 'content' => '' ), '_multiwidget' => 1 ) );
update_option( 'widget_custom_html', array( 2 => array( 'title' => 'सूचना', 'content' => '<p>[TEST] कस्टम HTML विजेट: <a href="' . esc_url( home_url( '/' ) ) . '">लिंक</a></p><table><tr><td>बहुत लंबी पंक्ति_बिना_अंतराल_के_जो_साइडबार_से_बाहर_नहीं_जानी_चाहिए_0123456789</td></tr></table>' ), '_multiwidget' => 1 ) );
update_option( 'widget_advercio_np_video', array( 2 => array( 'title' => 'ताज़ा वीडियो', 'source' => 'auto', 'url' => '', 'show_date' => 1 ), '_multiwidget' => 1 ) );
update_option( 'widget_advercio_np_posts', array( 2 => array( 'title' => 'संबंधित ख़बरें', 'source' => 'related', 'count' => 4, 'thumbs' => 1, 'show_date' => 1 ), '_multiwidget' => 1 ) );
update_option( 'widget_advercio_np_social', array( 2 => array( 'title' => 'हमसे जुड़ें' ), '_multiwidget' => 1 ) );

$anp_sidebars = get_option( 'sidebars_widgets' );
if ( 'full' === $anp_mode ) {
	$anp_sidebars['sidebar-1'] = array( 'block-2', 'advercio_np_video-2', 'block-3', 'nav_menu-2', 'advercio_np_posts-2', 'block-4', 'block-7', 'block-5', 'media_video-2', 'block-6', 'advercio_np_social-2', 'block-8', 'custom_html-2' );
	$s = get_option( 'advercio_np_settings', array() );
	$s['ads']['sidebar'] = array( 'enabled' => true, 'device' => 'all', 'label' => true, 'code' => '<a href="' . esc_url( home_url( '/' ) ) . '"><img src="' . esc_url( get_theme_root_uri() . '/advercio-news-portal-theme/tests/fixtures/social/media/fb-wide.jpg' ) . '" width="1200" height="360" alt="[TEST] Ad"></a>' );
	update_option( 'advercio_np_settings', $s );
} else {
	// As reported: search, YouTube video, important links.
	$anp_sidebars['sidebar-1'] = array( 'block-2', 'block-3', 'nav_menu-2' );
}
update_option( 'sidebars_widgets', $anp_sidebars );
WP_CLI::success( 'Sidebar seeded (' . $anp_mode . '): ' . implode( ', ', $anp_sidebars['sidebar-1'] ) );
