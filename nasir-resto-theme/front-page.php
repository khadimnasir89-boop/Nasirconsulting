<?php
/**
 * Accueil.
 *
 * Votre page d'accueil si elle a un contenu (Elementor ou éditeur WordPress),
 * sinon les sections du thème avec les textes de TerangaScan > Page d'accueil.
 */

defined( 'ABSPATH' ) || exit;

get_header();
if ( nrt_home_is_default() ) {
	foreach ( ( method_exists( 'NResto_Site', 'home' ) ? NResto_Site::home() : array_keys( NResto_Site::sections() ) ) as $nrt_section ) {
		NResto_Site::section( $nrt_section );
	}
} elseif ( 'page' === get_option( 'show_on_front' ) ) {
	get_template_part( 'inc/contenu', 'page', array( 'title' => false ) );
} else {
	get_template_part( 'inc/contenu', 'liste' );
}
get_footer();
