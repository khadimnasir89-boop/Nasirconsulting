<?php
/**
 * Accueil.
 *
 * Votre page d'accueil si elle a un contenu (Elementor ou éditeur WordPress),
 * sinon les sections du thème avec les textes de Personnaliser > Site Nasir Resto.
 */

defined( 'ABSPATH' ) || exit;

get_header();
if ( nrt_home_is_default() ) {
	foreach ( array_keys( NResto_Site::sections() ) as $nrt_section ) {
		NResto_Site::section( $nrt_section );
	}
} elseif ( 'page' === get_option( 'show_on_front' ) ) {
	get_template_part( 'inc/contenu', 'page', array( 'title' => false ) );
} else {
	get_template_part( 'inc/contenu', 'liste' );
}
get_footer();
