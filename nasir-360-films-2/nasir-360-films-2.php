<?php
/**
 * Plugin Name:       Nasir 360 Films 2 sur 3
 * Plugin URI:        https://nasirconsulting.com
 * Description:       Trois films complets : « Une table pour deux », « Reconnue de loin » et « Votre image se construit sur le terrain ». Ils sont copiés dans la médiathèque, puis ce paquet peut être supprimé.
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
		$paquets['nasir-360-films-2'] = array(
			'dossier' => plugin_dir_path( __FILE__ ) . 'films/',
			'fichier' => __FILE__,
			'films'   => array(
				'film-une-table-pour-deux.mp4'           => array( 'une-table-pour-deux', 'video', 'Film complet : Une table pour deux' ),
				'film-reconnue-de-loin.mp4'              => array( 'reconnue-de-loin', 'video', 'Film complet : Reconnue de loin' ),
				'film-image-institutionnelle.mp4'        => array( 'image-institutionnelle', 'video', 'Film complet : Votre image se construit sur le terrain' ),
			),
		);
		return $paquets;
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( ! defined( 'N360_VERSION' ) || version_compare( N360_VERSION, '1.1.0', '<' ) ) {
			echo '<div class="notice notice-warning"><p><strong>Nasir 360 Films 2 sur 3 :</strong> installez et activez d’abord Nasir 360 Core, version 1.1 ou plus récente.</p></div>';
		}
	}
);
