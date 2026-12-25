<?php
/**
 * Menu principal : sous-menus accessibles au clavier et au doigt.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ajoute un bouton d'ouverture après chaque entrée qui a un sous-menu.
 *
 * @param string   $html   Lien.
 * @param WP_Post  $entree Entrée.
 * @param int      $niveau Profondeur.
 * @param stdClass $args   Réglages du menu.
 * @return string
 */
function n360t_bouton_sous_menu( $html, $entree, $niveau, $args ) {
	if ( 0 !== $niveau || empty( $args->n360t_deroulant ) || ! in_array( 'menu-item-has-children', (array) $entree->classes, true ) ) {
		return $html;
	}
	return $html . '<button type="button" class="n360t-deplier" aria-expanded="false" data-deplier><span class="screen-reader-text">' . esc_html( 'Sous-menu ' . $entree->title ) . '</span></button>';
}
add_filter( 'walker_nav_menu_start_el', 'n360t_bouton_sous_menu', 10, 4 );

/**
 * Menu principal.
 */
function n360t_menu_principal() {
	if ( has_nav_menu( 'n360_principal' ) ) {
		wp_nav_menu(
			array(
				'theme_location'  => 'n360_principal',
				'container'       => false,
				'menu_class'      => 'n360t-menu__liste',
				'depth'           => 2,
				'fallback_cb'     => false,
				'n360t_deroulant' => true,
			)
		);
		return;
	}
	// Avant l'installation du contenu : les pages existantes.
	echo '<ul class="n360t-menu__liste">';
	wp_list_pages( array( 'title_li' => '', 'depth' => 1, 'number' => 7 ) );
	echo '</ul>';
}
