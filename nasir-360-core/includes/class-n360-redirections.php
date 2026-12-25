<?php
/**
 * Redirections 301 : « on a déménagé ».
 *
 * Une adresse qui change est redirigée toute seule. Les autres se gèrent dans Nasir 360 > Redirections,
 * où les pages introuvables visitées sont aussi listées.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Redirections {

	const CACHE = 'n360_redirections';

	/** @var array Anciennes adresses avant enregistrement. */
	private static $avant = array();

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'rediriger' ), 0 );
		add_action( 'template_redirect', array( __CLASS__, 'noter_absente' ), 99 );
		add_action( 'pre_post_update', array( __CLASS__, 'retenir' ), 10, 1 );
		add_action( 'post_updated', array( __CLASS__, 'suivre' ), 20, 3 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 12 );
		add_action( 'admin_init', array( __CLASS__, 'actions' ) );
	}

	/**
	 * Nom de la table.
	 *
	 * @return string
	 */
	private static function table() {
		global $wpdb;
		return $wpdb->prefix . 'n360_redirections';
	}

	/**
	 * Crée la table.
	 */
	public static function creer_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::table() . ' (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			source varchar(190) NOT NULL,
			cible varchar(500) NOT NULL DEFAULT \'\',
			visites int(10) unsigned NOT NULL DEFAULT 0,
			vue datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY source (source)
			) ' . $wpdb->get_charset_collate() . ';'
		);
	}

	/**
	 * Met une adresse sous une forme unique : « /ancienne-page ».
	 *
	 * @param string $url Adresse.
	 * @return string
	 */
	public static function normaliser( $url ) {
		$chemin = (string) wp_parse_url( trim( (string) $url ), PHP_URL_PATH );
		$base   = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		if ( $base && 0 === strpos( $chemin, $base ) ) {
			$chemin = substr( $chemin, strlen( $base ) );
		}
		$chemin = '/' . trim( rawurldecode( $chemin ), '/' );
		return mb_substr( mb_strtolower( $chemin ), 0, 190 );
	}

	/**
	 * Ajoute ou remplace une redirection.
	 *
	 * @param string $source Ancienne adresse. Une étoile à la fin couvre tout ce qui suit.
	 * @param string $cible  Nouvelle adresse.
	 * @return bool
	 */
	public static function ajouter( $source, $cible ) {
		global $wpdb;
		$source = self::normaliser( $source );
		$cible  = trim( (string) $cible );
		if ( '/' === $source || '' === $cible || self::normaliser( $cible ) === $source ) {
			return false;
		}
		// Pas de ricochet : ce qui menait à l'ancienne adresse mène maintenant à la nouvelle.
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::table() . ' SET cible = %s WHERE cible IN ( %s, %s, %s )', $cible, $source, $source . '/', home_url( $source . '/' ) ) ); // phpcs:ignore WordPress.DB
		$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . self::table() . ' ( source, cible ) VALUES ( %s, %s ) ON DUPLICATE KEY UPDATE cible = VALUES( cible )', $source, $cible ) ); // phpcs:ignore WordPress.DB
		// La nouvelle adresse ne doit pas repartir vers l'ancienne.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table() . " WHERE source = %s AND cible <> ''", self::normaliser( $cible ) ) ); // phpcs:ignore WordPress.DB
		delete_transient( self::CACHE );
		return true;
	}

	/**
	 * Toutes les redirections, gardées en mémoire.
	 *
	 * @return array
	 */
	private static function toutes() {
		$t = get_transient( self::CACHE );
		if ( is_array( $t ) ) {
			return $t;
		}
		global $wpdb;
		$t = array();
		foreach ( (array) $wpdb->get_results( 'SELECT source, cible FROM ' . self::table() . " WHERE cible <> '' LIMIT 5000" ) as $r ) { // phpcs:ignore WordPress.DB
			$t[ $r->source ] = $r->cible;
		}
		set_transient( self::CACHE, $t, DAY_IN_SECONDS );
		return $t;
	}

	/**
	 * Redirige une ancienne adresse.
	 */
	public static function rediriger() {
		if ( is_admin() || empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$demande = self::normaliser( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) );
		$toutes  = self::toutes();
		$cible   = isset( $toutes[ $demande ] ) ? $toutes[ $demande ] : '';
		$trouvee = $demande;
		if ( ! $cible ) {
			foreach ( $toutes as $s => $c ) {
				if ( '*' === substr( $s, -1 ) && 0 === strpos( $demande . '/', rtrim( substr( $s, 0, -1 ), '/' ) . '/' ) ) {
					$cible   = $c;
					$trouvee = $s;
					break;
				}
			}
		}
		if ( ! $cible || self::normaliser( n360_url( $cible ) ) === $demande ) {
			return;
		}
		// Sans autre extension SEO, l'ancien plan du site mène au nouveau ; avec elle, il existe toujours.
		if ( '/sitemap_index.xml' === $demande && N360_Seo::externe() ) {
			return;
		}
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::table() . ' SET visites = visites + 1, vue = %s WHERE source = %s', current_time( 'mysql' ), $trouvee ) ); // phpcs:ignore WordPress.DB
		wp_redirect( esc_url_raw( n360_url( $cible ) ), 301, 'Nasir 360' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Une cible externe est permise, elle est saisie par un administrateur.
		exit;
	}

	/**
	 * Note les pages introuvables, pour les rediriger ensuite.
	 */
	public static function noter_absente() {
		if ( ! is_404() || empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$s = self::normaliser( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) );
		// Les robots qui cherchent des failles ne nous apprennent rien.
		if ( '/' === $s || preg_match( '~\.(php|env|git|sql|bak|zip|asp|aspx|jsp|cgi|js|css|map|png|jpe?g|webp|gif|svg|ico|woff2?)|/(wp-|xmlrpc|\.|vendor|cgi-bin)~i', $s ) ) {
			return;
		}
		global $wpdb;
		$nb = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() . " WHERE cible = ''" ); // phpcs:ignore WordPress.DB
		if ( $nb < 300 ) {
			$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . self::table() . " ( source, cible, visites, vue ) VALUES ( %s, '', 1, %s ) ON DUPLICATE KEY UPDATE visites = visites + 1, vue = VALUES( vue )", $s, current_time( 'mysql' ) ) ); // phpcs:ignore WordPress.DB
		}
	}

	/**
	 * Retient l'adresse d'un contenu publié avant sa modification.
	 *
	 * @param int $id Contenu.
	 */
	public static function retenir( $id ) {
		$p = get_post( $id );
		if ( $p && 'publish' === $p->post_status && is_post_type_viewable( $p->post_type ) && 'attachment' !== $p->post_type ) {
			self::$avant[ $id ] = get_permalink( $id );
		}
	}

	/**
	 * Si l'adresse a changé, l'ancienne mène à la nouvelle.
	 *
	 * @param int     $id    Contenu.
	 * @param WP_Post $apres Après.
	 * @param WP_Post $avant Avant.
	 */
	public static function suivre( $id, $apres, $avant ) {
		if ( empty( self::$avant[ $id ] ) || 'publish' !== $apres->post_status || wp_is_post_revision( $id ) ) {
			return;
		}
		if ( $apres->post_name !== $avant->post_name || $apres->post_parent !== $avant->post_parent ) {
			$nouvelle = get_permalink( $id );
			if ( $nouvelle && $nouvelle !== self::$avant[ $id ] ) {
				self::ajouter( self::$avant[ $id ], wp_make_link_relative( $nouvelle ) );
			}
		}
		unset( self::$avant[ $id ] );
	}

	/**
	 * Page d'administration.
	 */
	public static function menu() {
		add_submenu_page( 'nasir-360', 'Redirections', 'Redirections', 'manage_options', 'nasir-360-redirections', array( __CLASS__, 'page' ) );
	}

	/**
	 * Ajout et suppression.
	 */
	public static function actions() {
		if ( empty( $_POST['n360_redir'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'n360_redirections' );
		global $wpdb;
		$quoi = sanitize_key( wp_unslash( $_POST['n360_redir'] ) );
		$msg  = 'ok';
		if ( 'ajouter' === $quoi ) {
			$source = isset( $_POST['source'] ) ? sanitize_text_field( wp_unslash( $_POST['source'] ) ) : '';
			$cible  = isset( $_POST['cible'] ) ? esc_url_raw( trim( sanitize_text_field( wp_unslash( $_POST['cible'] ) ) ) ) : '';
			$msg    = self::ajouter( $source, $cible ) ? 'ok' : 'non';
		} elseif ( 'supprimer' === $quoi && isset( $_POST['id'] ) ) {
			$wpdb->delete( self::table(), array( 'id' => absint( $_POST['id'] ) ), array( '%d' ) ); // phpcs:ignore WordPress.DB
		} elseif ( 'vider' === $quoi ) {
			$wpdb->query( 'DELETE FROM ' . self::table() . " WHERE cible = ''" ); // phpcs:ignore WordPress.DB
		}
		delete_transient( self::CACHE );
		wp_safe_redirect( add_query_arg( array( 'page' => 'nasir-360-redirections', 'etat' => $msg ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Affiche la page.
	 */
	public static function page() {
		global $wpdb;
		$source  = isset( $_GET['source'] ) ? sanitize_text_field( wp_unslash( $_GET['source'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Préremplissage.
		$etat    = isset( $_GET['etat'] ) ? sanitize_key( wp_unslash( $_GET['etat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Message.
		$redir   = $wpdb->get_results( 'SELECT * FROM ' . self::table() . " WHERE cible <> '' ORDER BY visites DESC, source LIMIT 500" ); // phpcs:ignore WordPress.DB
		$absents = $wpdb->get_results( 'SELECT * FROM ' . self::table() . " WHERE cible = '' ORDER BY visites DESC, vue DESC LIMIT 100" ); // phpcs:ignore WordPress.DB
		$jeton   = wp_nonce_field( 'n360_redirections', '_wpnonce', true, false );
		echo '<div class="wrap n360-admin"><h1>Redirections</h1><p>Un visiteur ou Google arrive sur une ancienne page : il est envoyé directement sur la bonne. Quand vous changez l’adresse d’une page, la redirection se crée toute seule.</p>';
		if ( $etat ) {
			echo '<div class="notice notice-' . ( 'ok' === $etat ? 'success' : 'error' ) . '"><p>' . ( 'ok' === $etat ? 'C’est enregistré.' : 'Redirection refusée : vérifiez que les deux adresses sont remplies et différentes.' ) . '</p></div>';
		}
		echo '<form method="post" class="n360-bloc n360-ligne">' . $jeton // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Jeton WordPress.
			. '<label>Ancienne adresse <input type="text" name="source" value="' . esc_attr( $source ) . '" placeholder="/ancienne-page/" required></label>'
			. '<label>Nouvelle adresse <input type="text" name="cible" placeholder="/nouvelle-page/" required></label>'
			. '<button class="button button-primary" name="n360_redir" value="ajouter">Ajouter</button><p class="description">Terminez l’ancienne adresse par * pour couvrir toutes les pages qui commencent ainsi.</p></form>';
		echo '<table class="widefat striped"><thead><tr><th>Ancienne adresse</th><th>Mène à</th><th>Visites</th><th></th></tr></thead><tbody>';
		foreach ( (array) $redir as $r ) {
			echo '<tr><td><code>' . esc_html( $r->source ) . '</code></td><td><a href="' . esc_url( n360_url( $r->cible ) ) . '">' . esc_html( $r->cible ) . '</a></td><td>' . (int) $r->visites . '</td><td><form method="post">' . $jeton . '<input type="hidden" name="id" value="' . (int) $r->id . '"><button class="button-link button-link-delete" name="n360_redir" value="supprimer">Supprimer</button></form></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( ! $redir ) {
			echo '<tr><td colspan="4">Aucune redirection pour le moment.</td></tr>';
		}
		echo '</tbody></table>';
		if ( $absents ) {
			echo '<h2>Pages demandées, mais introuvables</h2><table class="widefat striped"><thead><tr><th>Adresse</th><th>Visites</th><th>Dernière</th><th></th></tr></thead><tbody>';
			foreach ( $absents as $r ) {
				echo '<tr><td><code>' . esc_html( $r->source ) . '</code></td><td>' . (int) $r->visites . '</td><td>' . esc_html( $r->vue ? mysql2date( 'j M Y', $r->vue ) : '' ) . '</td><td><a href="' . esc_url( add_query_arg( array( 'page' => 'nasir-360-redirections', 'source' => $r->source ), admin_url( 'admin.php' ) ) ) . '">Rediriger</a></td></tr>';
			}
			echo '</tbody></table><form method="post">' . $jeton . '<p><button class="button" name="n360_redir" value="vider">Vider cette liste</button></p></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div>';
	}
}
