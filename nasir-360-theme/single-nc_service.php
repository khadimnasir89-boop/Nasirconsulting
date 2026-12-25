<?php
/**
 * Un service. La page est normalement construite avec Elementor ; ce modèle prend le relais sinon.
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
		n360t_section( 'entete', array( 'titre' => n360t_couper( get_the_title(), mb_strlen( get_the_title() ) > 14 ? 2 : 1 ), 'intro' => get_the_excerpt() ) );
		?>
		<div class="n360-duo">
			<div class="n360-duo__texte"><div class="n360-corps"><?php the_content(); ?></div></div>
			<div class="n360-duo__aside"><?php n360t_section( 'prestations' ); ?></div>
		</div>
		<?php
		n360t_section( 'voisins' );
		n360t_section( 'appel' );
	endif;
endwhile;
get_footer();
