<?php
/**
 * Une solution. La page est normalement construite avec Elementor ; ce modèle prend le relais sinon.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	if ( n360t_construit() || ! function_exists( 'n360_section' ) ) :
		the_content();
	else :
		n360t_section( 'entete', array( 'titre' => n360t_couper( get_the_title(), 2 ), 'intro' => get_the_excerpt() ) );
		?>
		<div class="n360t-cadre">
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="n360t-article__image"><?php the_post_thumbnail( 'full' ); ?></div>
			<?php endif; ?>
			<div class="n360-corps"><?php the_content(); ?></div>
		</div>
		<?php
		n360t_section( 'appel' );
	endif;
endwhile;
get_footer();
