<?php
/**
 * Suppression de l'extension.
 *
 * Les restaurants, menus et commandes sont conservés : une suppression par erreur
 * ne doit pas effacer les données des clients. Pour tout effacer, ajoutez
 * define( 'NRESTO_DELETE_DATA', true ); dans wp-config.php avant de supprimer.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) && defined( 'ABSPATH' ) || exit;

if ( ! defined( 'NRESTO_DELETE_DATA' ) || ! NRESTO_DELETE_DATA ) {
	return;
}

global $wpdb;
foreach ( array( 'restaurants', 'tables', 'categories', 'items', 'orders', 'order_items', 'payments', 'push' ) as $nresto_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}nresto_{$nresto_table}" ); // phpcs:ignore
}
delete_option( 'nresto_version' );
delete_option( 'nresto_vapid' );
delete_option( 'nresto_site' );
delete_option( 'nresto_site_plan' );
remove_role( 'nresto_restaurant' );
