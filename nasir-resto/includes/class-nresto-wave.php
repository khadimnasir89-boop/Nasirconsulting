<?php
/**
 * Wave Checkout : l'argent va directement sur le compte Wave Business du restaurant.
 * Documentation : https://docs.wave.com/checkout
 */

defined( 'ABSPATH' ) || exit;

class NResto_Wave {

	private static function call( $restaurant, $method, $path, $body = null ) {
		$key = nresto_decrypt( $restaurant->settings['wave']['key'] );
		if ( ! $key ) {
			return new WP_Error( 'nresto_wave', 'Clé Wave manquante.' );
		}
		$base = apply_filters( 'nresto_wave_api', 'https://api.wave.com' );
		$res  = wp_remote_request(
			$base . $path,
			array(
				'method'  => $method,
				'timeout' => 15,
				'headers' => array( 'Authorization' => 'Bearer ' . $key, 'Content-Type' => 'application/json' ),
				'body'    => null === $body ? null : wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = wp_remote_retrieve_response_code( $res );
		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error( 'nresto_wave', is_array( $data ) && isset( $data['message'] ) ? (string) $data['message'] : 'Réponse Wave ' . $code, array( 'code' => $code ) );
		}
		return is_array( $data ) ? $data : array();
	}

	/** Ouvre une session de paiement. Renvoie array( ref, url ) ou WP_Error. */
	public static function start( $restaurant, $payment, $return_url ) {
		$session = self::call(
			$restaurant,
			'POST',
			'/v1/checkout/sessions',
			array(
				'amount'           => (string) $payment->amount,
				'currency'         => 'XOF',
				'client_reference' => $payment->token,
				'success_url'      => add_query_arg( 'paiement', 'retour', $return_url ),
				'error_url'        => add_query_arg( 'paiement', 'echec', $return_url ),
			)
		);
		if ( is_wp_error( $session ) ) {
			return $session;
		}
		if ( empty( $session['id'] ) || empty( $session['wave_launch_url'] ) ) {
			return new WP_Error( 'nresto_wave', 'Réponse Wave incomplète.' );
		}
		return array( 'ref' => (string) $session['id'], 'url' => (string) $session['wave_launch_url'] );
	}

	/** Demande à Wave où en est le paiement : 'paid', 'pending', 'expired' ou WP_Error. */
	public static function check( $restaurant, $payment ) {
		$session = self::call( $restaurant, 'GET', '/v1/checkout/sessions/' . rawurlencode( $payment->provider_ref ) );
		if ( is_wp_error( $session ) ) {
			return $session;
		}
		$paid = isset( $session['payment_status'], $session['amount'], $session['currency'] )
			&& 'succeeded' === $session['payment_status']
			&& (int) $session['amount'] === (int) $payment->amount
			&& 'XOF' === $session['currency'];
		if ( $paid ) {
			return 'paid';
		}
		return isset( $session['checkout_status'] ) && 'expired' === $session['checkout_status'] ? 'expired' : 'pending';
	}

	/** Ferme une session abandonnée pour que le client ne paie pas deux fois. */
	public static function expire( $restaurant, $payment ) {
		self::call( $restaurant, 'POST', '/v1/checkout/sessions/' . rawurlencode( $payment->provider_ref ) . '/expire' );
	}
}
