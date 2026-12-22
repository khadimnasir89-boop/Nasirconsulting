<?php
/**
 * Paiements. Un paiement peut régler plusieurs commandes de la même table.
 *
 * Moyens ("operator") : wave, orange, free, card, cash.
 * Circuits ("route")  : wave_api et paytech (confirmés automatiquement),
 *                       manual (le client paie sur le compte du restaurant, le
 *                       gérant confirme), cash (le gérant encaisse).
 */

defined( 'ABSPATH' ) || exit;

class NResto_Payments {

	public static function label( $operator ) {
		$labels = NResto_Restaurants::OPERATORS + array( 'card' => 'Carte bancaire', 'cash' => 'Espèces' );
		return isset( $labels[ $operator ] ) ? $labels[ $operator ] : $operator;
	}

	/** Moyens proposés au client, avec le meilleur circuit disponible pour chacun. */
	public static function options( $restaurant ) {
		$s       = $restaurant->settings;
		$paytech = $s['paytech']['on'] && $s['paytech']['key'] && $s['paytech']['secret'];
		$out     = array();
		foreach ( array_keys( NResto_Restaurants::OPERATORS ) as $op ) {
			$manual = $s['manual'][ $op ];
			if ( 'wave' === $op && $s['wave']['on'] && $s['wave']['key'] ) {
				$out[ $op ] = array( 'route' => 'wave_api' );
			} elseif ( $paytech ) {
				$out[ $op ] = array( 'route' => 'paytech' );
			} elseif ( $manual['on'] && ( $manual['number'] || $manual['link'] ) ) {
				$out[ $op ] = array( 'route' => 'manual', 'number' => $manual['number'], 'holder' => $manual['holder'], 'link' => $manual['link'] );
			}
		}
		if ( $paytech ) {
			$out['card'] = array( 'route' => 'paytech' );
		}
		if ( $s['cash'] ) {
			$out['cash'] = array( 'route' => 'cash' );
		}
		foreach ( $out as $op => $option ) {
			$out[ $op ] = array( 'id' => $op, 'label' => self::label( $op ) ) + $option;
		}
		return $out;
	}

	public static function by_ids( $ids ) {
		global $wpdb;
		$ids = array_unique( array_filter( array_map( 'intval', $ids ) ) );
		return $ids ? $wpdb->get_results( 'SELECT * FROM ' . nresto_db( 'payments' ) . ' WHERE id IN (' . implode( ',', $ids ) . ')', OBJECT_K ) : array(); // phpcs:ignore
	}

