<?php
/**
 * Article.
 */

defined( 'ABSPATH' ) || exit;

get_header();
if ( ! nrt_elementor_location( 'single' ) ) :
	while ( have_posts() ) :
		the_post();
		?>
	<article <?php post_class(); ?>>
		<header class="page-head"><div class="wrap">
			<h1><?php the_title(); ?></h1>
			<p class="meta"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">Publié le <?php echo esc_html( get_the_date() ); ?></time></p>
		</div></header>
		<?php if ( has_post_thumbnail() ) : ?><div class="wrap cover"><?php the_post_thumbnail( 'large' ); ?></div><?php endif; ?>
		<div class="entry">
			<?php the_content(); ?>
			<?php wp_link_pages( array( 'before' => '<nav class="pages">Pages : ', 'after' => '</nav>' ) ); ?>
		</div>
	</article>
	<div class="wrap"><?php the_post_navigation( array( 'prev_text' => 'Article précédent<br><strong>%title</strong>', 'next_text' => 'Article suivant<br><strong>%title</strong>' ) ); ?></div>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
	endwhile;
endif;
get_footer();
