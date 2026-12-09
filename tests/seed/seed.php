<?php
/**
 * Staging test-data seeder. NOT part of the theme package.
 *
 * Run: wp eval-file tests/seed/seed.php
 *
 * Creates categories, menus, and fixture posts (marked "[TEST]" in their
 * content and tagged `anp-test-fixture`) covering the content variations in
 * TESTING.md: long Hindi/English/mixed headlines, missing images, unusual
 * image ratios, empty categories, video and gallery posts, drafts/private
 * posts that must never appear publicly.
 *
 * @package Advercio_News_Portal_Theme
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

mt_srand( 42 );

/**
 * Generate a solid-colour test image with GD and import it.
 */
function anp_seed_image( $w, $h, $label, $rgb ) {
	$img = imagecreatetruecolor( $w, $h );
	$bg  = imagecolorallocate( $img, $rgb[0], $rgb[1], $rgb[2] );
	imagefilledrectangle( $img, 0, 0, $w, $h, $bg );
	$fg = imagecolorallocate( $img, 255, 255, 255 );
	for ( $i = 0; $i < 6; $i++ ) {
		$c = imagecolorallocatealpha( $img, 255, 255, 255, 100 );
		imagefilledellipse( $img, mt_rand( 0, $w ), mt_rand( 0, $h ), mt_rand( 60, 300 ), mt_rand( 60, 300 ), $c );
	}
	imagestring( $img, 5, 16, 16, 'TEST IMAGE ' . $label . ' ' . $w . 'x' . $h, $fg );
	$tmp = wp_tempnam( 'anp-seed' ) . '.jpg';
	imagejpeg( $img, $tmp, 82 );
	imagedestroy( $img );
	$id = media_handle_sideload( array( 'name' => 'anp-test-' . sanitize_title( $label ) . '.jpg', 'tmp_name' => $tmp ), 0, 'Test image ' . $label );
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', 'परीक्षण चित्र ' . $label );
	return $id;
}

// Categories (slug => name). "empty" stays without posts on purpose.
$cats = array(
	'rashtra'    => 'राष्ट्र',
	'samaj'      => 'समाज',
	'sanskriti'  => 'संस्कृति',
	'shiksha'    => 'शिक्षा',
	'dharm'      => 'धर्म',
	'uttar-pradesh' => 'उत्तर प्रदेश',
	'vichar'     => 'विचार',
	'vishesh'    => 'विशेष',
	'media'      => 'मीडिया',
	'video'      => 'वीडियो',
	'photo-gallery' => 'फोटो गैलरी',
	'khali'      => 'खाली श्रेणी',
);
$cat_ids = array();
foreach ( $cats as $slug => $name ) {
	$term = term_exists( $slug, 'category' );
	if ( ! $term ) {
		$term = wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
	}
	$cat_ids[ $slug ] = (int) ( is_array( $term ) ? $term['term_id'] : $term );
}

$titles = array(
	'अयोध्या में भव्य दीपोत्सव की तैयारियाँ पूरी, लाखों दीयों से जगमगाएगा सरयू तट',
	'ग्रामीण विद्यालयों में डिजिटल शिक्षा अभियान का दूसरा चरण शुरू',
	'लखनऊ में सामाजिक समरसता सम्मेलन, विभिन्न समाजों के प्रतिनिधि हुए शामिल',
	'संस्कृत भाषा के संरक्षण हेतु विश्वविद्यालयों में नए पाठ्यक्रम',
	'स्वदेशी उत्पादों के प्रति युवाओं में बढ़ती रुचि: एक विश्लेषण',
	'Seva camp in Prayagraj provides free health check-ups to thousands of pilgrims',
	'ग्राम स्वराज की अवधारणा और आज का भारत — विचार गोष्ठी में विद्वानों ने रखे अपने विचार, कहा आत्मनिर्भर गाँव ही समृद्ध राष्ट्र की नींव हैं और इस दिशा में सामूहिक प्रयास आवश्यक हैं',
	'AI और भारतीय भाषाएँ: Technology के युग में हिंदी का भविष्य',
	'पर्यावरण संरक्षण के लिए वृक्षारोपण अभियान, एक लाख पौधे लगाए गए',
	'काशी के घाटों पर गंगा आरती का अलौकिक दृश्य',
	'महिला स्वयं सहायता समूहों ने बदली गाँव की तस्वीर',
	'राष्ट्रीय शिक्षा नीति के तीन वर्ष: क्या बदला, क्या बाकी है',
	'A very long English headline to test wrapping behaviour across cards in the homepage layout and archive templates without breaking',
	'बुंदेलखंड में जल संरक्षण की पारंपरिक विधियों का पुनर्जीवन',
	'युवा उद्यमियों के लिए स्टार्टअप प्रशिक्षण शिविर',
	'लोक कलाओं के संरक्षण में जुटे कलाकारों का सम्मान',
);

