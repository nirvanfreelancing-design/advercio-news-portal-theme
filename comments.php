<?php
/**
 * Comments.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="anp-comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="anp-comments__title">
			<?php
			/* translators: %s: comment count. */
			echo esc_html( sprintf( _n( '%s टिप्पणी', '%s टिप्पणियाँ', get_comments_number(), 'advercio-news-portal-theme' ), number_format_i18n( get_comments_number() ) ) );
			?>
		</h2>
		<ol class="anp-comments__list">
			<?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'avatar_size' => 40 ) ); ?>
		</ol>
		<?php the_comments_navigation(); ?>
	<?php endif; ?>
	<?php comment_form(); ?>
</section>
