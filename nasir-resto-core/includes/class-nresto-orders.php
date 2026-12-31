<?php
/**
 * Commandes : création par le client, étapes, vues client et restaurant.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Orders {

	/** Étapes dans l'ordre. "cancelled" est à part. */
	const STEPS = array( 'new', 'kitchen', 'ready', 'served' );

	const MAX_LINES     = 60;
	const MAX_QTY       = 50;
	const MAX_NEW_TABLE = 6;

	public static function get( $restaurant_id, $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'orders' ) . ' WHERE id = %d AND restaurant_id = %d', $id, $restaurant_id ) ); // phpcs:ignore
	}

	/** @param string[] $tokens */
	public static function by_tokens( $tokens ) {
		global $wpdb;
		$tokens = array_slice( array_values( array_unique( array_filter( array_map( 'strval', (array) $tokens ) ) ) ), 0, 12 );
		if ( ! $tokens ) {
			return array();
		}
		$in = implode( ',', array_fill( 0, count( $tokens ), '%s' ) );
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'orders' ) . " WHERE token IN ($in) ORDER BY id", $tokens ) ); // phpcs:ignore
	}

	/** @param int[] $ids */
	public static function by_ids( $restaurant_id, $ids ) {
		global $wpdb;
		$ids = array_filter( array_map( 'intval', (array) $ids ) );
		if ( ! $ids ) {
			return array();
		}
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'orders' ) . ' WHERE restaurant_id = %d AND id IN (' . implode( ',', $ids ) . ') ORDER BY id', $restaurant_id ) ); // phpcs:ignore
	}

	private static function lines( $order_ids ) {
		global $wpdb;
		$out = array();
		$ids = array_filter( array_map( 'intval', $order_ids ) );
		if ( $ids ) {
			foreach ( $wpdb->get_results( 'SELECT * FROM ' . nresto_db( 'order_items' ) . ' WHERE order_id IN (' . implode( ',', $ids ) . ') ORDER BY id' ) as $row ) { // phpcs:ignore
				$out[ (int) $row->order_id ][] = array(
					'name'  => $row->name,
					'price' => (int) $row->price,
					'qty'   => (int) $row->qty,
					'note'  => $row->note,
				);
			}
		}
		return $out;
	}

	/**
	 * Crée une commande. Les prix viennent toujours de la base, jamais du téléphone.
	 *
	 * @return object|WP_Error
	 */
	public static function create( $restaurant, $table, $data ) {
		global $wpdb;

		$client_key = isset( $data['key'] ) ? preg_replace( '/[^A-Za-z0-9-]/', '', (string) $data['key'] ) : '';
		if ( strlen( $client_key ) < 16 || strlen( $client_key ) > 64 ) {
			return new WP_Error( 'nresto_key', 'La commande est incomplète. Rechargez la page.', array( 'status' => 400 ) );
		}
		// Réseau instable : si le téléphone renvoie la même commande, on rend celle déjà enregistrée.
		$sent = self::by_client_key( $restaurant->id, $client_key );
		if ( $sent ) {
			return $sent;
		}

		if ( ! $restaurant->is_open ) {
			return new WP_Error( 'nresto_closed', 'Le restaurant ne prend pas de commande pour le moment.', array( 'status' => 409 ) );
		}
		$waiting = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . nresto_db( 'orders' ) . " WHERE table_id = %d AND status = 'new'", $table->id ) ); // phpcs:ignore
		if ( $waiting >= self::MAX_NEW_TABLE ) {
			return new WP_Error( 'nresto_wait', 'Plusieurs commandes de cette table attendent déjà. Voyez avec un serveur.', array( 'status' => 429 ) );
		}

		$wanted = isset( $data['items'] ) && is_array( $data['items'] ) ? array_slice( $data['items'], 0, self::MAX_LINES ) : array();
		$ids    = array_filter( array_map( function ( $l ) { return isset( $l['id'] ) ? (int) $l['id'] : 0; }, $wanted ) );
		if ( ! $ids ) {
			return new WP_Error( 'nresto_empty', 'Ajoutez au moins un plat.', array( 'status' => 400 ) );
		}
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, name, price, available FROM ' . nresto_db( 'items' ) . ' WHERE restaurant_id = %d AND id IN (' . implode( ',', $ids ) . ')', $restaurant->id ), OBJECT_K ); // phpcs:ignore

		$lines   = array();
		$missing = array();
		$total   = 0;
		foreach ( $wanted as $line ) {
			$id  = isset( $line['id'] ) ? (int) $line['id'] : 0;
			$qty = isset( $line['qty'] ) ? (int) $line['qty'] : 0;
			if ( ! $id || $qty < 1 ) {
				continue;
			}
			if ( ! isset( $rows[ $id ] ) || ! $rows[ $id ]->available ) {
				$missing[] = $id;
				continue;
			}
			$qty     = min( $qty, self::MAX_QTY );
			$total  += $qty * (int) $rows[ $id ]->price;
			$lines[] = array(
				'item_id' => $id,
				'name'    => $rows[ $id ]->name,
				'price'   => (int) $rows[ $id ]->price,
				'qty'     => $qty,
				'note'    => nresto_text( isset( $line['note'] ) ? $line['note'] : '' ),
			);
		}
		if ( $missing ) {
			return new WP_Error( 'nresto_unavailable', 'Un plat de votre commande n’est plus disponible. Il a été retiré.', array( 'status' => 409, 'items' => $missing ) );
		}
		if ( ! $lines ) {
			return new WP_Error( 'nresto_empty', 'Ajoutez au moins un plat.', array( 'status' => 400 ) );
		}
		// Le client a vu un total : s'il a changé entre-temps, on le prévient avant de commander.
		if ( isset( $data['total'] ) && (int) $data['total'] !== $total ) {
			$prices = array();
			foreach ( $rows as $row ) {
				$prices[ (int) $row->id ] = (int) $row->price;
			}
			return new WP_Error( 'nresto_prices', 'Un prix vient de changer. Vérifiez le nouveau total avant d’envoyer.', array( 'status' => 409, 'prices' => $prices ) );
		}

		$number = NResto_Restaurants::next_number( $restaurant->id );
		$wpdb->query( 'START TRANSACTION' );
		$hidden = $wpdb->suppress_errors( true ); // Un doublon de client_key est un cas prévu.
		$ok     = $wpdb->insert(
			nresto_db( 'orders' ),
			array(
				'restaurant_id' => $restaurant->id,
				'table_id'      => (int) $table->id,
				'table_name'    => $table->name,
				'number'        => $number,
				'token'         => nresto_token( 24 ),
				'client_key'    => $client_key,
				'customer'      => nresto_text( isset( $data['customer'] ) ? $data['customer'] : '', 60 ),
				'note'          => nresto_text( isset( $data['note'] ) ? $data['note'] : '', 300 ),
				'total'         => $total,
				'created_at'    => nresto_now(),
			)
		);
		$wpdb->suppress_errors( $hidden );
		$order_id = (int) $wpdb->insert_id;
		if ( ! $ok ) {
			$wpdb->query( 'ROLLBACK' );
			$sent = self::by_client_key( $restaurant->id, $client_key );
			return $sent ? $sent : new WP_Error( 'nresto_db', 'La commande n’a pas été enregistrée. Réessayez.', array( 'status' => 500 ) );
		}
		foreach ( $lines as $line ) {
			$line['order_id'] = $order_id;
			if ( ! $wpdb->insert( nresto_db( 'order_items' ), $line ) ) {
				$wpdb->query( 'ROLLBACK' );
				return new WP_Error( 'nresto_db', 'La commande n’a pas été enregistrée. Réessayez.', array( 'status' => 500 ) );
			}
		}
		$wpdb->query( 'COMMIT' );

		$order = self::get( $restaurant->id, $order_id );
		self::bump( $restaurant, array( $order ) );
		return $order;
	}

	private static function by_client_key( $restaurant_id, $key ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'orders' ) . ' WHERE restaurant_id = %d AND client_key = %s', $restaurant_id, $key ) ); // phpcs:ignore
	}

	/** Prévient le client et l'écran du restaurant. */
	public static function bump( $restaurant, $orders ) {
		foreach ( $orders as $order ) {
			NResto_Live::bump( $order->token );
		}
		NResto_Live::bump( $restaurant->live_key );
	}

	/**
	 * Change l'étape d'une commande.
	 *
	 * @param string $from Étape affichée sur l'écran qui demande : évite que deux
	 *                     appareils fassent avancer deux fois la même commande.
	 */
	public static function set_status( $restaurant, $id, $from, $to, $reason = '' ) {
		global $wpdb;
		$order = self::get( $restaurant->id, $id );
		if ( ! $order ) {
			return new WP_Error( 'nresto_not_found', 'Cette commande n’existe pas.', array( 'status' => 404 ) );
		}
		$conflict = new WP_Error( 'nresto_conflict', 'Cette commande a déjà changé d’étape sur un autre écran.', array( 'status' => 409 ) );
		if ( $order->status !== $from ) {
			return $conflict;
		}
		$i = array_search( $from, self::STEPS, true );
		$j = array_search( $to, self::STEPS, true );
		if ( 'cancelled' === $to ) {
			if ( false === $i || 'served' === $from ) {
				return $conflict;
			}
		} elseif ( false === $i || false === $j || $i === $j || $j < $i - 1 ) {
			return new WP_Error( 'nresto_step', 'Ce changement d’étape n’est pas possible.', array( 'status' => 400 ) );
		}

		$columns = array( 'status' => $to );
		if ( 'cancelled' === $to ) {
			$columns['cancelled_at']  = nresto_now();
			$columns['cancel_reason'] = nresto_text( $reason );
		} else {
			foreach ( self::STEPS as $k => $step ) {
				if ( 0 === $k ) {
					continue;
				}
				if ( $k === $j ) {
					$columns[ $step . '_at' ] = nresto_now();
				} elseif ( $k > $j ) {
					$columns[ $step . '_at' ] = null; // Retour en arrière après une erreur de manipulation.
				}
			}
		}
		if ( ! $wpdb->update( nresto_db( 'orders' ), $columns, array( 'id' => $order->id, 'status' => $from ) ) ) {
			return $conflict;
		}
		$touched = array( self::get( $restaurant->id, $id ) );
		if ( 'cancelled' === $to ) {
			$touched = array_merge( $touched, NResto_Payments::release_order( $restaurant, $order ) );
		}
		self::bump( $restaurant, $touched );
		if ( 'cancelled' === $to || $j > $i ) {
			NResto_Push::send( (int) $order->id );
		}
		return true;
	}

	public static function board( $restaurant_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( // phpcs:ignore
			$wpdb->prepare(
				'SELECT * FROM ' . nresto_db( 'orders' ) . " WHERE restaurant_id = %d AND ( status IN ('new','kitchen','ready') OR ( status = 'served' AND payment_status <> 'paid' ) ) ORDER BY id LIMIT 300", // phpcs:ignore
				$restaurant_id
			)
		);
		return self::views( $rows, true );
	}

	/** Chiffres du jour affichés au-dessus des commandes. */
	public static function today( $restaurant_id ) {
		global $wpdb;
		list( $start, $end ) = nresto_day_bounds( wp_date( 'Y-m-d' ) );
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT COUNT(*) AS n, AVG( TIMESTAMPDIFF( SECOND, kitchen_at, ready_at ) ) AS cooking FROM ' . nresto_db( 'orders' ) . " WHERE restaurant_id = %d AND status <> 'cancelled' AND created_at >= %s AND created_at < %s", $restaurant_id, $start, $end ) ); // phpcs:ignore
		$sum = $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(amount) FROM ' . nresto_db( 'payments' ) . " WHERE restaurant_id = %d AND status = 'paid' AND paid_at >= %s AND paid_at < %s", $restaurant_id, $start, $end ) ); // phpcs:ignore
		return array(
			'orders'   => $row ? (int) $row->n : 0,
			'cooking'  => $row && null !== $row->cooking ? max( 1, (int) round( $row->cooking / 60 ) ) : null,
			'received' => (int) $sum,
		);
	}

	/** Commandes et chiffres d'une journée. */
	public static function day( $restaurant_id, $day ) {
		global $wpdb;
		list( $start, $end ) = nresto_day_bounds( $day );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'orders' ) . ' WHERE restaurant_id = %d AND created_at >= %s AND created_at < %s ORDER BY id DESC LIMIT 1000', $restaurant_id, $start, $end ) ); // phpcs:ignore
		$byop  = $wpdb->get_results( $wpdb->prepare( 'SELECT operator, SUM(amount) AS amount, COUNT(*) AS n FROM ' . nresto_db( 'payments' ) . " WHERE restaurant_id = %d AND status = 'paid' AND paid_at >= %s AND paid_at < %s GROUP BY operator ORDER BY amount DESC", $restaurant_id, $start, $end ) ); // phpcs:ignore
		$dupes = $wpdb->get_results( $wpdb->prepare( 'SELECT operator, amount, table_name, customer_ref, provider_ref FROM ' . nresto_db( 'payments' ) . ' WHERE restaurant_id = %d AND duplicate = 1 AND paid_at >= %s AND paid_at < %s', $restaurant_id, $start, $end ) ); // phpcs:ignore
		return array(
			'orders'     => self::views( $rows, true ),
			'received'   => array_map(
				function ( $r ) {
					return array( 'operator' => $r->operator, 'label' => NResto_Payments::label( $r->operator ), 'amount' => (int) $r->amount, 'count' => (int) $r->n );
				},
				$byop
			),
			'duplicates' => array_map(
				function ( $r ) {
					return array( 'label' => NResto_Payments::label( $r->operator ), 'amount' => (int) $r->amount, 'table' => $r->table_name, 'ref' => $r->customer_ref ? $r->customer_ref : $r->provider_ref );
				},
				$dupes
			),
		);
	}

	/** Prépare des commandes pour l'affichage. La vue client ne contient pas les identifiants internes. */
	public static function views( $orders, $staff = false ) {
		$lines    = self::lines( wp_list_pluck( $orders, 'id' ) );
		$payments = NResto_Payments::by_ids( wp_list_pluck( $orders, 'payment_id' ) );
		$out      = array();
		foreach ( $orders as $o ) {
			$payment = isset( $payments[ (int) $o->payment_id ] ) ? $payments[ (int) $o->payment_id ] : null;
			$view    = array(
				'token'         => $o->token,
				'number'        => (int) $o->number,
				'table'         => $o->table_name,
				'customer'      => $o->customer,
				'note'          => $o->note,
				'total'         => (int) $o->total,
				'status'        => $o->status,
				'reason'        => $o->cancel_reason,
				'payment'       => $o->payment_status,
				'operator'      => $payment ? $payment->operator : '',
				'pay_state'     => $payment ? $payment->status : '',
				'at'            => array(
					'new'       => nresto_ts( $o->created_at ),
					'kitchen'   => nresto_ts( $o->kitchen_at ),
					'ready'     => nresto_ts( $o->ready_at ),
					'served'    => nresto_ts( $o->served_at ),
					'cancelled' => nresto_ts( $o->cancelled_at ),
				),
				'lines'         => isset( $lines[ (int) $o->id ] ) ? $lines[ (int) $o->id ] : array(),
			);
			if ( $staff ) {
				$view['id'] = (int) $o->id;
			} else {
				$view['live'] = NResto_Live::url( $o->token );
			}
			$out[] = $view;
		}
		return $out;
	}
}