$palette = array( array( 20, 43, 69 ), array( 237, 112, 21 ), array( 165, 29, 22 ), array( 46, 110, 90 ), array( 90, 70, 140 ), array( 30, 100, 150 ) );
$sizes   = array( array( 1600, 900 ), array( 1200, 800 ), array( 800, 1200 ), array( 1000, 1000 ), array( 2000, 600 ) );
$images  = array();
foreach ( $sizes as $i => $s ) {
	$images[] = anp_seed_image( $s[0], $s[1], 'R' . ( $i + 1 ), $palette[ $i % count( $palette ) ] );
}

$author = get_user_by( 'login', 'admin' );
wp_update_user( array( 'ID' => $author->ID, 'display_name' => 'संपादक मंडल', 'description' => 'विश्व संवाद केंद्र, अवध का संपादकीय दल। (परीक्षण विवरण)' ) );

$body = "<!-- wp:paragraph --><p>[TEST] यह परीक्षण हेतु बनाई गई सामग्री है। विश्व संवाद केंद्र अवध द्वारा प्रकाशित समाचार का यह प्रथम अनुच्छेद है जिसमें घटना का संक्षिप्त विवरण दिया गया है।</p><!-- /wp:paragraph -->\n"
	. "<!-- wp:paragraph --><p>दूसरे अनुच्छेद में घटना की पृष्ठभूमि और संबंधित तथ्यों का उल्लेख है। लंबे हिंदी लेखों की पठनीयता जाँचने के लिए यह पाठ पर्याप्त लंबाई का रखा गया है ताकि पंक्ति की ऊँचाई, अक्षर आकार और अनुच्छेदों के बीच की दूरी का परीक्षण हो सके।</p><!-- /wp:paragraph -->\n"
	. "<!-- wp:heading --><h2 class=\"wp-block-heading\">मुख्य बिंदु</h2><!-- /wp:heading -->\n"
	. "<!-- wp:list --><ul class=\"wp-block-list\"><li>पहला महत्वपूर्ण बिंदु</li><li>दूसरा महत्वपूर्ण बिंदु</li><li>तीसरा बिंदु, English mixed text</li></ul><!-- /wp:list -->\n"
	. "<!-- wp:paragraph --><p>तीसरा अनुच्छेद। इसके बाद लेख के मध्य में विज्ञापन स्थान का परीक्षण किया जाएगा।</p><!-- /wp:paragraph -->\n"
	. "<!-- wp:quote --><blockquote class=\"wp-block-quote\"><p>राष्ट्र सर्वोपरि है, समाज उसकी शक्ति है।</p><cite>परीक्षण उद्धरण</cite></blockquote><!-- /wp:quote -->\n"
	. "<!-- wp:paragraph --><p>चौथा अनुच्छेद, लेख का समापन।</p><!-- /wp:paragraph -->\n"
	. "<!-- wp:table --><figure class=\"wp-block-table\"><table><thead><tr><th>वर्ष</th><th>संख्या</th></tr></thead><tbody><tr><td>2025</td><td>1,200</td></tr><tr><td>2026</td><td>1,850</td></tr></tbody></table></figure><!-- /wp:table -->";

$slugs   = array( 'rashtra', 'samaj', 'sanskriti', 'shiksha', 'dharm', 'uttar-pradesh', 'vichar', 'vishesh', 'media' );
$created = 0;
$now     = time();
for ( $n = 0; $n < 54; $n++ ) {
	$slug  = $slugs[ $n % count( $slugs ) ];
	$title = $titles[ $n % count( $titles ) ];
	$id    = wp_insert_post(
		array(
			'post_title'    => $title,
			'post_content'  => $body,
			'post_excerpt'  => 0 === $n % 3 ? 'यह परीक्षण समाचार का सारांश है जो कार्ड और स्लाइडर में दिखाई देता है।' : '',
			'post_status'   => 'publish',
			'post_author'   => $author->ID,
			'post_date'     => wp_date( 'Y-m-d H:i:s', $now - $n * 5 * HOUR_IN_SECONDS ),
			'post_category' => array( $cat_ids[ $slug ] ),
			'tags_input'    => array( 'anp-test-fixture', 'अवध' ),
		)
	);
	if ( 7 !== $n % 11 ) { // Some posts deliberately have no featured image.
		set_post_thumbnail( $id, $images[ $n % count( $images ) ] );
	}
	if ( $n < 4 ) {
		update_post_meta( $id, '_advercio_np_featured', '1' );
		update_post_meta( $id, '_advercio_np_featured_priority', $n + 1 );
	}
	if ( $n < 6 ) {
		update_post_meta( $id, '_advercio_np_breaking', '1' );
	}
	++$created;
}

