<?php
/**
 * API de l'espace restaurant. Chaque appel est limité au restaurant de la personne connectée.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Api_Resto {

	/** Restaurant autorisé pour la requête en cours. */
	private static $r;

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		$routes = array(
			array( '/resto/board', 'GET', 'board' ),
			array( '/resto/open', 'POST', 'open' ),
			array( '/resto/orders/(?P<id>\d+)/status', 'POST', 'order_status' ),
			array( '/resto/orders/collect', 'POST', 'collect' ),
			array( '/resto/payments/(?P<id>\d+)', 'POST', 'payment' ),
			array( '/resto/menu', 'GET', 'menu' ),
			array( '/resto/categories', 'POST', 'category' ),
			array( '/resto/items', 'POST', 'item' ),
			array( '/resto/reorder', 'POST', 'reorder' ),
			array( '/resto/images', 'POST', 'image' ),
			array( '/resto/tables', 'GET', 'tables' ),
			array( '/resto/tables', 'POST', 'table' ),
			array( '/resto/day', 'GET', 'day' ),
			array( '/resto/export', 'GET', 'export' ),
			array( '/resto/settings', 'GET', 'settings' ),
			array( '/resto/settings', 'POST', 'save_settings' ),
			array( '/resto/password', 'POST', 'password' ),
		);
		foreach ( $routes as $r ) {
			register_rest_route( 'nresto/v1', $r[0], array( 'methods' => $r[1], 'callback' => array( __CLASS__, $r[2] ), 'permission_callback' => array( __CLASS__, 'allowed' ) ) );
		}
	}

	public static function allowed( $req ) {
		$restaurant = NResto_Access::current_restaurant( (int) $req->get_header( 'x_nresto_restaurant' ) );
		if ( is_wp_error( $restaurant ) ) {
			return $restaurant;
		}
		self::$r = $restaurant;
		return true;
	}

	private static function ok( $data = array( 'done' => true ) ) {
		return NResto_Api_Client::ok( $data );
	}

	private static function result( $result ) {
		return is_wp_error( $result ) ? $result : self::ok();
	}

	/* ---------- Commandes ---------- */

	public static function board() {
		return self::ok(
			array(
				'orders'   => NResto_Orders::board( self::$r->id ),
				'payments' => NResto_Payments::waiting( self::$r->id ),
				'open'     => self::$r->is_open,
				'today'    => NResto_Orders::today( self::$r->id ),
				'now'      => time(),
			)
		);
	}

	public static function open( $req ) {
		NResto_Restaurants::update( self::$r->id, array( 'is_open' => $req['open'] ? 1 : 0 ) );
		NResto_Live::bump( self::$r->live_key );
		return self::ok();
	}

	public static function order_status( $req ) {
		return self::result( NResto_Orders::set_status( self::$r, (int) $req['id'], (string) $req['from'], (string) $req['to'], (string) $req['reason'] ) );
	}

	public static function collect( $req ) {
		$operator = sanitize_key( (string) $req['operator'] );
		if ( ! isset( ( NResto_Restaurants::OPERATORS + array( 'cash' => 1, 'card' => 1 ) )[ $operator ] ) ) {
			return new WP_Error( 'nresto_operator', 'Choisissez un moyen de paiement.', array( 'status' => 400 ) );
		}
		$orders = array_values(
			array_filter(
				NResto_Orders::by_ids( self::$r->id, $req['ids'] ),
				function ( $o ) {
					return 'paid' !== $o->payment_status && 'cancelled' !== $o->status;
				}
			)
		);
		if ( ! $orders ) {
			return new WP_Error( 'nresto_paid', 'Cette commande est déjà réglée.', array( 'status' => 409 ) );
		}
		return self::result( NResto_Payments::collect( self::$r, $orders, $operator ) );
	}

	public static function payment( $req ) {
		$payment = NResto_Payments::get( self::$r->id, (int) $req['id'] );
		if ( ! $payment ) {
			return new WP_Error( 'nresto_not_found', 'Ce paiement n’existe pas.', array( 'status' => 404 ) );
		}
		$by_hand = in_array( $payment->route, array( 'manual', 'cash' ), true );
		if ( 'check' === $req['action'] ) {
			return self::ok( array( 'status' => NResto_Payments::verify( self::$r, $payment ) ) );
		}
		if ( ! $by_hand || 'pending' !== $payment->status ) {
			return new WP_Error( 'nresto_conflict', 'Ce paiement a déjà été traité.', array( 'status' => 409 ) );
		}
		if ( 'confirm' === $req['action'] ) {
			NResto_Payments::confirm( self::$r, $payment );
		} else {
			NResto_Payments::reject( self::$r, $payment );
		}
		return self::ok();
	}

	public static function day( $req ) {
		$date = (string) $req['date'];
		$day  = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) && strtotime( $date ) ? $date : wp_date( 'Y-m-d' );
		return self::ok( array( 'date' => $day, 'today' => wp_date( 'Y-m-d' ) ) + NResto_Orders::day( self::$r->id, $day ) );
	}

	/** Fichier Excel du catalogue ou des ventes. */
	public static function export( $req ) {
		$file = 'catalogue' === $req['type'] ? NResto_Export::catalogue( self::$r ) : NResto_Export::sales( self::$r, (string) $req['from'], (string) $req['to'] );
		return is_wp_error( $file ) ? $file : self::ok( $file );
	}

	/* ---------- Menu ---------- */

	public static function menu() {
		return self::ok( NResto_Menu::full( self::$r->id ) );
	}

	public static function category( $req ) {
		$id = (int) $req['id'];
		return self::result( 'delete' === $req['action'] ? NResto_Menu::delete_category( self::$r->id, $id ) : NResto_Menu::save_category( self::$r->id, $id, $req['name'] ) );
	}

	public static function item( $req ) {
		$id = (int) $req['id'];
		return self::result( 'delete' === $req['action'] ? NResto_Menu::delete_item( self::$r->id, $id ) : NResto_Menu::save_item( self::$r->id, $id, $req->get_json_params() ) );
	}

	public static function reorder( $req ) {
		$type = (string) $req['type'];
		if ( ! in_array( $type, array( 'categories', 'items', 'tables' ), true ) ) {
			return new WP_Error( 'nresto_type', 'Liste inconnue.', array( 'status' => 400 ) );
		}
		NResto_Menu::reorder( $type, self::$r->id, $req['ids'] );
		return self::ok();
	}

	/** Photo d'un plat ou logo, rangée dans la médiathèque et marquée au nom du restaurant. */
	public static function image( $req ) {
		$files = $req->get_file_params();
		if ( empty( $files['file'] ) ) {
			return new WP_Error( 'nresto_image', 'Aucune image reçue.', array( 'status' => 400 ) );
		}
		if ( $files['file']['size'] > 6 * MB_IN_BYTES ) {
			return new WP_Error( 'nresto_image', 'Cette image dépasse 6 Mo.', array( 'status' => 400 ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$upload = wp_handle_upload(
			$files['file'],
			array( 'test_form' => false, 'mimes' => array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ) )
		);
		if ( isset( $upload['error'] ) ) {
			return new WP_Error( 'nresto_image', 'Image refusée. Utilisez une photo JPG, PNG ou WebP.', array( 'status' => 400 ) );
		}
		$id = wp_insert_attachment( array( 'post_mime_type' => $upload['type'], 'post_title' => self::$r->name, 'post_status' => 'inherit' ), $upload['file'], 0, true );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'nresto_image', 'L’image n’a pas été enregistrée. Réessayez.', array( 'status' => 500 ) );
		}
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
		update_post_meta( $id, '_nresto_restaurant', self::$r->id );
		return self::ok( array( 'id' => $id, 'url' => nresto_image( $id ) ) );
	}

	/* ---------- Tables ---------- */

	public static function tables() {
		return self::ok( NResto_Tables::all( self::$r->id ) );
	}

	public static function table( $req ) {
		$id = (int) $req['id'];
		switch ( $req['action'] ) {
			case 'add':
				return self::result( NResto_Tables::add_many( self::$r->id, $req['count'] ) );
			case 'rename':
				return self::result( NResto_Tables::rename( self::$r->id, $id, $req['name'] ) );
			case 'renew':
				return self::result( NResto_Tables::renew( self::$r->id, $id ) );
			case 'delete':
				return self::result( NResto_Tables::delete( self::$r->id, $id ) );
		}
		return new WP_Error( 'nresto_action', 'Action inconnue.', array( 'status' => 400 ) );
	}

	/* ---------- Réglages ---------- */

	public static function settings() {
		return self::ok( NResto_Restaurants::private_view( self::$r ) );
	}

	public static function save_settings( $req ) {
		$data    = $req->get_json_params();
		$s       = self::$r->settings;
		$columns = array();
		if ( isset( $data['name'] ) ) {
			$columns['name'] = nresto_text( $data['name'], 120 );
			if ( '' === $columns['name'] ) {
				return new WP_Error( 'nresto_name', 'Donnez un nom au restaurant.', array( 'status' => 400 ) );
			}
		}
		if ( isset( $data['phone'] ) ) {
			$columns['phone'] = nresto_text( $data['phone'], 40 );
		}
		if ( isset( $data['address'] ) ) {
			$columns['address'] = nresto_text( $data['address'] );
		}
		if ( isset( $data['color'] ) ) {
			$columns['color'] = nresto_color( $data['color'], self::$r->color );
		}
		if ( isset( $data['logo_id'] ) ) {
			$logo = (int) $data['logo_id'];
			if ( $logo && ! NResto_Menu::owns_image( self::$r->id, $logo ) ) {
				return new WP_Error( 'nresto_image', 'Cette image n’est pas disponible.', array( 'status' => 400 ) );
			}
			$columns['logo_id'] = $logo;
		}
		if ( isset( $data['welcome'] ) ) {
			$s['welcome'] = nresto_text( $data['welcome'], 160 );
		}
		if ( isset( $data['cover_id'] ) ) {
			$cover = (int) $data['cover_id'];
			if ( $cover && ! NResto_Menu::owns_image( self::$r->id, $cover ) ) {
				return new WP_Error( 'nresto_image', 'Cette image n’est pas disponible.', array( 'status' => 400 ) );
			}
			$s['cover_id'] = $cover;
		}
		if ( isset( $data['cash'] ) ) {
			$s['cash'] = (bool) $data['cash'];
		}
		foreach ( NResto_Restaurants::OPERATORS as $op => $label ) {
			if ( ! isset( $data['manual'][ $op ] ) || ! is_array( $data['manual'][ $op ] ) ) {
				continue;
			}
			$in   = $data['manual'][ $op ] + $s['manual'][ $op ];
			$link = esc_url_raw( trim( (string) $in['link'] ), array( 'https' ) );
			if ( '' !== trim( (string) $in['link'] ) && ! $link ) {
				return new WP_Error( 'nresto_link', $label . ' : le lien de paiement doit commencer par https://', array( 'status' => 400 ) );
			}
			$s['manual'][ $op ] = array( 'on' => (bool) $in['on'], 'number' => nresto_text( $in['number'], 40 ), 'holder' => nresto_text( $in['holder'], 60 ), 'link' => $link );
			if ( $in['on'] && ! $s['manual'][ $op ]['number'] && ! $link ) {
				return new WP_Error( 'nresto_number', $label . ' : indiquez un numéro ou un lien de paiement.', array( 'status' => 400 ) );
			}
		}
		foreach ( array( 'wave' => array( 'key' ), 'paytech' => array( 'key', 'secret' ) ) as $gateway => $secrets ) {
			if ( ! isset( $data[ $gateway ] ) || ! is_array( $data[ $gateway ] ) ) {
				continue;
			}
			$in = $data[ $gateway ];
			// Un champ laissé vide garde la clé enregistrée.
			foreach ( $secrets as $field ) {
				$value = isset( $in[ $field ] ) && is_string( $in[ $field ] ) ? trim( $in[ $field ] ) : '';
				if ( '' !== $value ) {
					$s[ $gateway ][ $field ] = nresto_encrypt( $value );
				}
			}
			$s[ $gateway ]['on'] = ! empty( $in['on'] );
			if ( 'paytech' === $gateway ) {
				$s['paytech']['test'] = ! empty( $in['test'] );
			}
			if ( $s[ $gateway ]['on'] ) {
				foreach ( $secrets as $field ) {
					if ( ! $s[ $gateway ][ $field ] ) {
						return new WP_Error( 'nresto_key', ( 'wave' === $gateway ? 'Wave automatique' : 'PayTech' ) . ' : collez la clé avant d’activer.', array( 'status' => 400 ) );
					}
				}
				if ( 0 !== strpos( home_url(), 'https://' ) ) {
					return new WP_Error( 'nresto_https', 'Le site doit être en https:// pour les paiements automatiques.', array( 'status' => 400 ) );
				}
			}
		}
		$columns['settings'] = $s;
		if ( ! NResto_Restaurants::update( self::$r->id, $columns ) ) {
			return new WP_Error( 'nresto_db', 'Les réglages n’ont pas été enregistrés. Réessayez.', array( 'status' => 500 ) );
		}
		return self::ok( NResto_Restaurants::private_view( NResto_Restaurants::get( self::$r->id ) ) );
	}

	public static function password( $req ) {
		$user = wp_get_current_user();
		if ( ! NResto_Access::is_restaurant_user( $user ) ) {
			return new WP_Error( 'nresto_admin', 'Changez le mot de passe administrateur depuis WordPress.', array( 'status' => 400 ) );
		}
		if ( ! nresto_throttle( 'password|' . $user->ID, 8, 15 * MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'nresto_slow', 'Trop d’essais. Réessayez dans 15 minutes.', array( 'status' => 429 ) );
		}
		if ( ! wp_check_password( (string) $req['current'], $user->user_pass, $user->ID ) ) {
			return new WP_Error( 'nresto_password', 'Le mot de passe actuel est incorrect.', array( 'status' => 400 ) );
		}
		if ( mb_strlen( (string) $req['new'] ) < 8 ) {
			return new WP_Error( 'nresto_password', 'Choisissez au moins 8 caractères.', array( 'status' => 400 ) );
		}
		wp_set_password( (string) $req['new'], $user->ID );
		wp_set_auth_cookie( $user->ID, true, is_ssl() );
		return self::ok( array( 'reload' => true ) );
	}
}
