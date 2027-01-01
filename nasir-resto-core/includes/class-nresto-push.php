<?php
/**
 * Notifications sur le téléphone du client, même écran verrouillé (Web Push, protocole VAPID).
 *
 * Le message envoyé est vide : le téléphone se réveille puis demande au site où
 * en est la commande. Aucune donnée ne transite donc par Google ou Mozilla.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Push {

	/** Seuls services de notification acceptés : le serveur n'appelle jamais une autre adresse. */
	const HOSTS = '/^https:\/\/(fcm\.googleapis\.com|[a-z0-9.-]+\.push\.services\.mozilla\.com|[a-z0-9.-]+\.notify\.windows\.com|web\.push\.apple\.com)\//';

	private static function b64( $raw ) {
		return rtrim( strtr( base64_encode( $raw ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	}

	/** Paire de clés du site, créée à la première utilisation. */
	private static function keys() {
		$keys = get_option( 'nresto_vapid' );
		if ( is_array( $keys ) && nresto_decrypt( $keys['private'] ) ) {
			return $keys;
		}
		$pkey = openssl_pkey_new( array( 'curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC ) );
		if ( ! $pkey || ! openssl_pkey_export( $pkey, $pem ) ) {
			return null;
		}
		$ec   = openssl_pkey_get_details( $pkey )['ec'];
		$keys = array(
			'public'  => self::b64( "\x04" . str_pad( $ec['x'], 32, "\0", STR_PAD_LEFT ) . str_pad( $ec['y'], 32, "\0", STR_PAD_LEFT ) ),
			'private' => nresto_encrypt( $pem ),
		);
		update_option( 'nresto_vapid', $keys, false );
		return $keys;
	}

	/** Clé publique donnée au navigateur ; vide si l'hébergeur ne permet pas les notifications. */
	public static function public_key() {
		$keys = is_ssl() || 'localhost' === wp_parse_url( home_url(), PHP_URL_HOST ) ? self::keys() : null;
		return $keys ? $keys['public'] : '';
	}

	public static function subscribe( $order_ids, $endpoint ) {
		global $wpdb;
		if ( strlen( $endpoint ) > 1000 || ! preg_match( self::HOSTS, $endpoint ) ) {
			return new WP_Error( 'nresto_push', 'Notifications indisponibles sur ce navigateur.', array( 'status' => 400 ) );
		}
		foreach ( $order_ids as $id ) {
			$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO ' . nresto_db( 'push' ) . ' (order_id, endpoint_hash, endpoint, created_at) VALUES (%d, %s, %s, %s)', $id, hash( 'sha256', $endpoint ), $endpoint, nresto_now() ) ); // phpcs:ignore
		}
		return true;
	}

	/** Réveille les téléphones abonnés à cette commande, sans attendre la réponse. */
	public static function send( $order_id ) {
		global $wpdb;
		foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT endpoint FROM ' . nresto_db( 'push' ) . ' WHERE order_id = %d LIMIT 10', $order_id ) ) as $endpoint ) { // phpcs:ignore
			$auth = self::authorization( $endpoint );
			if ( $auth ) {
				wp_remote_post(
					$endpoint,
					array(
						'blocking' => false,
						'timeout'  => 3,
						'headers'  => array( 'Authorization' => $auth, 'TTL' => '900', 'Urgency' => 'high', 'Content-Length' => '0' ),
						'body'     => '',
					)
				);
			}
		}
	}

	/** Signature VAPID : un JWT ES256 propre au service de notification visé. */
	public static function authorization( $endpoint ) {
		$keys = self::keys();
		$url  = wp_parse_url( $endpoint );
		if ( ! $keys || empty( $url['host'] ) ) {
			return '';
		}
		$input = self::b64( '{"typ":"JWT","alg":"ES256"}' ) . '.' . self::b64(
			wp_json_encode( array( 'aud' => 'https://' . $url['host'], 'exp' => time() + 12 * HOUR_IN_SECONDS, 'sub' => home_url( '/' ) ), JSON_UNESCAPED_SLASHES )
		);
		if ( ! openssl_sign( $input, $der, nresto_decrypt( $keys['private'] ), OPENSSL_ALGO_SHA256 ) ) {
			return '';
		}
		// OpenSSL renvoie la signature au format DER ; le JWT attend r et s bout à bout.
		$r_len = ord( $der[3] );
		$r     = substr( $der, 4, $r_len );
		$s     = substr( $der, 6 + $r_len );
		$raw   = '';
		foreach ( array( $r, $s ) as $part ) {
			$raw .= str_pad( ltrim( $part, "\0" ), 32, "\0", STR_PAD_LEFT );
		}
		return 'vapid t=' . $input . '.' . self::b64( $raw ) . ', k=' . $keys['public'];
	}

	/** Texte à afficher pour l'abonnement qui vient d'être réveillé. */
	public static function message( $endpoint ) {
		global $wpdb;
		$o = $wpdb->get_row( // phpcs:ignore
			$wpdb->prepare(
				'SELECT o.* FROM ' . nresto_db( 'push' ) . ' p JOIN ' . nresto_db( 'orders' ) . ' o ON o.id = p.order_id WHERE p.endpoint_hash = %s ORDER BY GREATEST( COALESCE(o.kitchen_at, o.created_at), COALESCE(o.ready_at, o.created_at), COALESCE(o.served_at, o.created_at), COALESCE(o.cancelled_at, o.created_at) ) DESC, o.id DESC LIMIT 1', // phpcs:ignore
				hash( 'sha256', $endpoint )
			)
		);
		if ( ! $o ) {
			return null;
		}
		$restaurant = NResto_Restaurants::get( $o->restaurant_id );
		$text       = array(
			'new'       => 'Votre commande n° %d est bien reçue.',
			'kitchen'   => 'Votre commande n° %d est en cuisine.',
			'ready'     => 'Votre commande n° %d est prête, elle arrive à votre table.',
			'served'    => 'Votre commande n° %d est servie. Bon appétit !',
			'cancelled' => 'Votre commande n° %d a été annulée par le restaurant.',
		);
		return array(
			'title' => $restaurant ? $restaurant->name : 'Votre commande',
			'body'  => sprintf( $text[ $o->status ], $o->number ),
			'url'   => NResto_Router::url( 'suivi', $o->token ),
			'icon'  => ( $restaurant ? nresto_image( $restaurant->logo_id ) : '' ) ?: NRESTO_URL . 'assets/img/icone-192.png',
			'tag'   => 'nresto-' . $o->token,
		);
	}

	public static function cleanup() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . nresto_db( 'push' ) . ' WHERE created_at < %s', gmdate( 'Y-m-d H:i:s', time() - 2 * DAY_IN_SECONDS ) ) ); // phpcs:ignore
	}
}
