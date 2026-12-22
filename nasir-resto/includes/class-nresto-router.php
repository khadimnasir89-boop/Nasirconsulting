<?php
/**
 * Pages de l'application, indépendantes du thème.
 *
 * /table/{jeton}                    menu ouvert par le QR code
 * /suivi/{jeton}                    suivi d'une commande et paiement
 * /espace-restaurant/               espace du gérant
 * /espace-restaurant/impression/    QR codes à imprimer
 *
 * Chaque page répond aussi à /?nresto=page&k=jeton, ce qui permet de
 * fonctionner sans permaliens personnalisés.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Router {

	const ROUTES = array(
		'table'      => 'table/%s/',
		'suivi'      => 'suivi/%s/',
		'espace'     => 'espace-restaurant/',
		'impression' => 'espace-restaurant/impression/',
	);

	public static function init() {
		add_action( 'wp_loaded', array( __CLASS__, 'dispatch' ) );
	}

	public static function url( $page, $token = '' ) {
		global $wp_rewrite;
		if ( ! get_option( 'permalink_structure' ) ) {
			return add_query_arg( array_filter( array( 'nresto' => $page, 'k' => $token ) ), home_url( '/' ) );
		}
		$index = $wp_rewrite && $wp_rewrite->using_index_permalinks() ? 'index.php/' : '';
		return home_url( '/' . $index . sprintf( self::ROUTES[ $page ], $token ) );
	}

	/** @return array|null array( page, jeton ) */
	private static function match() {
		if ( isset( $_GET['nresto'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$page = sanitize_key( wp_unslash( $_GET['nresto'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
			$key  = isset( $_GET['k'] ) ? sanitize_key( wp_unslash( $_GET['k'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			return isset( self::ROUTES[ $page ] ) ? array( $page, $key ) : null;
		}
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		$path = trim( $path, '/' );
		if ( '' !== $home && 0 === strpos( $path . '/', $home . '/' ) ) {
			$path = trim( substr( $path, strlen( $home ) ), '/' );
		}
		$path = preg_replace( '#^index\.php/?#', '', $path );
		if ( preg_match( '#^(table|suivi)/([a-z0-9]{16,40})$#', $path, $m ) ) {
			return array( $m[1], $m[2] );
		}
		if ( 'espace-restaurant' === $path ) {
			return array( 'espace', '' );
		}
		return 'espace-restaurant/impression' === $path ? array( 'impression', '' ) : null;
	}

	public static function dispatch() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || 'cli' === PHP_SAPI ) {
			return;
		}
		$route = self::match();
		if ( ! $route ) {
			return;
		}
		defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
		do_action( 'litespeed_control_set_nocache', 'nasir-resto' );
		nocache_headers();
		header( 'Content-Type: text/html; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: same-origin' );
		call_user_func( array( __CLASS__, 'page_' . $route[0] ), $route[1] );
		exit;
	}

	/** Affiche un modèle avec ses variables. */
	private static function render( $template, $vars = array(), $status = 200 ) {
		status_header( $status );
		extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
		require NRESTO_PATH . 'templates/' . $template . '.php';
	}

	private static function message( $title, $text, $status = 404 ) {
		self::render( 'message', array( 'title' => $title, 'text' => $text ), $status );
	}

	private static function page_table( $token ) {
		$table      = NResto_Tables::by_token( $token );
		$restaurant = $table ? NResto_Restaurants::get( $table->restaurant_id ) : null;
		if ( ! $restaurant ) {
			self::message( 'Ce QR code n’est plus valable', 'Demandez au serveur le nouveau code de votre table.' );
			return;
		}
		if ( 'active' !== $restaurant->status ) {
			self::message( $restaurant->name, 'La commande par téléphone est momentanément indisponible. Adressez-vous à un serveur.', 503 );
			return;
		}
		self::render( 'menu', array( 'restaurant' => $restaurant, 'table' => $table, 'menu' => NResto_Menu::full( $restaurant->id ) ) );
	}

	private static function page_suivi( $token ) {
		$orders     = NResto_Orders::by_tokens( array( $token ) );
		$restaurant = $orders ? NResto_Restaurants::get( $orders[0]->restaurant_id ) : null;
		if ( ! $restaurant ) {
			self::message( 'Commande introuvable', 'Scannez à nouveau le QR code de votre table.' );
			return;
		}
		$table = NResto_Tables::get( $restaurant->id, $orders[0]->table_id );
		self::render(
			'suivi',
			array(
				'restaurant' => $restaurant,
				'order'      => $orders[0],
				'views'      => NResto_Orders::views( $orders ),
				'menu_url'   => $table ? self::url( 'table', $table->token ) : '',
			)
		);
	}

	private static function page_espace() {
		$error = '';
		if ( isset( $_POST['nresto_login'] ) ) {
			$valid = isset( $_POST['_wpnonce'] ) && wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'nresto_login' );
			$error = $valid ? NResto_Access::login(
				isset( $_POST['log'] ) ? sanitize_text_field( wp_unslash( $_POST['log'] ) ) : '',
				isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : '' // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- un mot de passe ne se modifie pas.
			) : 'La page a expiré. Réessayez.';
			if ( true === $error ) {
				wp_safe_redirect( self::url( 'espace' ) );
				return;
			}
		}
		if ( ! is_user_logged_in() ) {
			self::render( 'connexion', array( 'error' => $error ), $error ? 401 : 200 );
			return;
		}
		$restaurant = self::restaurant_or_message();
		if ( $restaurant ) {
			self::render( 'espace', array( 'restaurant' => $restaurant ) );
		}
	}

	private static function page_impression() {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( self::url( 'espace' ) );
			return;
		}
		$restaurant = self::restaurant_or_message();
		if ( ! $restaurant ) {
			return;
		}
		$only   = isset( $_GET['table'] ) ? (int) $_GET['table'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$tables = array_values( array_filter( NResto_Tables::all( $restaurant->id ), function ( $t ) use ( $only ) { return ! $only || $t['id'] === $only; } ) );
		self::render( 'impression', array( 'restaurant' => $restaurant, 'tables' => $tables ) );
	}

	private static function restaurant_or_message() {
		$asked      = isset( $_GET['restaurant'] ) ? (int) $_GET['restaurant'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$restaurant = NResto_Access::current_restaurant( $asked );
		if ( ! is_wp_error( $restaurant ) ) {
			return $restaurant;
		}
		if ( 'nresto_choose' === $restaurant->get_error_code() ) {
			wp_safe_redirect( admin_url( 'admin.php?page=nresto' ) );
			return null;
		}
		self::message( 'Accès impossible', $restaurant->get_error_message() . ' Contactez votre administrateur.', 403 );
		return null;
	}

	/** Adresse d'un fichier de l'extension, avec sa date pour éviter les vieux caches. */
	public static function asset( $path ) {
		return NRESTO_URL . 'assets/' . $path . '?v=' . NRESTO_VERSION . '.' . filemtime( NRESTO_PATH . 'assets/' . $path );
	}

	/** Écrit des données pour JavaScript, sans risque d'injection dans la page. */
	public static function json( $data ) {
		echo wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
