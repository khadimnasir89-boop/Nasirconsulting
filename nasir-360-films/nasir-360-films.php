<?php
/**
 * Plugin Name:       Nasir 360 Films HD
 * Plugin URI:        https://nasirconsulting.com
 * Description:       Facultatif. Ajoute au film Nasir Resto sa version horizontale en 1080p, montrée sur les ordinateurs. À activer après l'installation du contenu, puis à supprimer : le film reste dans la médiathèque.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Nasir Consulting SASU
 * Author URI:        https://nasirconsulting.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Nasir360Films
 */

defined( 'ABSPATH' ) || exit;

/**
 * Copie le film dans la médiathèque et le relie à sa fiche. Sans effet s'il y est déjà.
 *
 * @return string Résultat : ok, core, fiche ou copie.
 */
function n360f_installer() {
	if ( ! defined( 'N360_CHEMIN' ) ) {
		return 'core';
	}
	$fiche = get_page_by_path( 'nasir-resto', OBJECT, 'n360_film' );
	if ( ! $fiche ) {
		return 'fiche';
	}
	if ( ! class_exists( 'N360_Installateur' ) ) {
		require_once N360_CHEMIN . 'includes/class-n360-installateur.php';
	}
	try {
		$id = N360_Installateur::media( 'nasir-resto-film-horizontal.mp4', plugin_dir_path( __FILE__ ) . 'films/nasir-resto-film-horizontal.mp4', array( 'Nasir Resto, film complet en 1080p', '' ) );
	} catch ( \Throwable $e ) {
		$id = 0;
	}
	if ( ! $id ) {
		return 'copie';
	}
	update_post_meta( $fiche->ID, '_n360_video_large', $id );
	return 'ok';
}

/**
 * Lance la copie à l'ouverture de l'administration, jusqu'à ce qu'elle réussisse.
 */
function n360f_verifier() {
	if ( current_user_can( 'upload_files' ) && ! wp_doing_ajax() && 'ok' !== get_option( 'n360f_etat' ) ) {
		update_option( 'n360f_etat', n360f_installer(), false );
	}
}
add_action( 'admin_init', 'n360f_verifier' );

/**
 * Dit où en est l'ajout du film.
 */
function n360f_avis() {
	$ecran = get_current_screen();
	if ( ! $ecran || 'plugins' !== $ecran->id || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	$messages = array(
		'ok'    => 'Le film Nasir Resto en 1080p est dans la médiathèque. Vous pouvez désactiver et supprimer « Nasir 360 Films HD » : le film reste en place.',
		'core'  => 'Activez d’abord l’extension Nasir 360 Core.',
		'fiche' => 'Installez d’abord le contenu : Nasir 360 > Installer le contenu. Le film s’ajoutera ensuite tout seul.',
		'copie' => 'Le film n’a pas pu être copié. Vérifiez l’espace disque de l’hébergement et les droits du dossier des médias.',
	);
	$etat     = (string) get_option( 'n360f_etat', 'core' );
	printf( '<div class="notice notice-%s"><p><strong>Films HD :</strong> %s</p></div>', 'ok' === $etat ? 'success' : 'warning', esc_html( isset( $messages[ $etat ] ) ? $messages[ $etat ] : $messages['core'] ) );
}
add_action( 'admin_notices', 'n360f_avis' );

/**
 * À la désactivation, l'état est oublié : une nouvelle activation vérifie à nouveau.
 */
function n360f_desactiver() {
	delete_option( 'n360f_etat' );
}
register_deactivation_hook( __FILE__, 'n360f_desactiver' );
