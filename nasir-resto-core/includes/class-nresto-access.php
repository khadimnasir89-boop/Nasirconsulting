<?php
/**
 * Comptes restaurant : rôle, rattachement, connexion, accès fermé à wp-admin.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Access {

	const ROLE = 'nresto_restaurant';
	const CAP  = 'nresto_manage';
	const META = 'nresto_restaurant_id';

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'keep_out_of_admin' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'hide_admin_bar' ) );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
		add_filter( 'auth_cookie_expiration', array( __CLASS__, 'session_length' ), 10, 3 );
	}

	public static function is_restaurant_user( $user = null ) {
		$user = $user ? $user : wp_get_current_user();
		return $user && $user->exists() && in_array( self::ROLE, (array) $user->roles, true );
	}

	public static function keep_out_of_admin() {
		if ( ! wp_doing_ajax() && self::is_restaurant_user() ) {
			wp_safe_redirect( NResto_Router::url( 'espace' ) );
			exit;
		}
	}

	public static function hide_admin_bar( $show ) {
		return self::is_restaurant_user() ? false : $show;
	}

	public static function login_redirect( $to, $requested, $user ) {
		return $user instanceof WP_User && self::is_restaurant_user( $user ) ? NResto_Router::url( 'espace' ) : $to;
	}

	/** La tablette du restaurant reste connectée 30 jours. */
	public static function session_length( $seconds, $user_id, $remember ) {
		$user = get_userdata( $user_id );
		return $remember && $user && self::is_restaurant_user( $user ) ? 30 * DAY_IN_SECONDS : $seconds;
	}

	/**
	 * Restaurant géré par la personne connectée.
	 *
	 * Un gérant n'accède qu'au sien, quel que soit l'identifiant demandé.
	 * L'administrateur choisit avec $asked.
	 *
	 * @return object|WP_Error
	 */
	public static function current_restaurant( $asked = 0 ) {
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'nresto_login', 'Connectez-vous.', array( 'status' => 401 ) );
		}
		if ( current_user_can( 'manage_options' ) ) {
			$restaurant = $asked ? NResto_Restaurants::get( $asked ) : null;
			return $restaurant ? $restaurant : new WP_Error( 'nresto_choose', 'Choisissez un restaurant.', array( 'status' => 400 ) );
		}
		$id         = current_user_can( self::CAP ) ? (int) get_user_meta( get_current_user_id(), self::META, true ) : 0;
		$restaurant = $id ? NResto_Restaurants::get( $id ) : null;
		if ( ! $restaurant ) {
			return new WP_Error( 'nresto_forbidden', 'Ce compte n’est rattaché à aucun restaurant.', array( 'status' => 403 ) );
		}
		if ( 'active' !== $restaurant->status ) {
			return new WP_Error( 'nresto_suspended', 'L’accès de ce restaurant est suspendu.', array( 'status' => 403 ) );
		}
		return $restaurant;
	}

	/** Comptes rattachés à un restaurant. */
	public static function users_of( $restaurant_id ) {
		return get_users( array( 'role' => self::ROLE, 'meta_key' => self::META, 'meta_value' => (int) $restaurant_id, 'orderby' => 'ID' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/** Crée un compte gérant. Renvoie array( user_id, password ) ou WP_Error. */
	public static function create_user( $restaurant_id, $email, $name ) {
		$email = sanitize_email( $email );
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'nresto_email', 'Cette adresse e-mail n’est pas valide.' );
		}
		if ( email_exists( $email ) || username_exists( $email ) ) {
			return new WP_Error( 'nresto_email', 'Cette adresse e-mail a déjà un compte sur le site.' );
		}
		$password = self::readable_password();
		$user_id  = wp_insert_user(
			array(
				'user_login'   => $email,
				'user_email'   => $email,
				'user_pass'    => $password,
				'display_name' => nresto_text( $name, 60 ) ? nresto_text( $name, 60 ) : $email,
				'role'         => self::ROLE,
			)
		);
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}
		update_user_meta( $user_id, self::META, (int) $restaurant_id );
		return array( 'user_id' => $user_id, 'password' => $password );
	}

	public static function reset_password( $user_id ) {
		$password = self::readable_password();
		wp_set_password( $password, $user_id );
		return $password;
	}

	/** Mot de passe facile à dicter au téléphone, environ 68 bits d'entropie. */
	private static function readable_password() {
		return implode( '-', array( nresto_token( 5 ), nresto_token( 5 ), nresto_token( 4 ) ) );
	}

	/** Connexion depuis l'espace restaurant. Renvoie true ou un message d'erreur. */
	public static function login( $login, $password ) {
		$bucket = 'login|' . nresto_ip() . '|' . strtolower( $login );
		if ( ! nresto_throttle( $bucket, 8, 15 * MINUTE_IN_SECONDS ) ) {
			return 'Trop d’essais. Réessayez dans 15 minutes.';
		}
		$user = wp_signon( array( 'user_login' => $login, 'user_password' => $password, 'remember' => true ), is_ssl() );
		if ( is_wp_error( $user ) ) {
			return 'E-mail ou mot de passe incorrect.';
		}
		delete_transient( 'nresto_rl_' . md5( $bucket ) ); // Seuls les échecs comptent.
		wp_set_current_user( $user->ID );
		return true;
	}
}
