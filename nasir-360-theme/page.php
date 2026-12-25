<?php
/**
 * Pages.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	if ( n360t_construit() ) :
		the_content();
	else :
		?>
		<article <?php post_class(); ?>>
			<header class="n360t-tete n360t-cadre">
				<?php n360t_fil(); ?>
				<?php n360t_enseigne( n360t_couper( get_the_title(), mb_strlen( get_the_title() ) > 14 ? 2 : 1 ) ); ?>
				<?php if ( has_excerpt() ) : ?>
					<p class="n360t-chapo"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</header>
			<div class="n360t-cadre"><div class="n360-corps"><?php the_content(); ?></div></div>
		</article>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
	endif;
endwhile;
get_footer();
