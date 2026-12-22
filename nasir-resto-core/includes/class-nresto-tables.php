<?php
/**
 * Tables du restaurant. Chaque table a un jeton secret : c'est lui qui est dans le QR code.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Tables {

	const MAX = 300;

	public static function all( $restaurant_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'tables' ) . ' WHERE restaurant_id = %d ORDER BY position, id', $restaurant_id ) ); // phpcs:ignore
		return array_map(
			function ( $row ) {
				return array( 'id' => (int) $row->id, 'name' => $row->name, 'url' => NResto_Router::url( 'table', $row->token ) );
			},
			$rows
		);
	}

	public static function by_token( $token ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'tables' ) . ' WHERE token = %s', $token ) ); // phpcs:ignore
	}

	public static function get( $restaurant_id, $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'tables' ) . ' WHERE id = %d AND restaurant_id = %d', $id, $restaurant_id ) ); // phpcs:ignore
	}

	/** Ajoute plusieurs tables numérotées à la suite des existantes. */
	public static function add_many( $restaurant_id, $count ) {
		global $wpdb;
		$existing = self::all( $restaurant_id );
		$count    = max( 1, min( 100, (int) $count ) );
		if ( count( $existing ) + $count > self::MAX ) {
			return new WP_Error( 'nresto_max', 'Vous ne pouvez pas dépasser ' . self::MAX . ' tables.', array( 'status' => 400 ) );
		}
		$last = 0;
		foreach ( $existing as $table ) {
			if ( preg_match( '/(\d+)\s*$/', $table['name'], $m ) ) {
				$last = max( $last, (int) $m[1] );
			}
		}
		for ( $i = 1; $i <= $count; $i++ ) {
			$wpdb->insert(
				nresto_db( 'tables' ),
				array( 'restaurant_id' => $restaurant_id, 'name' => 'Table ' . ( $last + $i ), 'token' => nresto_token( 16 ), 'position' => count( $existing ) + $i )
			);
		}
		return true;
	}

	public static function rename( $restaurant_id, $id, $name ) {
		global $wpdb;
		$name = nresto_text( $name, 60 );
		if ( '' === $name ) {
			return new WP_Error( 'nresto_name', 'Donnez un nom à la table.', array( 'status' => 400 ) );
		}
		$wpdb->update( nresto_db( 'tables' ), array( 'name' => $name ), array( 'id' => $id, 'restaurant_id' => $restaurant_id ) );
		return true;
	}

	/** Change le jeton : l'ancien QR code imprimé ne fonctionne plus. */
	public static function renew( $restaurant_id, $id ) {
		global $wpdb;
		$wpdb->update( nresto_db( 'tables' ), array( 'token' => nresto_token( 16 ) ), array( 'id' => $id, 'restaurant_id' => $restaurant_id ) );
		return true;
	}

	public static function delete( $restaurant_id, $id ) {
		global $wpdb;
		$wpdb->delete( nresto_db( 'tables' ), array( 'id' => $id, 'restaurant_id' => $restaurant_id ) );
		return true;
	}
}
