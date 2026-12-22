<?php
/**
 * Contenu d'une page. Une page Elementor occupe toute la largeur, sans titre ajouté.
 */

defined( 'ABSPATH' ) || exit;

while ( have_posts() ) :
	the_post();
	if ( nrt_is_builder( get_the_ID() ) ) {
		the_content();
		continue;
	}
	?>
	<article <?php post_class(); ?>>
		<?php if ( ! isset( $args['title'] ) || $args['title'] ) : ?>
		<header class="page-head"><div class="wrap"><h1><?php the_title(); ?></h1></div></header>
		<?php endif; ?>
		<div class="entry">
			<?php the_content(); ?>
			<?php wp_link_pages( array( 'before' => '<nav class="pages">Pages : ', 'after' => '</nav>' ) ); ?>
		</div>
	</article>
	<?php
	if ( comments_open() || get_comments_number() ) {
		comments_template();
	}
endwhile;
