<?php
/**
 * Plugin Name:       Nasir 360 Films 4 sur 4
 * Plugin URI:        https://nasirconsulting.com
 * Description:       Le film TerangaScan en version horizontale, pour les écrans larges, et le film de l'agence en pleine qualité s'il manque. Ils sont copiés dans la médiathèque, puis ce paquet peut être supprimé.
 * Version:           1.1.0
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

add_filter(
	'n360_paquets_films',
	static function ( $paquets ) {
		$paquets['nasir-360-films-4'] = array(
			'dossier' => plugin_dir_path( __FILE__ ) . 'films/',
			'fichier' => __FILE__,
			'films'   => array(
				'terangascan-film-horizontal.mp4' => array( 'terangascan', 'video_large', 'Film complet : TerangaScan, version horizontale' ),
				// Seulement si l'accueil n'a pas déjà son film.
				'film-nasir-consulting.mp4'       => array( 'nasir-consulting', 'video', 'Film complet : Nasir Consulting', true ),
			),
		);
		return $paquets;
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( ! defined( 'N360_VERSION' ) || version_compare( N360_VERSION, '1.5.0', '<' ) ) {
			echo '<div class="notice notice-warning"><p><strong>Nasir 360 Films 4 sur 4 :</strong> installez d’abord Nasir 360 Core, version 1.5 ou plus récente.</p></div>';
		}
	}
);
