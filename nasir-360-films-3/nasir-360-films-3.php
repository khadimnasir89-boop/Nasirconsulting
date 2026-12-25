<?php
/**
 * Plugin Name:       Nasir 360 Films 3 sur 3
 * Plugin URI:        https://nasirconsulting.com
 * Description:       Trois films complets : « La boutique ferme, le site reste ouvert », Afia Café et Nasir Resto. Ils sont copiés dans la médiathèque, puis ce paquet peut être supprimé.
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

add_filter(
	'n360_paquets_films',
	static function ( $paquets ) {
		$paquets['nasir-360-films-3'] = array(
			'dossier' => plugin_dir_path( __FILE__ ) . 'films/',
			'fichier' => __FILE__,
			'films'   => array(
				'film-la-boutique-reste-ouverte.mp4'     => array( 'la-boutique-reste-ouverte', 'video', 'Film complet : La boutique ferme, le site reste ouvert' ),
				'film-afia-cafe.mp4'                     => array( 'afia-cafe-foire-de-dakar', 'video', 'Film complet : Afia Café' ),
				'nasir-resto-film-vertical.mp4'          => array( 'nasir-resto', 'video', 'Film complet : Nasir Resto' ),
			),
		);
		return $paquets;
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( ! defined( 'N360_VERSION' ) || version_compare( N360_VERSION, '1.1.0', '<' ) ) {
			echo '<div class="notice notice-warning"><p><strong>Nasir 360 Films 3 sur 3 :</strong> installez et activez d’abord Nasir 360 Core, version 1.1 ou plus récente.</p></div>';
		}
	}
);
