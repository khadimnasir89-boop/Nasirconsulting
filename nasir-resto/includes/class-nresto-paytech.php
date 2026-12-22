<?php
/**
 * PayTech (Sénégal) : Orange Money, Mixx by Yas, Wave et carte avec un seul compte marchand.
 * Documentation : https://doc.paytech.sn
 */

defined( 'ABSPATH' ) || exit;

class NResto_Paytech {

	/** Noms attendus par PayTech dans "target_payment". */
	const TARGETS = array(
		'wave'   => 'Wave',
		'orange' => 'Orange Money',
		'free'   => 'Free Money',
		'card'   => 'Carte Bancaire',
	);

	/** Ouvre une page de paiement. Renvoie array( ref, url ) ou WP_Error. */
	public static function start( $restaurant, $payment, $return_url ) {
		$conf = $restaurant->settings['paytech'];
		$base = apply_filters( 'nresto_paytech_api', 'https://paytech.sn/api' );
		$res  = wp_remote_post(
			$base . '/payment/request-payment',
			array(
				'timeout' => 20,
				'headers' => array(
					'Accept'       => 'application/json',
					'Content-Type' => 'application/json',
					'API_KEY'      => nresto_decrypt( $conf['key'] ),
					'API_SECRET'   => nresto_decrypt( $conf['secret'] ),
				),
				'body'    => wp_json_encode(
					array(
						'item_name'      => 'Addition ' . $payment->table_name,
						'item_price'     => (int) $payment->amount,
						'currency'       => 'XOF',
						'ref_command'    => $payment->token,
						'command_name'   => $restaurant->name . ' - ' . $payment->table_name,
						'env'            => $conf['test'] ? 'test' : 'prod',
						'ipn_url'        => rest_url( 'nresto/v1/hook/paytech/' . $restaurant->hook_key ),
						'success_url'    => add_query_arg( 'paiement', 'retour', $return_url ),
						'cancel_url'     => add_query_arg( 'paiement', 'echec', $return_url ),
						'target_payment' => self::TARGETS[ $payment->operator ],
					)
				),
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		$url  = is_array( $data ) ? ( ! empty( $data['redirect_url'] ) ? $data['redirect_url'] : ( isset( $data['redirectUrl'] ) ? $data['redirectUrl'] : '' ) ) : '';
		if ( ! $url || empty( $data['success'] ) || 1 !== (int) $data['success'] ) {
			return new WP_Error( 'nresto_paytech', is_array( $data ) && ! empty( $data['message'] ) && is_string( $data['message'] ) ? $data['message'] : 'Réponse PayTech invalide.' );
		}
		return array( 'ref' => isset( $data['token'] ) ? (string) $data['token'] : '', 'url' => (string) $url );
	}

	/** Vérifie que la notification vient bien de PayTech et concerne ce montant. */
	public static function notification_is_valid( $restaurant, $payment, $data ) {
		$key    = nresto_decrypt( $restaurant->settings['paytech']['key'] );
		$secret = nresto_decrypt( $restaurant->settings['paytech']['secret'] );
		$str    = function ( $name ) use ( $data ) {
			return isset( $data[ $name ] ) && is_scalar( $data[ $name ] ) ? (string) $data[ $name ] : '';
		};
		if ( ! $key || ! $secret || $str( 'ref_command' ) !== $payment->token ) {
			return false;
		}
		if ( '' !== $str( 'hmac_compute' ) ) {
			$amount = '' !== $str( 'final_item_price' ) ? $str( 'final_item_price' ) : $str( 'item_price' );
			$signed = hash_equals( hash_hmac( 'sha256', $amount . '|' . $str( 'ref_command' ) . '|' . $key, $secret ), $str( 'hmac_compute' ) );
		} else {
			$signed = hash_equals( hash( 'sha256', $key ), $str( 'api_key_sha256' ) ) && hash_equals( hash( 'sha256', $secret ), $str( 'api_secret_sha256' ) );
		}
		// En test, PayTech débite un petit montant symbolique : seul le prix demandé est comparé.
		$asked = '' !== $str( 'initial_item_price' ) ? $str( 'initial_item_price' ) : $str( 'item_price' );
		return $signed && (int) $asked === (int) $payment->amount;
	}
}
