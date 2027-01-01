<?php
/**
 * Espace administrateur : créer les restaurants et gérer leurs accès.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Admin {

	/** Résultat de l'action en cours : message et, le cas échéant, accès à transmettre. */
	private static $notice = null;
	private static $access = null;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( NRESTO_FILE ), array( __CLASS__, 'links' ) );
	}

	public static function menu() {
		$hook = add_menu_page( 'Restaurants', 'TerangaScan', 'manage_options', 'nresto', array( __CLASS__, 'page' ), self::icon(), 26 );
		add_action( 'load-' . $hook, array( __CLASS__, 'handle' ) );
		add_submenu_page( 'nresto', 'Restaurants', 'Restaurants', 'manage_options', 'nresto', array( __CLASS__, 'page' ) );
		NResto_Site_Admin::menu();
	}

	/** Symbole TerangaScan, recoloré par WordPress selon les couleurs de l'administration. */
	private static function icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-8 -8 116 116"><path fill="black" fill-rule="evenodd" d="M20.5 0H87A13 13 0 0 1 100 13V28A13 13 0 0 1 87 41H74A33 33 0 0 0 41 74V87A13 13 0 0 1 28 100H13A13 13 0 0 1 0 87V20.5A20.5 20.5 0 0 1 20.5 0ZM16.25 12.25H24.75A4 4 0 0 1 28.75 16.25V24.75A4 4 0 0 1 24.75 28.75H16.25A4 4 0 0 1 12.25 24.75V16.25A4 4 0 0 1 16.25 12.25ZM75.25 12.25H83.75A4 4 0 0 1 87.75 16.25V24.75A4 4 0 0 1 83.75 28.75H75.25A4 4 0 0 1 71.25 24.75V16.25A4 4 0 0 1 75.25 12.25ZM16.25 71.25H24.75A4 4 0 0 1 28.75 75.25V83.75A4 4 0 0 1 24.75 87.75H16.25A4 4 0 0 1 12.25 83.75V75.25A4 4 0 0 1 16.25 71.25Z"/><circle cx="74" cy="74" r="26" fill="black"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- format demandé par add_menu_page.
	}

	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=nresto' ) ) . '">Restaurants</a>', '<a href="' . esc_url( admin_url( 'admin.php?page=nresto-accueil' ) ) . '">Site</a>' );
		return $links;
	}

	private static function post( $name ) {
		return isset( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- vérifié dans handle().
	}

	/** Traite les formulaires. Un mot de passe créé est affiché une seule fois et n'est jamais enregistré en clair. */
	public static function handle() {
		if ( ! isset( $_POST['nresto_action'] ) ) {
			return;
		}
		check_admin_referer( 'nresto_admin' );
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$id         = (int) self::post( 'restaurant_id' );
		$restaurant = $id ? NResto_Restaurants::get( $id ) : null;
		$action     = self::post( 'nresto_action' );

		if ( 'create' === $action ) {
			self::create();
			return;
		}
		if ( ! $restaurant ) {
			self::error( 'Ce restaurant n’existe plus.' );
			return;
		}
		switch ( $action ) {
			case 'status':
				$status = 'active' === $restaurant->status ? 'suspended' : 'active';
				NResto_Restaurants::update( $id, array( 'status' => $status ) );
				self::done( 'active' === $status ? $restaurant->name . ' est réactivé.' : $restaurant->name . ' est suspendu : le menu et l’espace du gérant sont fermés.' );
				break;
			case 'add_user':
				$user = NResto_Access::create_user( $id, self::post( 'email' ), self::post( 'manager' ) );
				if ( is_wp_error( $user ) ) {
					self::error( $user->get_error_message() );
				} else {
					self::share( $restaurant, $user['user_id'], $user['password'], 'Accès créé.' );
				}
				break;
			case 'reset':
			case 'remove_user':
				$user = get_userdata( (int) self::post( 'user_id' ) );
				if ( ! $user || ! NResto_Access::is_restaurant_user( $user ) || (int) get_user_meta( $user->ID, NResto_Access::META, true ) !== $id ) {
					self::error( 'Ce compte n’est pas rattaché à ce restaurant.' );
				} elseif ( 'reset' === $action ) {
					self::share( $restaurant, $user->ID, NResto_Access::reset_password( $user->ID ), 'Nouveau mot de passe créé. L’ancien ne fonctionne plus.' );
				} else {
					wp_delete_user( $user->ID, get_current_user_id() );
					self::done( 'Accès de ' . $user->user_email . ' supprimé.' );
				}
				break;
			case 'export_menu':
				NResto_Transfer::download( $restaurant );
				break;
			case 'import_menu':
				self::import_menu( $restaurant );
				break;
			case 'delete':
				if ( self::post( 'confirm_name' ) !== $restaurant->name ) {
					self::error( 'Le nom saisi ne correspond pas. Rien n’a été supprimé.' );
					break;
				}
				foreach ( NResto_Access::users_of( $id ) as $user ) {
					wp_delete_user( $user->ID, get_current_user_id() );
				}
				NResto_Restaurants::delete( $id );
				self::done( $restaurant->name . ' et toutes ses données sont supprimés.' );
				break;
		}
	}

	private static function create() {
		if ( '' === self::post( 'name' ) ) {
			self::error( 'Donnez un nom au restaurant.' );
			return;
		}
		// Le compte d'abord : si l'e-mail est refusé, aucun restaurant vide ne reste dans la liste.
		$user = NResto_Access::create_user( 0, self::post( 'email' ), self::post( 'manager' ) );
		if ( is_wp_error( $user ) ) {
			self::error( $user->get_error_message() );
			return;
		}
		$restaurant = NResto_Restaurants::create( array( 'name' => self::post( 'name' ), 'phone' => self::post( 'phone' ), 'address' => self::post( 'address' ) ) );
		if ( ! $restaurant ) {
			wp_delete_user( $user['user_id'] );
			self::error( 'Le restaurant n’a pas été enregistré. Réessayez.' );
			return;
		}
		update_user_meta( $user['user_id'], NResto_Access::META, $restaurant->id );
		$tables = (int) self::post( 'tables' );
		if ( $tables > 0 ) {
			NResto_Tables::add_many( $restaurant->id, $tables );
		}
		if ( self::post( 'sample' ) ) {
			NResto_Menu::seed( $restaurant->id );
		}
		NResto_Live::bump( $restaurant->live_key );
		self::share( $restaurant, $user['user_id'], $user['password'], $restaurant->name . ' est créé.' );
		$_POST = array();
	}

	private static function import_menu( $restaurant ) {
		$file = isset( $_FILES['menu_file'] ) && is_array( $_FILES['menu_file'] ) ? $_FILES['menu_file'] : array(); // phpcs:ignore WordPress.Security -- vérifié ci-dessous et par NResto_Transfer.
		if ( empty( $file['tmp_name'] ) || ! empty( $file['error'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			self::error( 'Choisissez un fichier de menu.' );
			return;
		}
		if ( filesize( $file['tmp_name'] ) > NResto_Transfer::MAX_BYTES ) {
			self::error( 'Ce fichier est trop gros pour un menu.' );
			return;
		}
		$count = NResto_Transfer::import( $restaurant->id, file_get_contents( $file['tmp_name'] ), (bool) self::post( 'replace' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( is_wp_error( $count ) ) {
			self::error( $count->get_error_message() );
			return;
		}
		NResto_Live::bump( $restaurant->live_key );
		self::done( $count > 1 ? $count . ' plats importés dans le menu de ' . $restaurant->name . '.' : 'Un plat importé dans le menu de ' . $restaurant->name . '.' );
	}

	private static function done( $text ) {
		self::$notice = array( 'success', $text );
	}

	private static function error( $text ) {
		self::$notice = array( 'error', $text );
	}

	private static function share( $restaurant, $user_id, $password, $text ) {
		self::done( $text );
		$user         = get_userdata( $user_id );
		self::$access = "Votre espace restaurant : {$restaurant->name}\n\nAdresse : " . NResto_Router::url( 'espace' ) . "\nE-mail : {$user->user_email}\nMot de passe : {$password}\n\nChangez le mot de passe dans Réglages après la première connexion.";
	}

	/** Début de formulaire avec protection contre les envois forgés. */
	private static function form( $action, $restaurant_id = 0, $attrs = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin.php?page=nresto' . ( $restaurant_id ? '&restaurant=' . $restaurant_id : '' ) ) ) . '" ' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $attrs vient du code.
		wp_nonce_field( 'nresto_admin' );
		echo '<input type="hidden" name="nresto_action" value="' . esc_attr( $action ) . '"><input type="hidden" name="restaurant_id" value="' . (int) $restaurant_id . '">';
	}

	public static function page() {
		$id         = isset( $_GET['restaurant'] ) ? (int) $_GET['restaurant'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$restaurant = $id ? NResto_Restaurants::get( $id ) : null;
		echo '<div class="wrap nresto-admin">';
		require NRESTO_PATH . 'templates/admin-' . ( $restaurant ? 'restaurant' : 'liste' ) . '.php';
		echo '</div>';
	}

	/** Messages communs aux deux écrans. */
	private static function notices() {
		if ( self::$notice ) {
			echo '<div class="notice notice-' . esc_attr( self::$notice[0] ) . '"><p>' . esc_html( self::$notice[1] ) . '</p></div>';
		}
		if ( self::$access ) {
			echo '<div class="nresto-access"><h2>Accès à transmettre au gérant</h2><p>Copiez ce message et envoyez-le par WhatsApp. Le mot de passe ne sera plus affiché.</p>';
			echo '<textarea readonly rows="8" id="nresto-access">' . esc_textarea( self::$access ) . '</textarea>';
			echo '<p><button type="button" class="button button-primary" onclick="var t=document.getElementById(\'nresto-access\');t.select();(navigator.clipboard?navigator.clipboard.writeText(t.value):Promise.reject()).catch(function(){document.execCommand(\'copy\')});this.textContent=\'Copié\'">Copier le message</button></p></div>';
		}
		if ( ! get_option( 'permalink_structure' ) ) {
			echo '<div class="notice notice-warning"><p>Avant d’imprimer les QR codes, choisissez « Titre de la publication » dans <a href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">Réglages &gt; Permaliens</a>. Les adresses imprimées seront plus courtes et ne changeront plus.</p></div>';
		}
		if ( 0 !== strpos( home_url(), 'https://' ) ) {
			echo '<div class="notice notice-warning"><p>Le site n’est pas en https://. Le menu fonctionne, mais les paiements automatiques et les notifications sur téléphone ont besoin du https.</p></div>';
		}
	}
}
