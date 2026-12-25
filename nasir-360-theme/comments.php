<?php
/**
 * Commentaires.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section class="n360t-commentaires n360t-cadre" id="comments">
	<div class="n360-corps">
		<?php if ( have_comments() ) : ?>
			<h2><?php echo esc_html( sprintf( '%d %s', get_comments_number(), get_comments_number() > 1 ? 'commentaires' : 'commentaire' ) ); ?></h2>
			<ol><?php wp_list_comments( array( 'style' => 'ol', 'avatar_size' => 0, 'short_ping' => true ) ); ?></ol>
			<?php the_comments_pagination(); ?>
		<?php endif; ?>
		<?php comment_form( array( 'title_reply' => 'Laisser un commentaire', 'class_submit' => 'n360t-bouton' ) ); ?>
	</div>
</section>
