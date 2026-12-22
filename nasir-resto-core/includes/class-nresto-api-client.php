<?php
/**
 * API publique : ce que le téléphone du client et les services de paiement peuvent appeler.
 * L'accès repose sur des jetons non devinables (table, commande, clé de notification).
 */

defined( 'ABSPATH' ) || exit;

class NResto_Api_Client {

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		$routes = array(
			array( '/client/orders', 'POST', 'create_order' ),
			array( '/client/track', 'GET', 'track' ),
			array( '/client/pay', 'POST', 'pay' ),
			array( '/client/verify', 'POST', 'verify' ),
			array( '/client/push', 'POST', 'push' ),
			array( '/client/push-message', 'POST', 'push_message' ),
			array( '/hook/wave/(?P<key>[a-z0-9]{32})', 'POST', 'hook_wave' ),
			array( '/hook/paytech/(?P<key>[a-z0-9]{32})', 'POST', 'hook_paytech' ),
		);
		foreach ( $routes as $r ) {
			register_rest_route( 'nresto/v1', $r[0], array( 'methods' => $r[1], 'callback' => array( __CLASS__, $r[2] ), 'permission_callback' => '__return_true' ) );
		}
	}

	/** Réponse jamais mise en cache, y compris par LiteSpeed. */
	public static function ok( $data ) {
		$response = new WP_REST_Response( $data );
		$response->header( 'Cache-Control', 'no-store, private' );
		$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
		return $response;
	}

	private static function limited() {
		return new WP_Error( 'nresto_slow', 'Trop de demandes. Patientez une minute.', array( 'status' => 429 ) );
	}

	public static function create_order( $req ) {
		// Les clients d'un même Wi-Fi partagent une adresse IP : la limite reste large.
		if ( ! nresto_throttle( 'order|' . nresto_ip(), 60, 10 * MINUTE_IN_SECONDS ) ) {
			return self::limited();
		}
		$table      = NResto_Tables::by_token( (string) $req['table'] );
		$restaurant = $table ? NResto_Restaurants::get( $table->restaurant_id ) : null;
		if ( ! $restaurant || 'active' !== $restaurant->status ) {
			return new WP_Error( 'nresto_table', 'Ce QR code n’est plus valable. Demandez à un serveur.', array( 'status' => 404 ) );
		}
		$order = NResto_Orders::create( $restaurant, $table, $req->get_params() );
		return is_wp_error( $order ) ? $order : self::ok( array( 'token' => $order->token, 'url' => NResto_Router::url( 'suivi', $order->token ) ) );
	}

	/**
	 * Commandes correspondant aux jetons, toutes du même restaurant.
	 *
	 * @return array|WP_Error array( restaurant, orders )
	 */
	private static function orders( $tokens ) {
		$tokens     = is_array( $tokens ) ? $tokens : explode( ',', (string) $tokens );
		$orders     = NResto_Orders::by_tokens( array_filter( $tokens, 'is_string' ) );
		$restaurant = $orders ? NResto_Restaurants::get( $orders[0]->restaurant_id ) : null;
		if ( ! $restaurant ) {
			return new WP_Error( 'nresto_not_found', 'Commande introuvable.', array( 'status' => 404 ) );
		}
		$orders = array_values( array_filter( $orders, function ( $o ) use ( $restaurant ) { return (int) $o->restaurant_id === $restaurant->id; } ) );
		return array( $restaurant, $orders );
	}

	public static function track( $req ) {
		$found = self::orders( $req['t'] );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		return self::ok( array( 'orders' => NResto_Orders::views( $found[1] ), 'options' => array_values( NResto_Payments::options( $found[0] ) ), 'now' => time() ) );
	}

	public static function pay( $req ) {
		if ( ! nresto_throttle( 'pay|' . nresto_ip(), 40, 10 * MINUTE_IN_SECONDS ) ) {
			return self::limited();
		}
		$found = self::orders( $req['orders'] );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		list( $restaurant, $orders ) = $found;
		$due = array_values( array_filter( $orders, function ( $o ) { return 'cancelled' !== $o->status && 'paid' !== $o->payment_status; } ) );
		if ( ! $due ) {
			return new WP_Error( 'nresto_paid', 'Tout est déjà réglé. Merci !', array( 'status' => 409 ) );
		}
		$result = NResto_Payments::start( $restaurant, $due, sanitize_key( (string) $req['operator'] ), (string) $req['ref'], NResto_Router::url( 'suivi', $due[0]->token ) );
		return is_wp_error( $result ) ? $result : self::ok( $result );
	}

	/** Le client revient de Wave : on demande à Wave si le paiement est passé. */
	public static function verify( $req ) {
		$found = self::orders( $req['orders'] );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		foreach ( NResto_Payments::by_ids( wp_list_pluck( $found[1], 'payment_id' ) ) as $payment ) {
			NResto_Payments::verify( $found[0], $payment );
		}
		return self::ok( array( 'done' => true ) );
	}

	public static function push( $req ) {
		$found = self::orders( $req['orders'] );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		$ok = NResto_Push::subscribe( wp_list_pluck( $found[1], 'id' ), (string) $req['endpoint'] );
		return is_wp_error( $ok ) ? $ok : self::ok( array( 'done' => true ) );
	}

	public static function push_message( $req ) {
		$message = NResto_Push::message( (string) $req['endpoint'] );
		return $message ? self::ok( $message ) : new WP_Error( 'nresto_not_found', 'Rien à afficher.', array( 'status' => 404 ) );
	}

	/** Wave signale un changement. On ne croit pas le message : on interroge Wave avec la clé du restaurant. */
	public static function hook_wave( $req ) {
		$restaurant = NResto_Restaurants::by_hook_key( $req['key'] );
		$body       = $req->get_json_params();
		$ref        = isset( $body['data']['id'] ) && is_string( $body['data']['id'] ) ? $body['data']['id'] : '';
		$payment    = $restaurant && $ref ? NResto_Payments::by( $restaurant->id, 'provider_ref', $ref ) : null;
		if ( $payment && 'wave_api' === $payment->route ) {
			NResto_Payments::verify( $restaurant, $payment, true );
		}
		return self::ok( array( 'received' => true ) );
	}

	public static function hook_paytech( $req ) {
		$restaurant = NResto_Restaurants::by_hook_key( $req['key'] );
		$data       = $req->get_params();
		$ref        = isset( $data['ref_command'] ) && is_string( $data['ref_command'] ) ? $data['ref_command'] : '';
		$payment    = $restaurant && $ref ? NResto_Payments::by( $restaurant->id, 'token', $ref ) : null;
		if ( ! $payment || 'paytech' !== $payment->route || ! NResto_Paytech::notification_is_valid( $restaurant, $payment, $data ) ) {
			return new WP_Error( 'nresto_ipn', 'IPN KO', array( 'status' => 403 ) );
		}
		if ( isset( $data['type_event'] ) && 'sale_complete' === $data['type_event'] ) {
			NResto_Payments::confirm( $restaurant, $payment );
		}
		return self::ok( 'IPN OK' );
	}
}