// Video posts.
$videos = array( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://youtu.be/aqz-KE-bpKQ', 'https://www.youtube.com/watch?v=ScMzIvxBSi4', 'https://www.youtube.com/watch?v=jNQXAC9IVRw' );
foreach ( $videos as $i => $url ) {
	$id = wp_insert_post(
		array(
			'post_title'    => 'वीडियो: ' . $titles[ ( $i + 3 ) % count( $titles ) ],
			'post_content'  => "<!-- wp:paragraph --><p>[TEST] वीडियो समाचार।</p><!-- /wp:paragraph -->",
			'post_status'   => 'publish',
			'post_author'   => $author->ID,
			'post_date'     => wp_date( 'Y-m-d H:i:s', $now - ( $i * 7 + 2 ) * HOUR_IN_SECONDS ),
			'post_category' => array( $cat_ids['video'] ),
			'tags_input'    => array( 'anp-test-fixture' ),
		)
	);
	set_post_format( $id, 'video' );
	update_post_meta( $id, '_advercio_np_video_url', $url );
	update_post_meta( $id, '_advercio_np_video_duration', ( 3 + $i ) . ':' . str_pad( (string) ( 10 + $i * 7 ), 2, '0', STR_PAD_LEFT ) );
	set_post_thumbnail( $id, $images[ $i % count( $images ) ] );
}

// Gallery posts.
for ( $i = 0; $i < 5; $i++ ) {
	$id = wp_insert_post(
		array(
			'post_title'    => 'फोटो गैलरी: ' . $titles[ ( $i + 8 ) % count( $titles ) ],
			'post_content'  => '<!-- wp:gallery {"linkTo":"none"} --><figure class="wp-block-gallery has-nested-images columns-default is-cropped"><!-- wp:image {"id":' . $images[0] . '} --><figure class="wp-block-image"><img src="' . esc_url( wp_get_attachment_url( $images[0] ) ) . '" alt="" class="wp-image-' . $images[0] . '"/></figure><!-- /wp:image --><!-- wp:image {"id":' . $images[1] . '} --><figure class="wp-block-image"><img src="' . esc_url( wp_get_attachment_url( $images[1] ) ) . '" alt="" class="wp-image-' . $images[1] . '"/></figure><!-- /wp:image --></figure><!-- /wp:gallery -->',
			'post_status'   => 'publish',
			'post_author'   => $author->ID,
			'post_date'     => wp_date( 'Y-m-d H:i:s', $now - ( $i * 9 + 4 ) * HOUR_IN_SECONDS ),
			'post_category' => array( $cat_ids['photo-gallery'] ),
			'tags_input'    => array( 'anp-test-fixture' ),
		)
	);
	set_post_format( $id, 'gallery' );
	set_post_thumbnail( $id, $images[ ( $i + 1 ) % count( $images ) ] );
}

// Remove WordPress's sample content so it does not compete with fixtures.
foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page' ) as $sample => $type ) {
	$found = get_page_by_path( $sample, OBJECT, $type );
	if ( $found ) {
		wp_delete_post( $found->ID, true );
	}
}

// Non-public posts that must never surface (checked by tests).
wp_insert_post( array( 'post_title' => 'DRAFT-SHOULD-NOT-APPEAR', 'post_status' => 'draft', 'post_category' => array( $cat_ids['rashtra'] ), 'post_content' => '[TEST]' ) );
wp_insert_post( array( 'post_title' => 'PRIVATE-SHOULD-NOT-APPEAR', 'post_status' => 'private', 'post_category' => array( $cat_ids['rashtra'] ), 'post_content' => '[TEST]' ) );
$pw = wp_insert_post( array( 'post_title' => 'PASSWORD-SHOULD-NOT-APPEAR', 'post_status' => 'publish', 'post_password' => 'x', 'post_category' => array( $cat_ids['rashtra'] ), 'post_content' => '[TEST]', 'post_date' => wp_date( 'Y-m-d H:i:s', $now + 60 - 120 ) ) );
update_post_meta( $pw, '_advercio_np_featured', '1' );
update_post_meta( $pw, '_advercio_np_breaking', '1' );

