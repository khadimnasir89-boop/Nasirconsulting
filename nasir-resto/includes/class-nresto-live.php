<?php
/**
 * Temps réel sans serveur dédié.
 *
 * À chaque changement, un minuscule fichier JSON est réécrit dans le dossier
 * uploads. Les téléphones et l'écran du restaurant lisent ce fichier toutes les
 * deux secondes : il est servi directement par Apache/LiteSpeed, sans lancer
 * PHP, donc l'hébergement mutualisé tient la charge. Quand le numéro de version
 * change, la page demande le détail à l'API. Si le fichier est inaccessible,
 * la page interroge l'API directement.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Live {

	private static function dir() {
		$up = wp_upload_dir( null, false );
		return trailingslashit( $up['basedir'] ) . 'nresto-live/';
	}

	public static function url( $key ) {
		$up = wp_upload_dir( null, false );
		return set_url_scheme( trailingslashit( $up['baseurl'] ) . 'nresto-live/' . $key . '.json' );
	}

	/** Signale un changement pour cette clé (jeton de commande ou clé de restaurant). */
	public static function bump( $key ) {
		$dir = self::dir();
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			file_put_contents( $dir . 'index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			file_put_contents( $dir . '.htaccess', "<IfModule mod_headers.c>\nHeader set Cache-Control \"no-store\"\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		$tmp = $dir . $key . '.' . wp_rand() . '.tmp';
		// Écriture puis renommage : un lecteur ne voit jamais un fichier à moitié écrit.
		if ( false !== @file_put_contents( $tmp, '{"v":"' . uniqid( '', true ) . '"}' ) ) { // phpcs:ignore
			@rename( $tmp, $dir . $key . '.json' ); // phpcs:ignore
		}
	}

	/** Ménage quotidien : fichiers de commandes et abonnements aux notifications de plus de deux jours. */
	public static function cleanup() {
		$keep = array_flip( NResto_Restaurants::live_keys() );
		$dir  = self::dir();
		foreach ( array_merge( (array) glob( $dir . '*.json' ), (array) glob( $dir . '*.tmp' ) ) as $file ) {
			if ( ! isset( $keep[ basename( $file, '.json' ) ] ) && filemtime( $file ) < time() - 2 * DAY_IN_SECONDS ) {
				wp_delete_file( $file );
			}
		}
		NResto_Push::cleanup();
	}
}
