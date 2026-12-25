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
delete_option( 'n360_regles' );
delete_transient( 'n360_redirections' );

if ( defined( 'N360_TOUT_EFFACER' ) && N360_TOUT_EFFACER ) {
	global $wpdb;
	foreach ( array( 'n360_solution', 'n360_film', 'n360_demande' ) as $n360_type ) {
		foreach ( get_posts( array( 'post_type' => $n360_type, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $n360_id ) {
			wp_delete_post( $n360_id, true );
		}
	}
	delete_metadata( 'post', 0, '_n360_source', '', true );
	delete_option( 'n360_reglages' );
	delete_option( 'n360_installe' );
	delete_option( 'n360_menus' );
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}n360_redirections" ); // phpcs:ignore WordPress.DB
}