// Pages.
$pages = array();
foreach ( array( 'about' => 'हमारे बारे में', 'contact' => 'संपर्क', 'media-kit' => 'मीडिया किट', 'privacy-policy' => 'गोपनीयता नीति', 'terms' => 'नियम एवं शर्तें' ) as $slug => $title ) {
	$existing = get_page_by_path( $slug );
	$pages[ $slug ] = $existing ? $existing->ID : wp_insert_post( array( 'post_type' => 'page', 'post_name' => $slug, 'post_title' => $title, 'post_status' => 'publish', 'post_content' => '<!-- wp:paragraph --><p>[TEST] ' . $title . '</p><!-- /wp:paragraph -->' ) );
}
update_option( 'wp_page_for_privacy_policy', $pages['privacy-policy'] );

// Menus.
function anp_seed_menu( $name, $location, $items ) {
	$menu = wp_get_nav_menu_object( $name );
	$id   = $menu ? $menu->term_id : wp_create_nav_menu( $name );
	foreach ( wp_get_nav_menu_items( $id ) ?: array() as $old ) {
		wp_delete_post( $old->ID, true );
	}
	$parent_map = array();
	foreach ( $items as $key => $item ) {
		$args = array( 'menu-item-status' => 'publish', 'menu-item-title' => $item['title'] );
		if ( isset( $item['cat'] ) ) {
			$args += array( 'menu-item-type' => 'taxonomy', 'menu-item-object' => 'category', 'menu-item-object-id' => $item['cat'] );
		} elseif ( isset( $item['page'] ) ) {
			$args += array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $item['page'] );
		} else {
			$args += array( 'menu-item-type' => 'custom', 'menu-item-url' => $item['url'] );
		}
		if ( isset( $item['classes'] ) ) {
			$args['menu-item-classes'] = $item['classes'];
		}
		if ( isset( $item['parent'] ) ) {
			$args['menu-item-parent-id'] = $parent_map[ $item['parent'] ];
		}
		$parent_map[ $key ] = wp_update_nav_menu_item( $id, 0, $args );
	}
	$locations              = get_theme_mod( 'nav_menu_locations', array() );
	$locations[ $location ] = $id;
	set_theme_mod( 'nav_menu_locations', $locations );
}

// Reference order; every category item gets a sub-menu (dropdown chevrons in
// the reference); video + gallery are highlighted at the end of the bar via
// the theme's menu CSS classes.
$primary = array( 'home' => array( 'title' => 'होम', 'url' => home_url( '/' ) ) );
foreach ( array( 'rashtra', 'samaj', 'sanskriti', 'shiksha', 'dharm', 'vichar', 'uttar-pradesh', 'vishesh', 'media', 'video', 'photo-gallery' ) as $slug ) {
	$primary[ $slug ] = array( 'title' => $cats[ $slug ], 'cat' => $cat_ids[ $slug ] );
	if ( ! in_array( $slug, array( 'video', 'photo-gallery' ), true ) ) {
		$primary[ 'sub-' . $slug ] = array( 'title' => $cats[ $slug ] . ' — सभी', 'cat' => $cat_ids[ $slug ], 'parent' => $slug );
	}
}
$primary['video']['classes']         = 'anp-menu-end anp-highlight anp-icon-video-solid';
$primary['photo-gallery']['classes'] = 'anp-icon-image';
$primary['sub1'] = array( 'title' => 'संपादकीय', 'cat' => $cat_ids['vichar'], 'parent' => 'vichar' );
$primary['sub2'] = array( 'title' => 'खाली श्रेणी', 'cat' => $cat_ids['khali'], 'parent' => 'vichar' );
anp_seed_menu( 'Primary (test)', 'primary', $primary );
anp_seed_menu( 'Top bar (test)', 'topbar', array( array( 'title' => 'हमारे बारे में', 'page' => $pages['about'] ), array( 'title' => 'संपर्क', 'page' => $pages['contact'] ), array( 'title' => 'मीडिया किट', 'page' => $pages['media-kit'] ) ) );
anp_seed_menu( 'Footer quick (test)', 'footer', array( array( 'title' => 'हमारे बारे में', 'page' => $pages['about'] ), array( 'title' => 'संपर्क', 'page' => $pages['contact'] ), array( 'title' => 'गोपनीयता नीति', 'page' => $pages['privacy-policy'] ), array( 'title' => 'उपयोग की शर्तें', 'page' => $pages['terms'] ) ) );
anp_seed_menu( 'Footer important (test)', 'footer-2', array( array( 'title' => 'हमारे बारे में', 'page' => $pages['about'] ), array( 'title' => 'मीडिया किट', 'page' => $pages['media-kit'] ), array( 'title' => 'संपर्क', 'page' => $pages['contact'] ) ) );
anp_seed_menu( 'Legal (test)', 'legal', array( array( 'title' => 'गोपनीयता नीति', 'page' => $pages['privacy-policy'] ), array( 'title' => 'नियम एवं शर्तें', 'page' => $pages['terms'] ) ) );

