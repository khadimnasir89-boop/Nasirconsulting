<?php
/**
 * Commentaires.
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
$nrt_count = (int) get_comments_number();
?>
<section class="comments" id="comments">
	<?php if ( have_comments() ) : ?>
	<h2><?php echo esc_html( 1 === $nrt_count ? 'Un commentaire' : $nrt_count . ' commentaires' ); ?></h2>
	<ol><?php wp_list_comments( array( 'style' => 'ol', 'avatar_size' => 0, 'short_ping' => true ) ); ?></ol>
	<?php the_comments_pagination(); ?>
	<?php endif; ?>
	<?php comment_form( array( 'title_reply' => 'Laisser un commentaire', 'class_submit' => 'btn' ) ); ?>
</section>
