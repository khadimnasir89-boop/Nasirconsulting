<?php
/**
 * Restaurants : lecture, création, réglages.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Restaurants {

	/** Opérateurs mobile money proposés, dans l'ordre d'affichage. */
	const OPERATORS = array(
		'wave'   => 'Wave',
		'orange' => 'Orange Money',
		'free'   => 'Mixx by Yas (Free Money)',
	);

	public static function get( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'restaurants' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore
		return self::hydrate( $row );
	}

	public static function by_hook_key( $key ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'restaurants' ) . ' WHERE hook_key = %s', $key ) ); // phpcs:ignore
		return self::hydrate( $row );
	}

	private static function hydrate( $row ) {
		if ( ! $row ) {
			return null;
		}
		$row->id       = (int) $row->id;
		$row->logo_id  = (int) $row->logo_id;
		$row->is_open  = (bool) $row->is_open;
		$row->settings = self::with_defaults( json_decode( $row->settings, true ) );
		return $row;
	}

	private static function with_defaults( $settings ) {
		$settings = is_array( $settings ) ? $settings : array();
		$out      = array(
			'welcome'  => isset( $settings['welcome'] ) ? (string) $settings['welcome'] : '',
			'cover_id' => isset( $settings['cover_id'] ) ? (int) $settings['cover_id'] : 0,
			'cash'     => isset( $settings['cash'] ) ? (bool) $settings['cash'] : true,
			'manual'   => array(),
			'wave'     => array_merge( array( 'on' => false, 'key' => '' ), isset( $settings['wave'] ) ? (array) $settings['wave'] : array() ),
			'paytech'  => array_merge( array( 'on' => false, 'key' => '', 'secret' => '', 'test' => false ), isset( $settings['paytech'] ) ? (array) $settings['paytech'] : array() ),
		);
		foreach ( array_keys( self::OPERATORS ) as $op ) {
			$out['manual'][ $op ] = array_merge(
				array( 'on' => false, 'number' => '', 'holder' => '', 'link' => '' ),
				isset( $settings['manual'][ $op ] ) ? (array) $settings['manual'][ $op ] : array()
			);
		}
		return $out;
	}

	/** Liste avec l'activité récente, pour l'administrateur. */
	public static function all_with_stats() {
		global $wpdb;
		$since = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
		$o     = nresto_db( 'orders' );
		$t     = nresto_db( 'tables' );
		$r     = nresto_db( 'restaurants' );
		return $wpdb->get_results( // phpcs:ignore
			$wpdb->prepare(
				"SELECT r.*, (SELECT COUNT(*) FROM $t t WHERE t.restaurant_id = r.id) AS tables_count,
				(SELECT COUNT(*) FROM $o o WHERE o.restaurant_id = r.id AND o.status <> 'cancelled' AND o.created_at >= %s) AS orders_30,
				(SELECT COALESCE(SUM(o.total),0) FROM $o o WHERE o.restaurant_id = r.id AND o.payment_status = 'paid' AND o.created_at >= %s) AS revenue_30
				FROM $r r ORDER BY r.name", // phpcs:ignore
				$since,
				$since
			)
		);
	}

	public static function live_keys() {
		global $wpdb;
		return $wpdb->get_col( 'SELECT live_key FROM ' . nresto_db( 'restaurants' ) ); // phpcs:ignore
	}

	public static function create( $data ) {
		global $wpdb;
		$ok = $wpdb->insert(
			nresto_db( 'restaurants' ),
			array(
				'name'       => nresto_text( $data['name'], 120 ),
				'phone'      => nresto_text( isset( $data['phone'] ) ? $data['phone'] : '', 40 ),
				'address'    => nresto_text( isset( $data['address'] ) ? $data['address'] : '' ),
				'live_key'   => 'r-' . nresto_token( 30 ),
				'hook_key'   => nresto_token( 32 ),
				'settings'   => '{}',
				'created_at' => nresto_now(),
			)
		);
		return $ok ? self::get( $wpdb->insert_id ) : null;
	}

	/** Met à jour des colonnes déjà nettoyées. */
	public static function update( $id, $columns ) {
		global $wpdb;
		if ( isset( $columns['settings'] ) ) {
			$columns['settings'] = wp_json_encode( $columns['settings'] );
		}
		return false !== $wpdb->update( nresto_db( 'restaurants' ), $columns, array( 'id' => $id ) );
	}

	/** Efface définitivement un restaurant, son menu, ses tables et ses commandes. */
	public static function delete( $id ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE i FROM ' . nresto_db( 'order_items' ) . ' i JOIN ' . nresto_db( 'orders' ) . ' o ON o.id = i.order_id WHERE o.restaurant_id = %d', $id ) ); // phpcs:ignore
		foreach ( array( 'orders', 'payments', 'items', 'categories', 'tables' ) as $table ) {
			$wpdb->delete( nresto_db( $table ), array( 'restaurant_id' => $id ) );
		}
		$wpdb->delete( nresto_db( 'restaurants' ), array( 'id' => $id ) );
	}

	/** Numéro de commande suivant ; repart de 1 chaque jour. Sans doublon même si deux commandes arrivent ensemble. */
	public static function next_number( $id ) {
		global $wpdb;
		$today = wp_date( 'Y-m-d' );
		$wpdb->query( // phpcs:ignore
			$wpdb->prepare(
				'UPDATE ' . nresto_db( 'restaurants' ) . ' SET counter = LAST_INSERT_ID( IF( counter_date = %s, counter + 1, 1 ) ), counter_date = %s WHERE id = %d', // phpcs:ignore
				$today,
				$today,
				$id
			)
		);
		return (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' );
	}

	/** Réglages visibles par le gérant : les clés API ne ressortent jamais en clair. */
	public static function private_view( $r ) {
		$s    = $r->settings;
		$hint = function ( $stored ) {
			$plain = nresto_decrypt( $stored );
			return $plain ? '••••' . substr( $plain, -4 ) : '';
		};
		return array(
			'id'       => $r->id,
			'name'     => $r->name,
			'phone'    => $r->phone,
			'address'  => $r->address,
			'color'    => $r->color,
			'logo_id'  => $r->logo_id,
			'logo'     => nresto_image( $r->logo_id ),
			'is_open'  => $r->is_open,
			'welcome'  => $s['welcome'],
			'cover_id' => $s['cover_id'],
			'cover'    => nresto_image( $s['cover_id'], 'large' ),
			'cash'     => $s['cash'],
			'manual'   => $s['manual'],
			'wave'     => array(
				'on'   => (bool) $s['wave']['on'],
				'key'  => $hint( $s['wave']['key'] ),
				'hook' => rest_url( 'nresto/v1/hook/wave/' . $r->hook_key ),
			),
			'paytech'  => array(
				'on'     => (bool) $s['paytech']['on'],
				'key'    => $hint( $s['paytech']['key'] ),
				'secret' => $hint( $s['paytech']['secret'] ),
				'test'   => (bool) $s['paytech']['test'],
			),
		);
	}
}