// No logo image: the reference uses the text wordmark (VSK / Awadh), which
// the theme renders from settings. (Image logos are covered by a test that
// sets custom_logo temporarily.)
remove_theme_mod( 'custom_logo' );

update_option( 'blogname', 'VSK Awadh' );
update_option( 'blogdescription', 'राष्ट्र | समाज | संस्कृति' );
$GLOBALS['wp_rewrite']->set_permalink_structure( '/%postname%/' );
update_option( 'timezone_string', 'Asia/Kolkata' );
flush_rewrite_rules();

// Theme settings for the fixture site (category IDs looked up, not hardcoded).
$icons = array( 'rashtra' => 'flag-solid', 'samaj' => 'people-solid', 'sanskriti' => 'temple-solid', 'shiksha' => 'mortarboard', 'dharm' => 'om', 'uttar-pradesh' => 'state-map', 'vichar' => 'book-solid', 'vishesh' => 'image-solid' );
$shortcuts = array();
foreach ( $icons as $slug => $icon ) {
	$shortcuts[] = array( 'enabled' => true, 'category' => $cat_ids[ $slug ], 'label' => '', 'icon' => $icon, 'url' => '' );
}
// Reference composition first (four quarter-width category blocks, then
// video 9/24 + special 8/24 + campaign box 7/24), followed by extra sections
// that exercise the other layouts in tests.
$sections   = array();
$sections[] = array( 'enabled' => true, 'type' => 'featured' );
$sections[] = array( 'enabled' => true, 'type' => 'shortcuts' );
foreach ( array( 'rashtra', 'samaj', 'sanskriti', 'uttar-pradesh' ) as $slug ) {
	$sections[] = array( 'enabled' => true, 'type' => 'category', 'category' => $cat_ids[ $slug ], 'icon' => $icons[ $slug ], 'limit' => 3, 'layout' => 'lead-bullets', 'width' => 'quarter', 'source' => 'category' );
}
$sections[] = array( 'enabled' => true, 'type' => 'video', 'width' => 'wide-third', 'icon' => 'play-circle' );
$sections[] = array( 'enabled' => true, 'type' => 'special', 'width' => 'third', 'icon' => 'image-solid', 'limit' => 2 );
$sections[] = array( 'enabled' => true, 'type' => 'banner', 'width' => 'narrow-third' );
$sections[] = array( 'enabled' => true, 'type' => 'gallery' );
foreach ( array( 'shiksha', 'dharm' ) as $slug ) {
	$sections[] = array( 'enabled' => true, 'type' => 'category', 'category' => $cat_ids[ $slug ], 'icon' => $icons[ $slug ], 'limit' => 5, 'layout' => 'lead-list', 'width' => 'third', 'source' => 'category' );
}
$sections[] = array( 'enabled' => true, 'type' => 'category', 'category' => $cat_ids['khali'], 'limit' => 4, 'layout' => 'lead-list', 'width' => 'third', 'source' => 'category' );
$sections[] = array( 'enabled' => true, 'type' => 'category', 'category' => $cat_ids['vichar'], 'icon' => 'book-solid', 'limit' => 4, 'layout' => 'grid', 'width' => 'full', 'source' => 'category' );

$banner_img = anp_seed_image( 2400, 400, 'BANNER', array( 20, 43, 69 ) ); // Used by the image-banner test.
update_option( 'anp_test_banner_image', $banner_img );

// Simulated view-count provider for staging only (a real site would use a
// counter plugin). Values are stored per post and clearly fixture data.
foreach ( get_posts( array( 'numberposts' => -1, 'tag' => 'anp-test-fixture', 'fields' => 'ids' ) ) as $pid ) {
	update_post_meta( $pid, '_anp_test_views', wp_rand( 800, 6000 ) );
}

