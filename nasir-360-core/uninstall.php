<?php
/**
 * Suppression de l'extension.
 *
 * Les contenus, les redirections et les réglages restent en base : une réinstallation retrouve tout.
 * Pour tout effacer, ajoutez define( 'N360_TOUT_EFFACER', true ); dans wp-config.php avant de supprimer.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'n360_menage' );
wp_clear_scheduled_hook( 'n360_prechauffer' );
delete_option( 'n360_regles' );
delete_option( 'n360_vitesse' );
foreach ( array( 'n360_redirections', 'n360_bienvenue', 'n360_mail_echec', 'n360_paquets_souci' ) as $n360_temporaire ) {
	delete_transient( $n360_temporaire );
}
delete_option( 'n360_avant' );
$n360_envois = trailingslashit( wp_upload_dir( null, false )['basedir'] ) . 'n360-envois';
foreach ( array_merge( (array) glob( $n360_envois . '/*.part' ), array( $n360_envois . '/index.php', $n360_envois . '/.htaccess' ) ) as $n360_fichier ) {
	if ( $n360_fichier && file_exists( $n360_fichier ) ) {
		wp_delete_file( $n360_fichier );
	}
}
if ( is_dir( $n360_envois ) ) {
	rmdir( $n360_envois ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Notre dossier d'attente, vide.
}
delete_metadata( 'post', 0, '_n360_avant', '', true ); // Copies du retour arrière, inutiles sans l'extension.

if ( defined( 'N360_TOUT_EFFACER' ) && N360_TOUT_EFFACER ) {
	global $wpdb;
	foreach ( array( 'n360_solution', 'n360_film', 'n360_demande' ) as $n360_type ) {
		foreach ( get_posts( array( 'post_type' => $n360_type, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $n360_id ) {
			wp_delete_post( $n360_id, true );
		}
	}
	delete_metadata( 'post', 0, '_n360_source', '', true );
	foreach ( array( 'n360_reglages', 'n360_installe', 'n360_menus', 'n360_contenu', 'n360_films_faits', 'n360_hotes', 'n360_essai', 'n360_tarifs', 'n360_tarifs_mention' ) as $n360_option ) {
		delete_option( $n360_option );
	}
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}n360_redirections" ); // phpcs:ignore WordPress.DB
}