	public static function get( $restaurant_id, $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'payments' ) . ' WHERE id = %d AND restaurant_id = %d', $id, $restaurant_id ) ); // phpcs:ignore
	}

	public static function by( $restaurant_id, $column, $value ) {
		global $wpdb;
		$column = 'provider_ref' === $column ? 'provider_ref' : 'token';
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . nresto_db( 'payments' ) . " WHERE restaurant_id = %d AND $column = %s ORDER BY id DESC LIMIT 1", $restaurant_id, $value ) ); // phpcs:ignore
	}

	private static function orders_of( $payment ) {
		return NResto_Orders::by_ids( (int) $payment->restaurant_id, explode( ',', $payment->order_ids ) );
	}

	private static function set( $payment, $columns ) {
		global $wpdb;
		return $wpdb->update( nresto_db( 'payments' ), $columns, array( 'id' => $payment->id ) );
	}

	private static function insert( $restaurant, $orders, $operator, $route, $extra = array() ) {
		global $wpdb;
		$wpdb->insert(
			nresto_db( 'payments' ),
			$extra + array(
				'restaurant_id' => $restaurant->id,
				'token'         => nresto_token( 24 ),
				'operator'      => $operator,
				'route'         => $route,
				'amount'        => array_sum( array_map( 'intval', wp_list_pluck( $orders, 'total' ) ) ),
				'order_ids'     => implode( ',', wp_list_pluck( $orders, 'id' ) ),
				'table_name'    => $orders[0]->table_name,
				'created_at'    => nresto_now(),
			)
		);
		return self::get( $restaurant->id, $wpdb->insert_id );
	}

	/** Rattache un paiement à ses commandes et prévient les écrans. */
	private static function mark_orders( $restaurant, $orders, $payment_id, $status ) {
		global $wpdb;
		foreach ( $orders as $order ) {
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . nresto_db( 'orders' ) . " SET payment_id = %d, payment_status = %s WHERE id = %d AND payment_status <> 'paid'", $payment_id, $status, $order->id ) ); // phpcs:ignore
		}
		NResto_Orders::bump( $restaurant, $orders );
	}

	/**
	 * Le client choisit un moyen de paiement.
	 *
	 * @return array|WP_Error array( 'redirect' => url|null )
	 */
	public static function start( $restaurant, $orders, $operator, $customer_ref, $return_url ) {
		$options = self::options( $restaurant );
		if ( ! isset( $options[ $operator ] ) ) {
			return new WP_Error( 'nresto_operator', 'Ce moyen de paiement n’est pas disponible.', array( 'status' => 400 ) );
		}
		$route = $options[ $operator ]['route'];

		foreach ( self::open_payments( $restaurant, $orders ) as $old ) {
			if ( 'wave_api' === $old->route ) {
				// Le client a peut-être déjà payé juste avant de changer d'avis.
				if ( 'paid' === self::verify( $restaurant, $old, true ) ) {
					return new WP_Error( 'nresto_paid', 'Votre paiement Wave a bien été reçu.', array( 'status' => 409 ) );
				}
				NResto_Wave::expire( $restaurant, $old );
			}
			self::set( $old, array( 'status' => 'cancelled' ) );
		}

		$payment = self::insert( $restaurant, $orders, $operator, $route, array( 'customer_ref' => nresto_text( $customer_ref, 80 ) ) );
		if ( ! $payment ) {
			return new WP_Error( 'nresto_db', 'Le paiement n’a pas été enregistré. Réessayez.', array( 'status' => 500 ) );
		}
		if ( 'manual' === $route || 'cash' === $route ) {
			self::mark_orders( $restaurant, $orders, $payment->id, 'pending' );
			return array( 'redirect' => null );
		}

		$session = 'wave_api' === $route ? NResto_Wave::start( $restaurant, $payment, $return_url ) : NResto_Paytech::start( $restaurant, $payment, $return_url );
		if ( is_wp_error( $session ) ) {
			self::set( $payment, array( 'status' => 'failed' ) );
			self::mark_orders( $restaurant, $orders, 0, 'unpaid' );
			error_log( 'Nasir Resto, paiement ' . $route . ' (restaurant ' . $restaurant->id . ') : ' . $session->get_error_message() ); // phpcs:ignore
			return new WP_Error( 'nresto_gateway', self::label( $operator ) . ' ne répond pas. Réessayez ou choisissez un autre moyen de paiement.', array( 'status' => 502 ) );
		}
		self::set( $payment, array( 'provider_ref' => $session['ref'] ) );
		self::mark_orders( $restaurant, $orders, $payment->id, 'unpaid' );
		return array( 'redirect' => $session['url'] );
	}

	/** Paiements encore ouverts liés à ces commandes. */
	private static function open_payments( $restaurant, $orders ) {
		$found = array();
		foreach ( self::by_ids( wp_list_pluck( $orders, 'payment_id' ) ) as $payment ) {
			if ( 'pending' === $payment->status && (int) $payment->restaurant_id === $restaurant->id ) {
				$found[] = $payment;
			}
		}
		return $found;
	}

	/** Paiement reçu. Peut être appelé plusieurs fois sans effet supplémentaire. */
	public static function confirm( $restaurant, $payment ) {
		global $wpdb;
		$orders  = self::orders_of( $payment );
		$settled = array_filter( $orders, function ( $o ) { return 'paid' === $o->payment_status; } );
		// La condition sur le statut garantit qu'une seule requête simultanée gagne.
		$won = $wpdb->query( $wpdb->prepare( 'UPDATE ' . nresto_db( 'payments' ) . " SET status = 'paid', paid_at = %s, duplicate = %d WHERE id = %d AND status <> 'paid'", nresto_now(), $settled ? 1 : 0, $payment->id ) ); // phpcs:ignore
		if ( $won ) {
			// Un ancien paiement remplacé peut encore aboutir : le plus récent n'a plus lieu d'être.
			foreach ( self::open_payments( $restaurant, $orders ) as $other ) {
				if ( (int) $other->id !== (int) $payment->id ) {
					self::set( $other, array( 'status' => 'cancelled' ) );
				}
			}
			self::mark_orders( $restaurant, $orders, $payment->id, 'paid' );
		}
	}

	/** Le gérant n'a pas reçu l'argent annoncé. */
	public static function reject( $restaurant, $payment ) {
		if ( 'pending' !== $payment->status ) {
			return;
		}
		self::set( $payment, array( 'status' => 'rejected' ) );
		self::mark_orders( $restaurant, self::orders_of( $payment ), $payment->id, 'unpaid' );
	}

	/** Le gérant encaisse sans que le client l'ait demandé depuis son téléphone. */
	public static function collect( $restaurant, $orders, $operator ) {
		foreach ( self::open_payments( $restaurant, $orders ) as $old ) {
			if ( 'wave_api' === $old->route ) {
				if ( 'paid' === self::verify( $restaurant, $old, true ) ) {
					return new WP_Error( 'nresto_paid', 'Cette commande vient d’être payée par Wave.', array( 'status' => 409 ) );
				}
				NResto_Wave::expire( $restaurant, $old );
			}
			self::set( $old, array( 'status' => 'cancelled' ) );
		}
		self::confirm( $restaurant, self::insert( $restaurant, $orders, $operator, 'cash' === $operator ? 'cash' : 'manual' ) );
		return true;
	}

	/** Interroge Wave sur un paiement en attente. Limité à un appel toutes les 4 secondes. */
	public static function verify( $restaurant, $payment, $force = false ) {
		if ( 'wave_api' !== $payment->route || ! $payment->provider_ref || 'paid' === $payment->status ) {
			return $payment->status;
		}
		if ( ! $force && $payment->checked_at && nresto_ts( $payment->checked_at ) > time() - 4 ) {
			return $payment->status;
		}
		self::set( $payment, array( 'checked_at' => nresto_now() ) );
		$state = NResto_Wave::check( $restaurant, $payment );
		if ( 'paid' === $state ) {
			self::confirm( $restaurant, $payment );
			return 'paid';
		}
		if ( 'expired' === $state && 'pending' === $payment->status ) {
			self::set( $payment, array( 'status' => 'expired' ) );
			NResto_Orders::bump( $restaurant, self::orders_of( $payment ) );
			return 'expired';
		}
		return $payment->status;
	}

	/** Une commande est annulée : on libère le paiement en attente et les autres commandes qu'il couvrait. */
	public static function release_order( $restaurant, $order ) {
		$others = array();
		foreach ( self::open_payments( $restaurant, array( $order ) ) as $payment ) {
			if ( 'wave_api' === $payment->route ) {
				if ( 'paid' === self::verify( $restaurant, $payment, true ) ) {
					continue;
				}
				NResto_Wave::expire( $restaurant, $payment );
			}
			self::set( $payment, array( 'status' => 'cancelled' ) );
			$covered = self::orders_of( $payment );
			self::mark_orders( $restaurant, $covered, 0, 'unpaid' );
			$others = array_merge( $others, $covered );
		}
		return $others;
	}

	/** Ce que le gérant doit traiter : espèces à encaisser, paiements annoncés, paiements en ligne en cours. */
	public static function waiting( $restaurant_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( // phpcs:ignore
			$wpdb->prepare(
				'SELECT * FROM ' . nresto_db( 'payments' ) . " WHERE restaurant_id = %d AND status = 'pending' AND ( route IN ('cash','manual') OR created_at > %s ) ORDER BY id", // phpcs:ignore
				$restaurant_id,
				gmdate( 'Y-m-d H:i:s', time() - 40 * MINUTE_IN_SECONDS )
			)
		);
		return array_map(
			function ( $p ) {
				return array(
					'id'       => (int) $p->id,
					'operator' => $p->operator,
					'label'    => self::label( $p->operator ),
					'route'    => $p->route,
					'amount'   => (int) $p->amount,
					'table'    => $p->table_name,
					'ref'      => $p->customer_ref,
					'orders'   => array_map( 'intval', explode( ',', $p->order_ids ) ),
					'at'       => nresto_ts( $p->created_at ),
				);
			},
			$rows
		);
	}
}