// Sanitise through the theme so stored data matches what the admin would save.
wp_set_current_user( $author->ID );
$settings = advercio_np_sanitize_settings(
	array(
		'general'   => array( 'brand_title' => 'विश्व संवाद केंद्र, अवध', 'brand_tagline' => 'राष्ट्र | समाज | संस्कृति', 'wordmark_primary' => 'VSK', 'wordmark_secondary' => 'Awadh', 'skyline_enabled' => 1, 'topbar_enabled' => 1, 'topbar_date' => 1, 'panchang_text' => '[TEST] पंचांग पाठ (संपादक द्वारा दर्ज)', 'search_enabled' => 1, 'hindi_dates' => 1, 'view_provider' => 'filter', 'avoid_duplicates' => 1, 'cache_minutes' => 10 ),
		'ticker'    => array( 'enabled' => 1, 'label' => 'ताजा ख़बर', 'source' => 'flagged', 'count' => 6, 'duration' => 5, 'controls' => 1 ),
		'featured'  => array( 'source' => 'flagged', 'slides' => 4, 'supporting' => 3, 'supporting_source' => 'latest', 'order' => 'priority', 'autoplay' => 1, 'interval' => 6, 'show_excerpt' => 1 ),
		'shortcuts' => array( 'items' => $shortcuts ),
		'sections'  => array( 'items' => $sections ),
		'media'     => array( 'video_title' => 'वीडियो', 'video_source' => 'auto', 'video_category' => $cat_ids['video'], 'video_count' => 4, 'video_play' => 'inline', 'gallery_title' => 'फोटो गैलरी', 'gallery_source' => 'auto', 'gallery_category' => $cat_ids['photo-gallery'], 'gallery_count' => 5, 'special_title' => 'विशेष', 'special_source' => 'category', 'special_category' => $cat_ids['vishesh'], 'special_count' => 4 ),
		'banner'    => array( 'enabled' => 1, 'image_desktop' => 0, 'headline' => '[TEST] अभियान शीर्षक', 'description' => '(2025 – 2026)', 'tagline' => 'सेवा | संगठन | संस्कार', 'decoration' => 1, 'button' => 'विशेष श्रृंखला देखें', 'url' => home_url( '/category/vishesh/' ) ),
		'footer'    => array( 'about' => '', 'address' => '', 'phone' => '', 'email' => '', 'quick_title' => 'त्वरित लिंक', 'important_title' => 'महत्वपूर्ण लिंक', 'contact_title' => 'संपर्क करें', 'connect_title' => 'हमसे जुड़ें', 'rss' => 1, 'newsletter_enabled' => 1, 'newsletter_title' => 'समाचार अपडेट प्राप्त करें', 'newsletter_action' => 'https://example.test/subscribe', 'powered_by' => 1 ),
		'social'    => array( 'facebook' => 'https://facebook.com/example', 'x' => 'https://x.com/example', 'youtube' => 'https://youtube.com/@example', 'instagram' => 'https://instagram.com/example', 'share_buttons' => 1 ),
		'mobile'    => array( 'bottom_nav' => 1, 'items' => array(
			array( 'label' => 'होम', 'icon' => 'home', 'target' => 'home' ),
			array( 'label' => 'वीडियो', 'icon' => 'circle-play', 'target' => 'video' ),
			array( 'label' => 'फोटो गैलरी', 'icon' => 'image', 'target' => 'gallery' ),
			array( 'label' => 'विशेष', 'icon' => 'book', 'target' => 'special' ),
			array( 'label' => 'अपडेट', 'icon' => 'bell', 'target' => 'latest' ),
		) ),
		'ads'       => array(
			'article_middle' => array( 'enabled' => 1, 'device' => 'all', 'label' => 1, 'code' => '<div style="background:#eee;padding:30px">[TEST AD] Article middle</div>', 'paragraph' => 2 ),
			'home_top'       => array( 'enabled' => 0, 'device' => 'all', 'label' => 1, 'code' => '' ),
		),
		'design'    => array( 'navy' => '#142B45', 'saffron' => '#ED7015', 'red' => '#A51D16', 'bg' => '#F7F8FA', 'text' => '#17212B', 'muted' => '#68717D', 'container' => 1120 ),
	)
);
update_option( ADVERCIO_NP_OPTION, $settings );

WP_CLI::success( sprintf( 'Seeded %d posts + videos + galleries; categories: %s', $created, wp_json_encode( $cat_ids ) ) );
